<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/promotions.php';
if (!is_logged_in()) {
    header('Location: login.php?redirect=cart.php');
    exit;
}

$base_url = '.';
$page_title = 'Giỏ hàng';
$cart = $_SESSION['cart'] ?? [];
$subtotal = cart_total();
$shippingFee = configured_shipping_fee();
$shippingPromotion = active_free_shipping_promotion(logged_in_user_id());
$shippingDiscount = $shippingPromotion ? $shippingFee : 0.0;
$couponCode = is_string($_SESSION['cart_coupon_code'] ?? null)
    ? $_SESSION['cart_coupon_code']
    : '';
$coupon = null;
$couponDiscount = 0.0;
$couponError = '';

if (!$cart) {
    unset($_SESSION['cart_coupon_code']);
    $couponCode = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $couponError = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } elseif (($_POST['action'] ?? '') === 'apply_coupon') {
        $postedCouponCode = $_POST['coupon_code'] ?? '';
        if (!is_string($postedCouponCode)) {
            $couponError = 'Mã voucher không hợp lệ.';
        } else {
            unset($_SESSION['cart_coupon_code']);
            $couponCode = trim($postedCouponCode);
            $result = calculate_coupon_discount($couponCode, $subtotal);
            if ($result['error'] !== '') {
                $couponError = $result['error'];
                $couponCode = '';
            } else {
                $coupon = $result['coupon'];
                $couponCode = (string)$coupon['code'];
                $couponDiscount = (float)$result['discount'];
                $_SESSION['cart_coupon_code'] = $couponCode;
            }
        }
    } elseif (($_POST['action'] ?? '') === 'remove_coupon') {
        unset($_SESSION['cart_coupon_code']);
        $couponCode = '';
    }
}

if ($couponCode !== '' && $couponError === '' && $coupon === null) {
    $result = calculate_coupon_discount($couponCode, $subtotal);
    if ($result['error'] !== '') {
        unset($_SESSION['cart_coupon_code']);
        $couponCode = '';
        $couponError = $result['error'];
    } else {
        $coupon = $result['coupon'];
        $couponDiscount = (float)$result['discount'];
    }
}

$total = max(0, round($subtotal + $shippingFee - $shippingDiscount - $couponDiscount));
require __DIR__ . '/includes/header.php';
?>
<main class="section cart-page">
  <div class="container">
    <h2 class="mb-4">Giỏ hàng của bạn</h2>
    <?php if (!$cart): ?>
      <div class="alert alert-light">Giỏ hàng đang trống. <a href="products.php">Tiếp tục mua sắm</a></div>
    <?php else: ?>
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="table-responsive">
            <table class="table align-middle cart-table">
              <thead>
                <tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th><th></th></tr>
              </thead>
              <tbody>
                <?php foreach ($cart as $item): ?>
                  <?php $cartImage = product_image_url((int)$item['id']); $cartUnit = product_unit_label($item); ?>
                  <tr data-id="<?= (int)$item['id'] ?>">
                    <td>
                      <div class="cart-product-cell">
                        <?php if ($cartImage): ?>
                          <img src="<?= e($cartImage) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                        <?php else: ?>
                          <div class="no-cart-image" aria-label="Chưa có hình ảnh"><i class="fa-solid fa-image"></i></div>
                        <?php endif; ?>
                        <strong><?= e($item['name']) ?></strong>
                      </div>
                    </td>
                    <td><?= money($item['price']) ?><?= $cartUnit ? ' / ' . e($cartUnit) : '' ?></td>
                    <td>
                      <div class="qty" aria-label="Số lượng">
                        <button type="button" aria-label="Giảm số lượng" onclick="cartSet(<?= (int)$item['id'] ?>,-1)">−</button>
                        <input class="cart-qty" aria-label="Số lượng sản phẩm" value="<?= (int)$item['quantity'] ?>">
                        <button type="button" aria-label="Tăng số lượng" onclick="cartSet(<?= (int)$item['id'] ?>,1)">+</button>
                      </div>
                    </td>
                    <td class="line-total"><?= money($item['price'] * $item['quantity']) ?></td>
                    <td><button class="btn btn-sm btn-outline-danger" type="button" aria-label="Xóa sản phẩm" onclick="cartRemove(<?= (int)$item['id'] ?>)">×</button></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <button class="btn btn-outline-danger" type="button" onclick="cartClear()">Xóa toàn bộ</button>
        </div>
        <aside class="col-lg-4">
          <div class="filter-box cart-summary">
            <h5>Tóm tắt đơn hàng</h5>
            <div class="d-flex justify-content-between mt-3"><span>Tạm tính</span><strong id="subtotal"><?= money($subtotal) ?></strong></div>
            <div class="d-flex justify-content-between mt-2">
              <span>Phí vận chuyển</span>
              <strong><?= $shippingDiscount > 0 ? '<del>' . money($shippingFee) . '</del> Miễn phí' : money($shippingFee) ?></strong>
            </div>
            <?php if ($shippingPromotion && $shippingDiscount > 0): ?>
              <div class="cart-discount-row"><span>Voucher <?= e($shippingPromotion['name']) ?></span><strong>-<?= money($shippingDiscount) ?></strong></div>
            <?php endif; ?>

            <div class="cart-voucher-box">
              <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="apply_coupon">
                <label class="form-label" for="cart-coupon-code">Mã voucher giảm giá</label>
                <div class="input-group">
                  <input class="form-control" id="cart-coupon-code" name="coupon_code" value="<?= e($couponCode) ?>" maxlength="50" autocomplete="off" placeholder="Nhập mã voucher">
                  <button class="btn btn-green" type="submit">Áp dụng</button>
                </div>
              </form>
              <?php if ($couponError !== ''): ?><div class="alert alert-danger mt-2 mb-0"><?= e($couponError) ?></div><?php endif; ?>
              <?php if ($coupon): ?>
                <div class="cart-applied-coupon">
                  <span>Mã <?= e($coupon['code']) ?> đã áp dụng</span>
                  <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="remove_coupon">
                    <button class="btn btn-sm btn-link" type="submit">Gỡ mã</button>
                  </form>
                </div>
                <div class="cart-discount-row"><span>Giảm giá voucher</span><strong>-<?= money($couponDiscount) ?></strong></div>
              <?php endif; ?>
            </div>

            <hr>
            <div class="d-flex justify-content-between cart-total-row"><strong>Tổng</strong><strong class="text-danger" id="grandTotal"><?= money($total) ?></strong></div>
            <a class="btn btn-green w-100 mt-3" href="checkout.php">Tiến hành thanh toán</a>
          </div>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</main>
<script>
async function cartSet(id,n){const row=document.querySelector('tr[data-id="'+id+'"]');const input=row.querySelector('.cart-qty');const qty=Math.max(1,parseInt(input.value||1)+n);input.value=qty;const f=new FormData();f.append('action','set');f.append('product_id',id);f.append('quantity',qty);await fetch('api/cart.php',{method:'POST',body:f});location.reload()}
async function cartRemove(id){const f=new FormData();f.append('action','remove');f.append('product_id',id);await fetch('api/cart.php',{method:'POST',body:f});location.reload()}
async function cartClear(){const f=new FormData();f.append('action','clear');await fetch('api/cart.php',{method:'POST',body:f});location.reload()}
document.querySelectorAll('.cart-qty').forEach(input=>input.addEventListener('change',()=>{const row=input.closest('tr[data-id]');cartSet(parseInt(row.dataset.id,10),0)}));
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
