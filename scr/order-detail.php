<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/order_tracking.php';

if (!is_logged_in()) {
    header('Location: login.php?redirect=account.php');
    exit;
}

$code = trim((string)($_GET['code'] ?? ''));
$order = null;
$items = [];
if ($code !== '') {
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_code=? AND user_id=? LIMIT 1');
    $stmt->execute([$code, logged_in_user_id()]);
    $order = $stmt->fetch();
    if ($order) {
        $itemsStmt = db()->prepare(
            'SELECT od.product_name,od.price,od.quantity,p.id AS product_id,
                    (SELECT pi.image_url FROM product_images pi
                     WHERE pi.product_id=p.id AND pi.is_primary=1 LIMIT 1) AS image_url
             FROM order_details od
             LEFT JOIN products p ON p.id=od.product_id
             WHERE od.order_id=?'
        );
        $itemsStmt->execute([(int)$order['id']]);
        $items = $itemsStmt->fetchAll();

        $lastStatus = db()->prepare(
            'SELECT delivery_status,note,location,created_at
             FROM order_status_history WHERE order_id=? ORDER BY created_at DESC LIMIT 1'
        );
        $lastStatus->execute([(int)$order['id']]);
        $latest = $lastStatus->fetch() ?: null;
    }
}

$base_url = '.';
$page_title = 'Chi tiết đơn hàng';
require __DIR__ . '/includes/header.php';
?>
<main class="customer-order-page">
  <div class="container">
    <?php if (!$order): ?>
      <div class="customer-order-card mt-4">
        <div class="alert alert-warning mb-0">Không tìm thấy đơn hàng hoặc đơn không thuộc tài khoản hiện tại.</div>
      </div>
    <?php else: ?>
      <div class="customer-order-topbar">
        <a class="customer-order-back" href="account.php" aria-label="Quay lại tài khoản"><i class="fa-solid fa-angle-left"></i></a>
        <div>
          <span>CHI TIẾT ĐƠN HÀNG</span>
          <strong><?= e($order['order_code']) ?></strong>
        </div>
      </div>

      <section class="customer-order-card shipping-summary">
        <div class="shipping-summary-icon"><i class="fa-solid fa-truck-fast"></i></div>
        <div class="shipping-summary-copy">
          <strong data-summary-status><?= e(order_tracking_status_label((string)$order['status'])) ?></strong>
          <small data-summary-updated><?= $order['delivery_updated_at'] ? date('d/m/Y H:i', strtotime($order['delivery_updated_at'])) : date('d/m/Y H:i', strtotime($order['created_at'])) ?></small>
          <?php if (!empty($order['courier_name'])): ?>
            <small><?= e($order['courier_name']) ?><?= !empty($order['tracking_code']) ? ' - ' . e($order['tracking_code']) : '' ?></small>
          <?php endif; ?>
        </div>
        <a class="shipping-summary-view" href="track-order.php?code=<?= rawurlencode($order['order_code']) ?>">XEM</a>
      </section>

      <section class="customer-order-card receiving-info">
        <h2><i class="fa-solid fa-location-dot"></i> Thông tin giao hàng</h2>
        <div class="receiving-address">
          <strong><?= e($order['customer_name']) ?> <span><?= e($order['phone']) ?></span></strong>
          <p><?= e($order['address']) ?><?= $order['ward'] ? ', ' . e($order['ward']) : '' ?><?= $order['province'] ? ', ' . e($order['province']) : '' ?></p>
        </div>
      </section>

      <section class="customer-order-card order-products">
        <div class="customer-order-shop">
          <span class="shop-badge"><i class="fa-solid fa-seedling"></i></span>
          <strong>Đặc Sản Vĩnh Long</strong>
        </div>
        <?php foreach ($items as $item): ?>
          <div class="customer-order-product">
            <?php if (!empty($item['image_url'])): ?>
              <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['product_name']) ?>">
            <?php else: ?>
              <div class="customer-order-product-placeholder"><i class="fa-solid fa-box"></i></div>
            <?php endif; ?>
            <div class="customer-order-product-info">
              <strong><?= e($item['product_name']) ?></strong>
              <small>x<?= (int)$item['quantity'] ?></small>
            </div>
            <div class="customer-order-product-price"><?= money((float)$item['price'] * (int)$item['quantity']) ?></div>
          </div>
        <?php endforeach; ?>
        <div class="customer-order-price-row"><span>Tổng tiền hàng</span><strong><?= money((float)$order['subtotal']) ?></strong></div>
        <div class="customer-order-price-row"><span>Phí vận chuyển</span><strong><?= money((float)$order['shipping_fee']) ?></strong></div>
        <div class="customer-order-price-row grand"><span>Tổng thanh toán</span><strong><?= money((float)$order['total']) ?></strong></div>
      </section>

      <section class="customer-order-card order-meta">
        <div><span>Mã đơn hàng</span><strong><?= e($order['order_code']) ?></strong></div>
        <div><span>Ngày đặt hàng</span><strong><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></strong></div>
        <div><span>Phương thức thanh toán</span><strong><?= $order['payment_method']==='COD'?'Thanh toán khi nhận hàng':'Chuyển khoản VietQR' ?></strong></div>
      </section>
    <?php endif; ?>
  </div>
</main>
<script src="assets/js/customer-order.js?v=1"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
