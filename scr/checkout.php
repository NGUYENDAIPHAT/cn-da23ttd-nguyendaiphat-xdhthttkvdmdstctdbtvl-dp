<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/vietqr.php';
require_once __DIR__ . '/includes/promotions.php';
if (!is_logged_in()) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

$vietqrConfig = vietqr_config();
$vietqrConfigured = vietqr_is_configured($vietqrConfig);
$db = db();
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$buyNowId = (int)($_GET['buy_now'] ?? 0);
if ($buyNowId > 0) {
    $buyNow = $db->prepare(
        'SELECT p.id,p.name,p.slug,p.sku,COALESCE(p.sale_price,p.price) AS price,p.stock,
                (SELECT pi.image_url FROM product_images pi
                 WHERE pi.product_id=p.id AND pi.is_primary=1 LIMIT 1) AS image_url
         FROM products p
         WHERE p.id=? AND p.status=\'active\'
           AND ' . seller_public_product_condition('p')
    );
    $buyNow->execute([$buyNowId]);
    if ($product = $buyNow->fetch()) {
        $_SESSION['cart'][$buyNowId] = [
            'id' => (int)$product['id'],
            'name' => $product['name'],
            'slug' => $product['slug'],
            'sku' => $product['sku'],
            'price' => (float)$product['price'],
            'image_url' => $product['image_url'],
            'quantity' => 1,
        ];
        persist_cart_to_database();
    }
}

$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart) || !$cart) {
    header('Location: cart.php');
    exit;
}

$cartIds = [];
foreach ($cart as $key => $item) {
    $id = (int)($item['id'] ?? $key);
    if ($id > 0) {
        $cartIds[$id] = $id;
    }
}
if (!$cartIds) {
    $_SESSION['cart'] = [];
    clear_database_cart(logged_in_user_id());
    header('Location: cart.php');
    exit;
}

$cartProductsQuery = $db->prepare(
    'SELECT p.id,p.name,p.slug,p.sku,COALESCE(p.sale_price,p.price) AS price,p.stock,
            (SELECT pi.image_url FROM product_images pi
             WHERE pi.product_id=p.id AND pi.is_primary=1 LIMIT 1) AS image_url
     FROM products p
     WHERE p.status=\'active\'
       AND ' . seller_public_product_condition('p') . '
       AND p.id IN (' . implode(',', array_fill(0, count($cartIds), '?')) . ')'
);
$cartProductsQuery->execute(array_values($cartIds));
$productsById = [];
foreach ($cartProductsQuery->fetchAll() as $product) {
    $productsById[(int)$product['id']] = $product;
}

$cartItems = [];
$cartError = '';
$subtotal = 0.0;
foreach ($cart as $key => $item) {
    $id = (int)($item['id'] ?? $key);
    $quantity = max(1, (int)($item['quantity'] ?? 1));
    if (!isset($productsById[$id])) {
        $cartError = 'Một sản phẩm trong giỏ không còn khả dụng. Vui lòng quay lại giỏ hàng để kiểm tra.';
        continue;
    }
    $product = $productsById[$id];
    if ($quantity > (int)$product['stock']) {
        $cartError = 'Số lượng một sản phẩm vượt quá tồn kho. Vui lòng cập nhật giỏ hàng trước khi thanh toán.';
    }
    $line = [
        'id' => $id,
        'name' => $product['name'],
        'slug' => $product['slug'],
        'sku' => $product['sku'],
        'price' => (float)$product['price'],
        'image_url' => $product['image_url'],
        'quantity' => $quantity,
    ];
    $cartItems[] = $line;
    $subtotal += $line['price'] * $quantity;
    $_SESSION['cart'][$id] = $line;
}

