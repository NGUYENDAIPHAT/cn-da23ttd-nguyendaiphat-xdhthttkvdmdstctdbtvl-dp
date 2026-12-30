<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

$method = api_require_method(['GET', 'PATCH']);
if (!is_logged_in() || !is_admin()) {
    api_json_response(['success' => false, 'message' => 'Chỉ quản trị viên mới được truy cập.'], 403);
}

$allowedStatuses = ['new', 'confirmed', 'processing', 'shipping', 'delivering', 'completed', 'cancelled'];
if ($method === 'PATCH') {
    $data = api_request_data();
    if (!api_verify_csrf($data)) {
        api_json_response(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
    }
    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
    $status = (string)($data['status'] ?? '');
    if ($id === false || $id < 1 || !in_array($status, $allowedStatuses, true)) {
        api_json_response(['success' => false, 'message' => 'ID hoặc trạng thái đơn hàng không hợp lệ.'], 422);
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $check = $pdo->prepare('SELECT id,status FROM orders WHERE id=? FOR UPDATE');
        $check->execute([$id]);
        $order = $check->fetch();
        if (!$order) throw new RuntimeException('Không tìm thấy đơn hàng.');
        $oldStatus = (string)$order['status'];
        if ($status === 'cancelled' && $oldStatus !== 'cancelled') {
            $items = $pdo->prepare('SELECT product_id,quantity FROM order_details WHERE order_id=?');
            $items->execute([$id]);
            $restore = $pdo->prepare(
                'UPDATE products SET stock=stock+?,sold_count=GREATEST(0,sold_count-?),status=IF(stock+?>0,\'active\',status) WHERE id=?'
            );
            $log = $pdo->prepare(
                'INSERT INTO stock_logs(product_id,old_quantity,new_quantity,changed_by,reason) VALUES(?,?,?,?,?)'
            );
            foreach ($items->fetchAll() as $item) {
                $productId = (int)$item['product_id'];
                $quantity = (int)$item['quantity'];
                $current = $pdo->prepare('SELECT stock FROM products WHERE id=?');
                $current->execute([$productId]);
                $oldStock = (int)$current->fetchColumn();
                $restore->execute([$quantity, $quantity, $quantity, $productId]);
                $log->execute([$productId, $oldStock, $oldStock + $quantity, logged_in_user_id(), 'Hủy đơn hàng #' . $id]);
            }
        }
        $deliveryStatus = [
            'new' => 'packing',
            'confirmed' => 'packing',
            'processing' => 'packing',
            'shipping' => 'shipping',
            'delivering' => 'delivering',
            'completed' => 'delivered',
            'cancelled' => 'cancelled',
        ][$status] ?? 'packing';
        $pdo->prepare(
            'UPDATE orders SET status=?,delivery_status=?,delivery_updated_at=CURRENT_TIMESTAMP
             WHERE id=?'
        )->execute([$status, $deliveryStatus, $id]);
        $pdo->prepare(
            'INSERT INTO order_status_history(order_id,delivery_status,note,location,changed_by)
             VALUES(?,?,?,?,?)'
        )->execute([$id, $deliveryStatus, 'Quản trị viên đã cập nhật trạng thái đơn hàng', null, logged_in_user_id()]);
        if ($status === 'completed') {
            $pdo->prepare(
                "UPDATE payments SET status='paid' WHERE order_id=? AND status='pending'"
            )->execute([$id]);
            $pdo->prepare("UPDATE orders SET delivered_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$id]);
        }
        $pdo->commit();
        api_json_response(['success' => true, 'message' => 'Đã cập nhật trạng thái đơn hàng.', 'data' => ['id' => $id, 'status' => $status]]);
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        api_json_response(['success' => false, 'message' => $exception->getMessage()], 404);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Admin order API failed: ' . $exception->getMessage());
        api_json_response(['success' => false, 'message' => 'Không thể cập nhật đơn hàng.'], 500);
    }
}

if (isset($_GET['id']) || isset($_GET['code'])) {
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    $code = trim((string)($_GET['code'] ?? ''));
    $pdo = db();
    if ($id !== false && $id !== null && $id > 0) {
        $orderQuery = $pdo->prepare('SELECT * FROM orders WHERE id=?');
        $orderQuery->execute([$id]);
    } elseif ($code !== '') {
        $orderQuery = $pdo->prepare('SELECT * FROM orders WHERE order_code=?');
        $orderQuery->execute([$code]);
    } else {
        api_json_response(['success' => false, 'message' => 'Cần truyền id hoặc code đơn hàng.'], 400);
    }
    $order = $orderQuery->fetch();
    if (!$order) {
        api_json_response(['success' => false, 'message' => 'Không tìm thấy đơn hàng.'], 404);
    }
    $itemsQuery = $pdo->prepare(
        'SELECT od.product_id,od.product_name,od.price,od.quantity
         FROM order_details od WHERE od.order_id=? ORDER BY od.id'
    );
    $itemsQuery->execute([(int)$order['id']]);
    $order['items'] = $itemsQuery->fetchAll();
    api_json_response(['success' => true, 'message' => 'Lấy chi tiết đơn hàng thành công.', 'data' => $order]);
}

$search = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$perPage = filter_var($_GET['per_page'] ?? 12, FILTER_VALIDATE_INT);
if ($page === false || $page < 1 || $perPage === false || $perPage < 1 || $perPage > 50) {
    api_json_response(['success' => false, 'message' => 'Tham số phân trang không hợp lệ.'], 400);
}
if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
    api_json_response(['success' => false, 'message' => 'Trạng thái đơn hàng không hợp lệ.'], 400);
}

$conditions = [];
$parameters = [];
if ($search !== '') {
    $conditions[] = '(o.order_code LIKE ? OR o.customer_name LIKE ? OR o.phone LIKE ?)';
    $searchLike = '%' . $search . '%';
    array_push($parameters, $searchLike, $searchLike, $searchLike);
}
if ($status !== '') {
    $conditions[] = 'o.status=?';
    $parameters[] = $status;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$pdo = db();
$count = $pdo->prepare('SELECT COUNT(*) FROM orders o ' . $where);
$count->execute($parameters);
$total = (int)$count->fetchColumn();
$offset = ($page - 1) * $perPage;
$query = $pdo->prepare(
    'SELECT o.id,o.order_code,o.customer_name,o.phone,o.email,o.address,o.payment_method,o.subtotal,
            o.shipping_fee,o.discount,o.total,o.status,o.created_at
     FROM orders o ' . $where . ' ORDER BY o.created_at DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset
);
$query->execute($parameters);
$orders = $query->fetchAll();

$stats = [
    'orders' => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='new'")->fetchColumn(),
    'revenue' => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='completed'")->fetchColumn(),
];
api_json_response([
    'success' => true,
    'message' => 'Lấy danh sách đơn hàng thành công.',
    'data' => $orders,
    'meta' => ['page' => (int)$page, 'per_page' => (int)$perPage, 'total' => $total, 'total_pages' => (int)ceil($total / $perPage)],
    'stats' => $stats,
]);
