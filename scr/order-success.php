<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/vietqr.php';

$code = trim((string)($_GET['code'] ?? ''));
$order = null;
if ($code !== '') {
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_code=?');
    $stmt->execute([$code]);
    $order = $stmt->fetch();
}

$base_url = '.';
$page_title = 'Đặt hàng thành công';
$showBankPayment = $order && $order['payment_method'] === 'bank';
if ($showBankPayment) {
    $vietqrConfig = vietqr_config();
    $vietqrConfigured = vietqr_is_configured($vietqrConfig);
    $transferContent = vietqr_transfer_content((string)$order['order_code'], $vietqrConfig);
    $transferAmount = (int)round((float)$order['total']);
    $transferQrUrl = $vietqrConfigured
        ? vietqr_image_url($transferAmount, $transferContent, $vietqrConfig)
        : null;
    $showQrImmediately = true;
}
require __DIR__ . '/includes/header.php';
?>
<main class="section">
  <div class="container">
    <div class="text-center mx-auto" style="max-width:760px">
      <div class="brand-mark mx-auto mb-3"><i class="fa-solid fa-check"></i></div>
      <h2>Đặt hàng thành công!</h2>
      <p>Cảm ơn bạn đã mua sắm tại Đặc Sản Vĩnh Long.</p>
    </div>
    <?php if ($order): ?>
      <div class="filter-box text-start mx-auto order-confirmation">
        <p><strong>Mã đơn hàng:</strong> <?= e((string)$order['order_code']) ?></p>
        <p><strong>Người nhận:</strong> <?= e((string)$order['customer_name']) ?></p>
        <p><strong>Tổng thanh toán:</strong> <span class="text-danger"><?= money((float)$order['total']) ?></span></p>
        <p><strong>Trạng thái giao hàng:</strong> Đang đóng gói</p>
        <p class="mb-0"><strong>Trạng thái thanh toán:</strong> <?= $showBankPayment ? 'Chờ xác nhận giao dịch' : 'Thanh toán khi nhận hàng' ?></p>
        <?php if ($order['user_id']): ?><p class="mt-3 mb-0"><a class="btn btn-outline-success" href="order-detail.php?code=<?= rawurlencode($order['order_code']) ?>">Xem chi tiết đơn hàng</a></p><?php endif; ?>
      </div>
      <?php if ($showBankPayment): ?>
        <div class="mx-auto mt-4 order-confirmation">
          <div class="alert alert-info" role="status">
            Đơn hàng đang chờ xác nhận thanh toán. Việc tạo đơn hoặc quét mã không tự động xác nhận giao dịch.
          </div>
          <?php require __DIR__ . '/includes/vietqr-payment-box.php'; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="alert alert-warning mx-auto order-confirmation">Không tìm thấy đơn hàng tương ứng.</div>
    <?php endif; ?>
    <div class="text-center">
      <a class="btn btn-green mt-3" href="products.php">Tiếp tục mua sắm</a>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
