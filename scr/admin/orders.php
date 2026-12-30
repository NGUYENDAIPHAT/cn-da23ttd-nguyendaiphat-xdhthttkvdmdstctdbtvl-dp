<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/../includes/order_tracking.php';

$pdo = db();
$error = '';
$success = (string)($_SESSION['admin_flash'] ?? '');
unset($_SESSION['admin_flash']);
$allowedStatuses = ['new','confirmed','processing','shipping','delivering','completed','cancelled'];
$statusLabels = array_combine($allowedStatuses, array_map('order_tracking_status_label', $allowedStatuses));

$saveOrderStatus = function (int $orderId, string $nextStatus, ?array $details = null) use ($pdo, $allowedStatuses): void {
if (!in_array($nextStatus, $allowedStatuses, true)) {
    throw new InvalidArgumentException('Trạng thái đơn hàng không hợp lệ.');
}

$pdo->beginTransaction();
try {
    $query = $pdo->prepare(
        'SELECT status,delivery_status,delivery_progress,delivery_shipping_started_at,delivery_estimated_at
         FROM orders WHERE id=? FOR UPDATE'
    );
    $query->execute([$orderId]);
    $current = $query->fetch();
    if (!$current) {
        throw new RuntimeException('Không tìm thấy đơn hàng.');
    }

    $deliveryByOrderStatus = [
        'new'=>'packing',
        'confirmed'=>'packing',
        'processing'=>'packing',
        'shipping'=>'shipping',
        'delivering'=>'delivering',
        'completed'=>'delivered',
    ];
    $nextDeliveryStatus = $deliveryByOrderStatus[$nextStatus] ?? (string)$current['delivery_status'];
    $statusChanged = (string)$current['status'] !== $nextStatus;
    $progress = order_tracking_progress($current);
    $deliveryEtaHours = null;
    $needsShippingStart = empty($current['delivery_shipping_started_at']);
    $needsEstimate = empty($current['delivery_estimated_at']);
    if (in_array($nextStatus, ['shipping','delivering'], true) && ($needsShippingStart || $needsEstimate)) {
        $etaQuery = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key='delivery_eta_hours' LIMIT 1");
        $etaQuery->execute();
        $etaValue = $etaQuery->fetchColumn();
        if (!is_string($etaValue) || !ctype_digit($etaValue) || (int)$etaValue < 1 || (int)$etaValue > 720) {
            throw new RuntimeException('Cấu hình delivery_eta_hours không hợp lệ.');
        }
        $deliveryEtaHours = (int)$etaValue;
    }
    if ($nextStatus === 'cancelled') {
        $nextProgress = $progress;
    } elseif ($nextStatus === 'completed') {
        $nextProgress = 100;
    } elseif ($nextStatus === 'delivering') {
        $nextProgress = 85;
    } elseif ($nextStatus === 'shipping') {
        $nextProgress = $current['delivery_shipping_started_at'] ? $progress : 20;
    } else {
        $nextProgress = 0;
    }

    $shippingStartedExpression = $deliveryEtaHours !== null && $needsShippingStart ? 'CURRENT_TIMESTAMP' : 'NULL';
    $estimateBaseExpression = $needsShippingStart ? 'CURRENT_TIMESTAMP' : 'delivery_shipping_started_at';
    $estimatedAtExpression = $deliveryEtaHours !== null && $needsEstimate
        ? 'DATE_ADD(' . $estimateBaseExpression . ', INTERVAL ' . $deliveryEtaHours . ' HOUR)'
        : 'NULL';
    $deliveredAtExpression = $nextStatus === 'completed' && $statusChanged ? 'CURRENT_TIMESTAMP' : 'NULL';
    $sets = [
        'delivery_estimated_at=COALESCE(delivery_estimated_at,' . $estimatedAtExpression . ')',
        'delivery_shipping_started_at=COALESCE(delivery_shipping_started_at,' . $shippingStartedExpression . ')',
        'delivery_updated_at=CASE WHEN status<>? THEN CURRENT_TIMESTAMP ELSE delivery_updated_at END',
        'status=?',
        'delivery_status=?',
        'delivery_progress=?',
        'delivered_at=COALESCE(delivered_at,' . $deliveredAtExpression . ')',
    ];
    $params = [
        $nextStatus,$nextStatus,$nextDeliveryStatus,$nextProgress,
    ];
    if ($details !== null) {
        $sets[] = 'delivery_route_json=CASE
                     WHEN NOT (destination_lat <=> ?) OR NOT (destination_lng <=> ?) THEN NULL
                     ELSE delivery_route_json
                   END';
        $sets[] = 'address=?';
        $sets[] = 'destination_lat=?';
        $sets[] = 'destination_lng=?';
        $sets[] = 'courier_name=NULLIF(?,\'\')';
        $sets[] = 'tracking_code=NULLIF(?,\'\')';
        array_push(
            $params,
            $details['destination_lat'],
            $details['destination_lng'],
            $details['address'],
            $details['destination_lat'],
            $details['destination_lng'],
            $details['courier_name'],
            $details['tracking_code']
        );
    }
    $params[] = $orderId;
    $update = $pdo->prepare('UPDATE orders SET ' . implode(',', $sets) . ' WHERE id=?');
    $update->execute($params);

    if ($statusChanged && $nextStatus !== 'new') {
        $eventByStatus = [
            'confirmed'=>'confirmed',
            'processing'=>'packing',
            'shipping'=>'shipping',
            'delivering'=>'delivering',
            'completed'=>'delivered',
            'cancelled'=>'cancelled',
        ];
        $event = $eventByStatus[$nextStatus];
        $defaultNotes = [
            'confirmed'=>'Đơn hàng đã được xác nhận',
            'packing'=>'Đơn hàng đang được đóng gói',
            'shipping'=>'Đơn hàng đang được vận chuyển',
            'delivering'=>'Đơn hàng đang giao đến người nhận',
            'delivered'=>'Đơn hàng đã được giao thành công',
            'cancelled'=>'Đơn hàng đã bị hủy',
        ];
        $history = $pdo->prepare(
            'INSERT INTO order_status_history(order_id,delivery_status,note,location,changed_by)
             VALUES(?,?,?,?,?)'
        );
        $history->execute([
            $orderId,
            $event,
            $details !== null && $details['note'] !== '' ? $details['note'] : $defaultNotes[$event],
            $details['location'] ?? null,
            logged_in_user_id(),
        ]);
    }

    if ($nextStatus === 'completed') {
        $invoiceQuery = $pdo->prepare('SELECT id FROM invoices WHERE order_id=? FOR UPDATE');
        $invoiceQuery->execute([$orderId]);
        if (!$invoiceQuery->fetch()) {
            $deliveredAtQuery = $pdo->prepare('SELECT delivered_at FROM orders WHERE id=?');
            $deliveredAtQuery->execute([$orderId]);
            $issuedAt = $deliveredAtQuery->fetchColumn();
            if (is_string($issuedAt) && $issuedAt !== '') {
                $issuedDate = new DateTimeImmutable((string)$issuedAt, new DateTimeZone('Asia/Ho_Chi_Minh'));
                $invoiceCode = 'HD-' . $issuedDate->format('Ymd') . '-' . str_pad((string)$orderId, 8, '0', STR_PAD_LEFT);
                $insertInvoice = $pdo->prepare(
                    'INSERT INTO invoices(invoice_code,order_id,issued_at) VALUES(?,?,?)'
                );
                $insertInvoice->execute([$invoiceCode,$orderId,$issuedDate->format('Y-m-d H:i:s')]);
            }
        }
        $pdo->prepare(
            "UPDATE payments SET status='paid' WHERE order_id=? AND method='COD' AND status='pending'"
        )->execute([$orderId]);
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Phiên làm việc không hợp lệ.';
    } else {
        $id = (int)($_POST['delivery_id'] ?? $_POST['id'] ?? 0);
        $status = (string)($_POST['order_status'] ?? $_POST['status'] ?? '');
        $isDetail = isset($_POST['delivery_id']);
        $destinationLat = trim((string)($_POST['destination_lat'] ?? ''));
        $destinationLng = trim((string)($_POST['destination_lng'] ?? ''));
        $metadata = null;
        if ($isDetail) {
            $address = trim((string)($_POST['address'] ?? ''));
            if (mb_strlen($address) < 5) {
                $error = 'Địa chỉ giao hàng phải có ít nhất 5 ký tự.';
            } elseif (($destinationLat === '') !== ($destinationLng === '')) {
                $error = 'Hãy nhập cả vĩ độ và kinh độ nhận hàng, hoặc để trống cả hai.';
            } elseif ($destinationLat !== '' && (
                !is_numeric($destinationLat) || !is_numeric($destinationLng)
                || (float)$destinationLat < -90 || (float)$destinationLat > 90
                || (float)$destinationLng < -180 || (float)$destinationLng > 180
            )) {
                $error = 'Tọa độ nhận hàng không hợp lệ.';
            } else {
                $metadata = [
                    'address'=>$address,
                    'destination_lat'=>$destinationLat !== '' ? (float)$destinationLat : null,
                    'destination_lng'=>$destinationLng !== '' ? (float)$destinationLng : null,
                    'courier_name'=>trim((string)($_POST['courier_name'] ?? '')),
                    'tracking_code'=>trim((string)($_POST['tracking_code'] ?? '')),
                    'location'=>trim((string)($_POST['location'] ?? '')),
                    'note'=>trim((string)($_POST['delivery_note'] ?? '')),
                ];
            }
        }
        if ($error === '') {
            if ($id < 1 || !in_array($status, $allowedStatuses, true)) {
                $error = 'Trạng thái hoặc mã đơn hàng không hợp lệ.';
            } else {
                try {
                    $saveOrderStatus($id, $status, $metadata);
                    $_SESSION['admin_flash'] = 'Đã cập nhật trạng thái đơn hàng và lịch sử vận chuyển.';
                    header('Location: orders.php' . ($isDetail ? '?detail=' . $id : ''));
                    exit;
                } catch (Throwable $exception) {
                    error_log('Order status update failed: ' . $exception->getMessage());
                    $error = 'Không thể cập nhật đơn hàng. Vui lòng kiểm tra trạng thái và thử lại.';
                }
            }
        }
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = (string)($_GET['status'] ?? '');
$page = max(1,(int)($_GET['page'] ?? 1));
$perPage = 12;
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(order_code LIKE ? OR customer_name LIKE ? OR phone LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if (in_array($statusFilter,$allowedStatuses,true)) {
    $where[] = 'status=?';
    $params[] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$count = $pdo->prepare("SELECT COUNT(*) FROM orders $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();
$pages = max(1,(int)ceil($total/$perPage));
$page = min($page,$pages);
$offset = ($page-1)*$perPage;
$ordersQuery = $pdo->prepare("SELECT * FROM orders $whereSql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$ordersQuery->execute($params);
$orders = $ordersQuery->fetchAll();

$detail = null;
$detailItems = [];
if (!empty($_GET['detail'])) {
    $detailQuery = $pdo->prepare('SELECT * FROM orders WHERE id=?');
    $detailQuery->execute([(int)$_GET['detail']]);
    $detail = $detailQuery->fetch() ?: null;
    if ($detail) {
        $itemsQuery = $pdo->prepare(
            'SELECT od.product_name,od.price,od.quantity
             FROM order_details od WHERE od.order_id=?'
        );
        $itemsQuery->execute([(int)$detail['id']]);
        $detailItems = $itemsQuery->fetchAll();
    }
}

admin_layout_start('Quản lý đơn hàng', 'orders');
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<section class="admin-card">
  <div class="admin-card-header"><h2 class="h5 mb-0">Danh sách đơn hàng</h2></div>
  <div class="admin-card-body">
    <form method="get" class="admin-toolbar mb-3">
      <div class="toolbar-search"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Tìm mã đơn, tên khách hoặc số điện thoại"></div>
      <select class="form-select" name="status" style="max-width:200px"><option value="">Tất cả trạng thái</option><?php foreach ($statusLabels as $value=>$label): ?><option value="<?= e($value) ?>" <?= $statusFilter==$value?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select>
      <button class="btn btn-success">Lọc</button>
      <?php if ($search!=='' || $statusFilter!==''): ?><a class="btn btn-outline-secondary" href="orders.php">Xóa lọc</a><?php endif; ?>
    </form>
    <div class="table-responsive">
      <table class="table admin-table admin-table-scroll admin-table-orders">
        <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Liên hệ và địa chỉ</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td><strong><?= e($order['order_code']) ?></strong></td>
            <td><?= e($order['customer_name']) ?></td>
            <td><small><?= e($order['phone']) ?><br><?= e($order['address']) ?></small></td>
            <td><?= date('d/m/Y H:i',strtotime($order['created_at'])) ?></td>
            <td><?= money((float)$order['total']) ?></td>
            <td><?= $order['payment_method']==='COD'?'Thanh toán khi nhận hàng':'Chuyển khoản VietQR' ?></td>
            <td>
              <span class="admin-order-status status-<?= e((string)$order['status']) ?>">
                <i class="fa-solid <?= in_array($order['status'],['confirmed','completed'],true)?'fa-circle-check':($order['status']==='cancelled'?'fa-circle-xmark':'fa-clock') ?>"></i>
                <?= e($statusLabels[$order['status']] ?? (string)$order['status']) ?>
              </span>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                <select class="form-select form-select-sm" name="status" onchange="this.form.submit()">
                  <?php foreach ($statusLabels as $value=>$label): ?>
                    <option value="<?= e($value) ?>" <?= $order['status']===$value?'selected':'' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
            <td><a class="btn btn-sm btn-outline-primary" href="orders.php?detail=<?= (int)$order['id'] ?>">Chi tiết</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?><tr><td colspan="8" class="text-center py-4">Không tìm thấy đơn hàng.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages>1): ?><nav><ul class="pagination justify-content-center"><?php for($i=1;$i<=$pages;$i++): ?><li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?<?= http_build_query(['q'=>$search,'status'=>$statusFilter,'page'=>$i]) ?>"><?= $i ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
  </div>
</section>

<?php if ($detail): ?>
<section class="admin-card mt-3">
  <div class="admin-card-header"><h2 class="h5 mb-0">Chi tiết đơn <?= e($detail['order_code']) ?></h2><a class="btn btn-sm btn-outline-secondary" href="orders.php">Đóng</a></div>
  <div class="admin-card-body">
    <div class="row g-3 mb-3">
      <div class="col-md-4"><strong>Khách hàng:</strong><br><?= e($detail['customer_name']) ?></div>
      <div class="col-md-4"><strong>Số điện thoại:</strong><br><?= e($detail['phone']) ?></div>
      <div class="col-md-4"><strong>Thanh toán:</strong><br><?= $detail['payment_method']==='COD'?'COD':'Chuyển khoản VietQR' ?></div>
      <div class="col-md-8"><strong>Địa chỉ:</strong><br><?= e($detail['address']) ?><?= $detail['ward']?'<br>'.e($detail['ward']):'' ?><?= $detail['province']?'<br>'.e($detail['province']):'' ?></div>
      <div class="col-md-4"><strong>Trạng thái:</strong><br><?= e($statusLabels[$detail['status']] ?? $detail['status']) ?></div>
    </div>
    <form method="post" class="row g-3 mb-4">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="delivery_id" value="<?= (int)$detail['id'] ?>">
      <div class="col-md-4">
        <label class="form-label">Trạng thái đơn hàng</label>
        <select class="form-select" name="order_status">
          <?php foreach ($statusLabels as $value=>$label): ?>
            <option value="<?= e($value) ?>" <?= $detail['status']===$value?'selected':'' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-8">
        <label class="form-label">Địa chỉ giao hàng</label>
        <input class="form-control" name="address" value="<?= e($detail['address']) ?>" maxlength="255" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Vĩ độ địa chỉ nhận (tùy chọn)</label>
        <input class="form-control" type="number" name="destination_lat" min="-90" max="90" step="0.0000001" value="<?= e((string)($detail['destination_lat'] ?? '')) ?>" placeholder="Ví dụ: 10.2536900">
      </div>
      <div class="col-md-6">
        <label class="form-label">Kinh độ địa chỉ nhận (tùy chọn)</label>
        <input class="form-control" type="number" name="destination_lng" min="-180" max="180" step="0.0000001" value="<?= e((string)($detail['destination_lng'] ?? '')) ?>" placeholder="Ví dụ: 105.9722000">
      </div>
      <div class="col-12"><small class="text-muted">Nhập tọa độ nhận hàng để hiển thị đúng điểm đến. Hệ thống không tự gửi địa chỉ khách hàng đến dịch vụ định vị.</small></div>
      <div class="col-md-4">
        <label class="form-label">Đơn vị vận chuyển</label>
        <input class="form-control" name="courier_name" value="<?= e((string)($detail['courier_name'] ?? '')) ?>" maxlength="100" placeholder="Ví dụ: Đặc Sản Express">
      </div>
      <div class="col-md-4">
        <label class="form-label">Mã vận đơn</label>
        <input class="form-control" name="tracking_code" value="<?= e((string)($detail['tracking_code'] ?? '')) ?>" maxlength="100">
      </div>
      <div class="col-md-4">
        <label class="form-label">Địa điểm cập nhật</label>
        <input class="form-control" name="location" maxlength="255" placeholder="Ví dụ: Kho Vĩnh Long">
      </div>
      <div class="col-md-8">
        <label class="form-label">Ghi chú giao hàng</label>
        <input class="form-control" name="delivery_note" maxlength="255" placeholder="Nội dung sẽ hiển thị trong lịch sử vận chuyển">
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-success w-100">Cập nhật</button>
      </div>
    </form>
    <div class="table-responsive">
      <table class="table admin-table">
        <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th></tr></thead>
        <tbody>
        <?php foreach ($detailItems as $item): ?>
          <tr><td><?= e($item['product_name']) ?></td><td><?= money((float)$item['price']) ?></td><td><?= (int)$item['quantity'] ?></td><td><?= money((float)$item['price']*(int)$item['quantity']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="3" class="text-end"><strong>Tổng thanh toán</strong></td><td><strong><?= money((float)$detail['total']) ?></strong></td></tr></tfoot>
      </table>
    </div>
  </div>
</section>
<?php endif; ?>
<script>
document.querySelectorAll('form select[name="status"][onchange], form select[name="status"]').forEach(select => {
  select.removeAttribute('onchange');
  select.addEventListener('change', async () => {
    const form = select.closest('form');
    const payload = {
      id: form.querySelector('[name="id"]')?.value,
      status: select.value,
      csrf: form.querySelector('[name="csrf"]')?.value
    };
    const csrfResponse = await fetch('../api/csrf.php', { headers: { Accept: 'application/json' } });
    const csrf = await csrfResponse.json();
    payload.csrf = csrf.csrf_token || payload.csrf;
    const response = await fetch('../api/admin-orders.php', {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': payload.csrf },
      body: JSON.stringify(payload)
    });
    const result = await response.json();
    if (result.success) {
      window.location.reload();
    } else {
      alert(result.message || 'Không thể cập nhật đơn hàng.');
    }
  });
});
</script>
<?php admin_layout_end(); ?>
