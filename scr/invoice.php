<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

$invoiceCode = trim((string)($_GET['invoice'] ?? ''));
$invoiceQuery = db()->prepare(
    'SELECT i.invoice_code,i.issued_at,o.id AS order_id,o.user_id,o.order_code,o.created_at,
            o.customer_name,o.phone,o.address,o.ward,o.province,o.payment_method,
            o.subtotal,o.shipping_fee,o.shipping_discount,o.discount,o.coupon_code,o.total,o.delivered_at
     FROM invoices i
     JOIN orders o ON o.id=i.order_id
     WHERE i.invoice_code=?
     LIMIT 1'
);
$invoiceQuery->execute([$invoiceCode]);
$invoice = $invoiceQuery->fetch();

if (!$invoice || (!is_admin() && (int)$invoice['user_id'] !== logged_in_user_id())) {
    http_response_code(404);
    $invoice = null;
}

$items = [];
$payment = null;
if ($invoice) {
    $itemsQuery = db()->prepare(
        'SELECT product_name,quantity,price
         FROM order_details
         WHERE order_id=?
         ORDER BY id'
    );
    $itemsQuery->execute([(int)$invoice['order_id']]);
    $items = $itemsQuery->fetchAll();

    $paymentQuery = db()->prepare(
        'SELECT method,status
         FROM payments
         WHERE order_id=?
         ORDER BY created_at DESC,id DESC
         LIMIT 1'
    );
    $paymentQuery->execute([(int)$invoice['order_id']]);
    $payment = $paymentQuery->fetch() ?: null;
}