$shipping = configured_shipping_fee();
$shippingPromotion = active_free_shipping_promotion(logged_in_user_id());
$shippingDiscount = $shippingPromotion ? $shipping : 0.0;
$storedCouponCode = $_SESSION['cart_coupon_code'] ?? '';
$couponCode = is_string($storedCouponCode) ? trim($storedCouponCode) : '';
$coupon = null;
$couponDiscount = 0.0;
$couponError = is_string($storedCouponCode) ? '' : 'Mã voucher trong giỏ hàng không hợp lệ. Vui lòng kiểm tra lại giỏ hàng.';
if (!is_string($storedCouponCode)) {
    unset($_SESSION['cart_coupon_code']);
}
if ($couponCode !== '') {
    $couponResult = calculate_coupon_discount($couponCode, $subtotal);
    if ($couponResult['error'] !== '') {
        $couponError = $couponResult['error'];
    } else {
        $coupon = $couponResult['coupon'];
        $couponDiscount = (float)$couponResult['discount'];
    }
}
$discount = 0.0;
$subtotal = round($subtotal);
if ($coupon) {
    $discount = $couponDiscount;
}
$total = max(0, round($subtotal + $shipping - $shippingDiscount - $discount));
$orderCode = (string)($_SESSION['checkout_order_code'] ?? '');
if (!preg_match('/^VL\d{8}-[A-F0-9]{6}$/', $orderCode)) {
    $orderCode = 'VL' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $_SESSION['checkout_order_code'] = $orderCode;
}
$error = $cartError !== '' ? $cartError : $couponError;
$payment = (string)($_POST['payment'] ?? 'COD');
if (!in_array($payment, ['COD', 'bank'], true)) {
    $payment = 'COD';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } elseif (!hash_equals($orderCode, (string)($_POST['order_code'] ?? ''))) {
        $error = 'Phiên thanh toán đã thay đổi. Vui lòng tải lại trang và thử lại.';
    } elseif ($cartError !== '') {
        $error = $cartError;
    } elseif ($couponError !== '') {
        $error = $couponError;
    } else {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $province = trim((string)($_POST['province'] ?? ''));
        $ward = trim((string)($_POST['ward'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));

        if (mb_strlen($name) < 2 || mb_strlen($phone) < 8 || mb_strlen($address) < 5) {
            $error = 'Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Vui lòng nhập địa chỉ email hợp lệ.';
        } elseif ($payment === 'bank' && !$vietqrConfigured) {
            $error = 'Chưa thể đặt đơn chuyển khoản: vui lòng cấu hình tài khoản VietQR trong config/vietqr.php.';
        } else {
            try {
                $db->beginTransaction();
                $lockedProducts = [];
                $lockedSubtotal = 0.0;
                $lockProduct = $db->prepare(
                    'SELECT p.id,p.name,COALESCE(p.sale_price,p.price) AS price,p.stock
                     FROM products p
                     WHERE p.id=? AND p.status=\'active\'
                       AND ' . seller_public_product_condition('p') . '
                     FOR UPDATE'
                );
                foreach ($cartItems as $item) {
                    $lockProduct->execute([$item['id']]);
                    $locked = $lockProduct->fetch();
                    if (!$locked || (int)$locked['stock'] < $item['quantity']) {
                        throw new RuntimeException('Sản phẩm không còn đủ tồn kho.');
                    }
                    $lockedProducts[$item['id']] = $locked;
                    $lockedSubtotal += (float)$locked['price'] * $item['quantity'];
                }

                $lockedSubtotal = round($lockedSubtotal);
                $lockedShipping = configured_shipping_fee();
                $lockedPromotion = active_free_shipping_promotion(logged_in_user_id());
                $lockedShippingDiscount = $lockedPromotion ? $lockedShipping : 0.0;
                $lockedCoupon = null;
                $lockedCouponDiscount = 0.0;
                if ($couponCode !== '') {
                    $couponResult = calculate_coupon_discount($couponCode, $lockedSubtotal, true);
                    if ($couponResult['error'] !== '') {
                        throw new RuntimeException($couponResult['error']);
                    }
                    $lockedCoupon = $couponResult['coupon'];
                    $lockedCouponDiscount = (float)$couponResult['discount'];
                }
                $lockedTotal = max(0, round(
                    $lockedSubtotal + $lockedShipping - $lockedShippingDiscount - $lockedCouponDiscount
                ));
                $insertOrder = $db->prepare(
                    'INSERT INTO orders
                     (user_id,order_code,customer_name,phone,email,address,province,ward,note,
                      payment_method,subtotal,shipping_fee,shipping_discount,discount,coupon_code,total,
                      status,delivery_status,delivery_updated_at,delivery_estimated_at)
                     VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'new\',\'packing\',CURRENT_TIMESTAMP,
                            NULL)'
                );
                $insertOrder->execute([
                    $_SESSION['user']['id'] ?? null,
                    $orderCode,
                    $name,
                    $phone,
                    $email,
                    $address,
                    $province,
                    $ward,
                    $note,
                    $payment,
                    $lockedSubtotal,
                    $lockedShipping,
                    $lockedShippingDiscount,
                    $lockedCouponDiscount,
                    $lockedCoupon['code'] ?? null,
                    $lockedTotal,
                ]);
                $orderId = (int)$db->lastInsertId();
                $deliveryHistory = $db->prepare(
                    'INSERT INTO order_status_history(order_id,delivery_status,note,location,changed_by)
                     VALUES(?,?,?,?,?)'
                );
                $deliveryHistory->execute([
                    $orderId,
                    'created',
                    'Đơn hàng đã được tạo',
                    'Vĩnh Long',
                    (int)($_SESSION['user']['id'] ?? 0) ?: null,
                ]);
                $insertDetail = $db->prepare(
                    'INSERT INTO order_details(order_id,product_id,product_name,price,quantity) VALUES(?,?,?,?,?)'
                );
                $updateStock = $db->prepare(
                    'UPDATE products
                     SET status=IF(stock-?<=0,\'inactive\',\'active\'),
                         stock=stock-?, sold_count=sold_count+?
                     WHERE id=? AND stock>=?'
                );
                $insertStockLog = $db->prepare(
                    'INSERT INTO stock_logs
                        (product_id, old_quantity, new_quantity, changed_by, reason)
                     VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($cartItems as $item) {
                    $product = $lockedProducts[$item['id']];
                    $insertDetail->execute([
                        $orderId,
                        $item['id'],
                        $product['name'],
                        $product['price'],
                        $item['quantity'],
                    ]);
                    $newStock = (int)$product['stock'] - (int)$item['quantity'];
                    $updateStock->execute([
                        $item['quantity'],
                        $item['quantity'],
                        $item['quantity'],
                        $item['id'],
                        $item['quantity'],
                    ]);
                    if ($updateStock->rowCount() !== 1) {
                        throw new RuntimeException('Không thể cập nhật tồn kho.');
                    }
                    $insertStockLog->execute([
                        $item['id'],
                        (int)$product['stock'],
                        $newStock,
                        (int)($_SESSION['user']['id'] ?? 0) ?: null,
                        'Đơn hàng ' . $orderCode,
                    ]);
                }
                $insertPayment = $db->prepare(
                    'INSERT INTO payments(order_id,method,amount,status) VALUES(?,?,?,?)'
                );
                $insertPayment->execute([$orderId, $payment, $lockedTotal, 'pending']);
                $db->commit();

                $_SESSION['cart'] = [];
                unset($_SESSION['cart_coupon_code']);
                unset($_SESSION['checkout_order_code']);
                header('Location: order-success.php?code=' . urlencode($orderCode));
                exit;
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Checkout database error: ' . $exception->getMessage());
                $error = 'Không thể lưu đơn hàng do lỗi xử lý dữ liệu. Vui lòng thử lại.';
            } catch (RuntimeException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $error = $exception->getMessage();
            }
        }
    }
}

$page_title = 'Thanh toán';
$base_url = '.';
$transferContent = vietqr_transfer_content($orderCode, $vietqrConfig);
$transferAmount = (int)$total;
$transferQrUrl = $vietqrConfigured ? vietqr_image_url((int)$total, $transferContent, $vietqrConfig) : null;
$formValues = [
    'full_name' => $_POST['full_name'] ?? ($_SESSION['user']['full_name'] ?? ''),
    'phone' => $_POST['phone'] ?? '',
    'email' => $_POST['email'] ?? ($_SESSION['user']['email'] ?? ''),
    'address' => $_POST['address'] ?? '',
    'province' => $_POST['province'] ?? 'Vĩnh Long',
    'ward' => $_POST['ward'] ?? '',
    'note' => $_POST['note'] ?? '',
];
require __DIR__ . '/includes/header.php';
?>
<main class="section">
  <div class="container">
    <h2 class="mb-4">Thanh toán</h2>
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="row g-4" id="checkout-form" data-cart-valid="<?= $cartError === '' && $couponError === '' ? '1' : '0' ?>" data-bank-configured="<?= $vietqrConfigured ? '1' : '0' ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="order_code" value="<?= e($orderCode) ?>">
      <div class="col-lg-7">
        <div class="filter-box">
          <h5>Thông tin giao hàng</h5>
          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label" for="checkout-name">Họ tên *</label>
              <input id="checkout-name" class="form-control" name="full_name" value="<?= e((string)$formValues['full_name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="checkout-phone">Số điện thoại *</label>
              <input id="checkout-phone" class="form-control" name="phone" value="<?= e((string)$formValues['phone']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="checkout-email">Email</label>
              <input id="checkout-email" class="form-control" type="email" name="email" value="<?= e((string)$formValues['email']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="checkout-province">Tỉnh/thành</label>
              <input id="checkout-province" class="form-control" name="province" value="<?= e((string)$formValues['province']) ?>">
            </div>
            <div class="col-12">
              <label class="form-label" for="checkout-address">Địa chỉ *</label>
              <input id="checkout-address" class="form-control" name="address" value="<?= e((string)$formValues['address']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="checkout-ward">Phường/xã</label>
              <input id="checkout-ward" class="form-control" name="ward" value="<?= e((string)$formValues['ward']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="checkout-payment">Phương thức thanh toán</label>
              <select class="form-select" name="payment" id="checkout-payment">
                <option value="COD" <?= $payment === 'COD' ? 'selected' : '' ?>>Thanh toán khi nhận hàng (COD)</option>
                <option value="bank" <?= $payment === 'bank' ? 'selected' : '' ?>>Chuyển khoản ngân hàng</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" for="checkout-note">Ghi chú</label>
              <textarea class="form-control" name="note" id="checkout-note" rows="3"><?= e((string)$formValues['note']) ?></textarea>
            </div>
          </div>
        </div>
        <div id="bank-payment-panel" class="vietqr-panel mt-4" hidden>
          <?php require __DIR__ . '/includes/vietqr-payment-box.php'; ?>
        </div>
      </div>
      <aside class="col-lg-5">
        <div class="filter-box checkout-summary">
          <h5>Đơn hàng</h5>
          <?php foreach ($cartItems as $item): $checkoutImage = product_image_url((int)$item['id']); $checkoutUnit = product_unit_label($item); ?>
            <div class="d-flex align-items-center justify-content-between my-2 gap-3">
              <div class="d-flex align-items-center gap-2">
                <?php if ($checkoutImage): ?>
                  <img class="checkout-product-image" src="<?= e($checkoutImage) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                <?php endif; ?>
                <span><?= e($item['name']) ?> × <?= (int)$item['quantity'] ?></span>
              </div>
              <strong><?= money($item['price']) ?><?= $checkoutUnit ? ' / ' . e($checkoutUnit) : '' ?> × <?= (int)$item['quantity'] ?> = <?= money($item['price'] * $item['quantity']) ?></strong>
            </div>
          <?php endforeach; ?>
          <hr>
          <div class="d-flex justify-content-between"><span>Tạm tính</span><strong><?= money($subtotal) ?></strong></div>
          <div class="d-flex justify-content-between mt-2">
            <span>Vận chuyển</span>
            <strong><?= $shippingDiscount > 0 ? '<del>' . money($shipping) . '</del> Miễn phí' : money($shipping) ?></strong>
          </div>
          <?php if ($shippingPromotion && $shippingDiscount > 0): ?>
            <div class="d-flex justify-content-between mt-2 text-success"><span>Voucher <?= e($shippingPromotion['name']) ?></span><strong>-<?= money($shippingDiscount) ?></strong></div>
          <?php endif; ?>
          <?php if ($discount > 0): ?>
            <div class="d-flex justify-content-between mt-2"><span>Voucher <?= e($coupon['code']) ?></span><strong>-<?= money($discount) ?></strong></div>
          <?php endif; ?>
          <div class="d-flex justify-content-between mt-3 fs-5">
            <strong>Tổng thanh toán</strong><strong class="text-danger"><?= money($total) ?></strong>
          </div>
          <?php if ($cartError !== '' || $couponError !== ''): ?>
            <button class="btn btn-green w-100 mt-3" type="submit" disabled>Đặt hàng</button>
            <a class="btn btn-outline-secondary w-100 mt-2" href="cart.php"><?= $couponError !== '' ? 'Kiểm tra voucher' : 'Kiểm tra giỏ hàng' ?></a>
          <?php else: ?>
            <button class="btn btn-green w-100 mt-3" type="submit" <?= $payment === 'bank' && !$vietqrConfigured ? 'disabled' : '' ?>>Đặt hàng</button>
          <?php endif; ?>
        </div>
      </aside>
    </form>
  </div>
</main>
<script>
document.getElementById('checkout-form')?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const form = event.currentTarget;
  const csrfResponse = await fetch('api/csrf.php', { headers: { Accept: 'application/json' } });
  const csrf = await csrfResponse.json();
  const payload = Object.fromEntries(new FormData(form).entries());
  payload.csrf = csrf.csrf_token || payload.csrf;
  const response = await fetch('api/checkout.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': payload.csrf },
    body: JSON.stringify(payload)
  });
  const data = await response.json();
  if (data.success) {
    window.location.href = 'order-success.php?code=' + encodeURIComponent(data.data.order_code);
  } else {
    alert(data.message || 'Không thể tạo đơn hàng.');
  }
});
(() => {
  const paymentSelect = document.getElementById('checkout-payment');
  const paymentPanel = document.getElementById('bank-payment-panel');
  const form = document.getElementById('checkout-form');
  const submitButton = form ? form.querySelector('button[type="submit"]') : null;
  const qrImage = paymentPanel ? paymentPanel.querySelector('[data-qr-src]') : null;
  const qrError = paymentPanel ? paymentPanel.querySelector('.vietqr-image-error') : null;
  if (!paymentSelect || !paymentPanel) return;

  const updatePaymentPanel = () => {
    const show = paymentSelect.value === 'bank';
    paymentPanel.hidden = !show;
    if (submitButton) {
      submitButton.disabled = form.dataset.cartValid !== '1'
        || (show && form.dataset.bankConfigured !== '1');
    }
    if (show && qrImage && qrImage.dataset.qrSrc) {
      qrImage.src = qrImage.dataset.qrSrc;
    } else if (!show && qrImage) {
      qrImage.removeAttribute('src');
    }
  };
  if (qrImage) {
    qrImage.addEventListener('error', () => {
      if (qrError) qrError.hidden = false;
    });
    qrImage.addEventListener('load', () => {
      if (qrError) qrError.hidden = true;
    });
  }
  paymentSelect.addEventListener('change', updatePaymentPanel);
  updatePaymentPanel();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