$store = require __DIR__ . '/config/store.php';
$base_url = '.';
$page_title = $invoice ? 'Hóa đơn ' . $invoice['invoice_code'] : 'Không tìm thấy hóa đơn';
require __DIR__ . '/includes/header.php';
?>
<style>
@page { size: A4; margin: 12mm; }
@media print {
  html, body { background: #fff !important; }
  .topbar, .main-header, .footer, #toast, .invoice-actions { display: none !important; }
  .invoice-page { min-height: 0; padding: 0; background: #fff; }
  .invoice-container { width: 100%; max-width: none; padding: 0; }
  .invoice-paper { border: 0; border-radius: 0; padding: 0; box-shadow: none; }
  .invoice-paper .table-responsive { overflow: visible !important; }
  .invoice-items { table-layout: fixed; }
  .invoice-party, .invoice-items tr { break-inside: avoid; }
  .invoice-items thead { display: table-header-group; }
}
</style>
<main class="invoice-page">
  <div class="container invoice-container">
    <?php if (!$invoice): ?>
      <section class="customer-order-card">
        <div class="alert alert-warning mb-3">Không tìm thấy hóa đơn hoặc hóa đơn không thuộc tài khoản hiện tại.</div>
        <a class="btn btn-outline-success" href="account.php">Về tài khoản</a>
      </section>
    <?php else: ?>
      <div class="invoice-actions">
        <a class="btn btn-outline-success" href="track-order.php?code=<?= rawurlencode((string)$invoice['order_code']) ?>">
          <i class="fa-solid fa-arrow-left"></i> Theo dõi đơn hàng
        </a>
        <div>
          <button class="btn btn-outline-success" type="button" data-invoice-print>
            <i class="fa-solid fa-print"></i> In hóa đơn
          </button>
          <button class="btn btn-success" type="button" data-invoice-pdf>
            <i class="fa-solid fa-file-pdf"></i> Tải hóa đơn PDF
          </button>
        </div>
      </div>

      <article class="invoice-paper">
        <header class="invoice-heading">
          <div class="invoice-brand">
            <span class="invoice-logo"><i class="fa-solid fa-seedling" aria-hidden="true"></i></span>
            <div><strong><?= e($store['name']) ?></strong><span>Đặc sản quê hương, trọn vị miền Tây</span></div>
          </div>
          <div class="invoice-heading-title">
            <h1>HÓA ĐƠN GIAO HÀNG</h1>
            <span>Thông tin xác nhận đơn hàng</span>
          </div>
        </header>

        <section class="invoice-meta-grid" aria-label="Thông tin hóa đơn">
          <div><span>Mã hóa đơn</span><strong><?= e($invoice['invoice_code']) ?></strong></div>
          <div><span>Mã đơn hàng</span><strong><?= e($invoice['order_code']) ?></strong></div>
          <div><span>Ngày xuất hóa đơn</span><strong><?= date('d/m/Y H:i', strtotime((string)$invoice['issued_at'])) ?></strong></div>
          <div class="invoice-qr-wrap">
            <div data-invoice-qr aria-label="Mã QR tra cứu đơn hàng"></div>
            <small>Quét để mở chi tiết đơn hàng</small>
          </div>
        </section>

        <section class="invoice-parties">
          <div class="invoice-party">
            <h2>Thông tin người gửi</h2>
            <strong><?= e($store['name']) ?></strong>
            <span><?= e($store['address']) ?></span>
            <span>Điện thoại: <?= e($store['phone']) ?></span>
          </div>
          <div class="invoice-party">
            <h2>Thông tin người nhận</h2>
            <strong><?= e($invoice['customer_name']) ?></strong>
            <span>Điện thoại: <?= e($invoice['phone']) ?></span>
            <span><?= e($invoice['address']) ?><?= $invoice['ward'] ? ', ' . e($invoice['ward']) : '' ?><?= $invoice['province'] ? ', ' . e($invoice['province']) : '' ?></span>
          </div>
        </section>

        <section class="invoice-items-section">
          <h2>Chi tiết sản phẩm</h2>
          <div class="table-responsive">
            <table class="invoice-items">
              <thead>
                <tr><th>STT</th><th>Tên sản phẩm</th><th class="text-end">Số lượng</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr>
              </thead>
              <tbody>
              <?php foreach ($items as $index => $item): ?>
                <tr>
                  <td><?= $index + 1 ?></td>
                  <td><?= e($item['product_name']) ?></td>
                  <td class="text-end"><?= (int)$item['quantity'] ?></td>
                  <td class="text-end"><?= money((float)$item['price']) ?></td>
                  <td class="text-end"><?= money((float)$item['price'] * (int)$item['quantity']) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$items): ?>
                <tr><td colspan="5" class="text-center">Không có sản phẩm trong hóa đơn.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="invoice-bottom-grid">
          <div class="invoice-payment">
            <h2>Thông tin thanh toán</h2>
            <div><span>Phương thức</span><strong><?= ($payment['method'] ?? $invoice['payment_method']) === 'COD' ? 'Thanh toán khi nhận hàng (COD)' : 'Chuyển khoản ngân hàng' ?></strong></div>
            <div><span>Trạng thái</span><strong>
              <?php
                $paymentStatus = (string)($payment['status'] ?? 'pending');
                echo e(match ($paymentStatus) {
                    'paid', 'completed', 'success' => 'Đã thanh toán',
                    'failed' => 'Thanh toán thất bại',
                    'refunded' => 'Đã hoàn tiền',
                    default => 'Chưa xác nhận thanh toán',
                });
              ?>
            </strong></div>
            <div><span>Ngày giao thành công</span><strong><?= $invoice['delivered_at'] ? date('d/m/Y H:i', strtotime((string)$invoice['delivered_at'])) : 'Chưa ghi nhận' ?></strong></div>
          </div>
          <div class="invoice-totals">
            <div><span>Tổng tiền hàng</span><strong><?= money((float)$invoice['subtotal']) ?></strong></div>
            <div><span>Phí vận chuyển</span><strong><?= money((float)$invoice['shipping_fee']) ?></strong></div>
            <?php if ((float)$invoice['shipping_discount'] > 0): ?>
              <div><span>Voucher miễn phí vận chuyển</span><strong>-<?= money((float)$invoice['shipping_discount']) ?></strong></div>
            <?php endif; ?>
            <?php if (!empty($invoice['coupon_code'])): ?>
              <div><span>Mã voucher <?= e($invoice['coupon_code']) ?></span><strong>-<?= money((float)$invoice['discount']) ?></strong></div>
            <?php elseif ((float)$invoice['discount'] > 0): ?>
              <div><span>Giảm giá</span><strong>-<?= money((float)$invoice['discount']) ?></strong></div>
            <?php endif; ?>
            <div class="invoice-total"><span>Tổng thanh toán</span><strong><?= money((float)$invoice['total']) ?></strong></div>
          </div>
        </section>

        <footer class="invoice-confirmation">
          <div>
            <strong>Xác nhận giao hàng thành công</strong>
            <span><?= $invoice['delivered_at'] ? date('d/m/Y H:i', strtotime((string)$invoice['delivered_at'])) : 'Chưa ghi nhận thời điểm giao thành công' ?></span>
          </div>
          <div class="invoice-signature"><span>Chữ ký người nhận (nếu cần)</span></div>
          <p>Cảm ơn Quý khách đã tin tưởng và mua sắm tại <?= e($store['name']) ?>!</p>
        </footer>
      </article>
    <?php endif; ?>
  </div>
</main>
<?php if ($invoice): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(() => {
  const qrTarget = document.querySelector('[data-invoice-qr]');
  const detailUrl = new URL('order-detail.php?code=<?= rawurlencode((string)$invoice['order_code']) ?>', window.location.href).href;
  if (qrTarget && window.QRCode) {
    new QRCode(qrTarget, { text: detailUrl, width: 104, height: 104, correctLevel: QRCode.CorrectLevel.M });
  }
  document.querySelectorAll('[data-invoice-print], [data-invoice-pdf]').forEach((button) => {
    button.addEventListener('click', () => window.print());
  });
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
