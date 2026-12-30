<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../includes/promotions.php';

$method = api_require_method(['POST']);
if (!is_logged_in()) {
    api_json_response(['success' => false, 'message' => 'Vui lòng đăng nhập để đặt hàng.'], 401);
}

$data = api_request_data();
if (!api_verify_csrf($data)) {
    api_json_response(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
}

$name = trim((string)($data['full_name'] ?? ''));
$phone = trim((string)($data['phone'] ?? ''));
$email = trim((string)($data['email'] ?? $_SESSION['user']['email'] ?? ''));
$address = trim((string)($data['address'] ?? ''));
$province = trim((string)($data['province'] ?? ''));
$ward = trim((string)($data['ward'] ?? ''));
$note = trim((string)($data['note'] ?? ''));
$payment = (string)($data['payment'] ?? 'COD');

if (mb_strlen($name) < 2 || mb_strlen($phone) < 8 || mb_strlen($address) < 5) {
    api_json_response(['success' => false, 'message' => 'Vui lòng nhập họ tên, số điện thoại và địa chỉ hợp lệ.'], 422);
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    api_json_response(['success' => false, 'message' => 'Email không hợp lệ.'], 422);
}
if (!in_array($payment, ['COD', 'bank'], true)) {
    api_json_response(['success' => false, 'message' => 'Phương thức thanh toán không hợp lệ.'], 400);
}

sync_cart_from_database();
$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart) || !$cart) {
    api_json_response(['success' => false, 'message' => 'Giỏ hàng đang trống.'], 422);
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $locked = [];
    $subtotal = 0.0;
    $lock = $pdo->prepare(
        'SELECT p.id,p.name,COALESCE(p.sale_price,p.price) AS price,p.stock
         FROM products p
         WHERE p.id=? AND p.status=\'active\' AND ' . seller_public_product_condition('p') . '
         FOR UPDATE'
    );
    foreach ($cart as $key => $item) {
        $productId = (int)($item['id'] ?? $key);
        $quantity = (int)($item['quantity'] ?? 0);
        if ($productId < 1 || $quantity < 1) {
            throw new InvalidArgumentException('Dữ liệu giỏ hàng không hợp lệ.');
        }
        $lock->execute([$productId]);
        $product = $lock->fetch();
        if (!$product) {
            throw new RuntimeException('Một sản phẩm không còn khả dụng.');
        }
        if ((int)$product['stock'] < $quantity) {
            throw new RuntimeException('Sản phẩm ' . $product['name'] . ' không đủ tồn kho.');
        }
        $locked[$productId] = $product;
        $subtotal += (float)$product['price'] * $quantity;
    }

    $subtotal = round($subtotal);
    $shipping = configured_shipping_fee();
    $shippingPromotion = active_free_shipping_promotion(logged_in_user_id());
    $shippingDiscount = $shippingPromotion ? $shipping : 0.0;
    $couponCode = is_string($_SESSION['cart_coupon_code'] ?? null) ? trim((string)$_SESSION['cart_coupon_code']) : '';
    $couponDiscount = 0.0;
    $coupon = null;
    if ($couponCode !== '') {
        $couponResult = calculate_coupon_discount($couponCode, $subtotal, true);
        if ($couponResult['error'] !== '') {
            throw new InvalidArgumentException($couponResult['error']);
        }
        $coupon = $couponResult['coupon'];
        $couponDiscount = (float)$couponResult['discount'];
    }
    $total = max(0, round($subtotal + $shipping - $shippingDiscount - $couponDiscount));
    $orderCode = 'VL' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $insert = $pdo->prepare(
        'INSERT INTO orders
         (user_id,order_code,customer_name,phone,email,address,province,ward,note,payment_method,
          subtotal,shipping_fee,shipping_discount,discount,coupon_code,total,status,delivery_status,delivery_updated_at)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'new\',\'packing\',CURRENT_TIMESTAMP)'
    );
    $insert->execute([
        logged_in_user_id(), $orderCode, $name, $phone, $email, $address, $province, $ward, $note, $payment,
        $subtotal, $shipping, $shippingDiscount, $couponDiscount, $coupon['code'] ?? null, $total,
    ]);
    $orderId = (int)$pdo->lastInsertId();

    $detail = $pdo->prepare('INSERT INTO order_details(order_id,product_id,product_name,price,quantity) VALUES(?,?,?,?,?)');
    $stock = $pdo->prepare(
        'UPDATE products SET stock=stock-?,sold_count=sold_count+?,
         status=CASE WHEN stock-?<=0 THEN \'inactive\' ELSE status END
         WHERE id=? AND stock>=?'
    );
    $stockLog = $pdo->prepare(
        'INSERT INTO stock_logs(product_id,old_quantity,new_quantity,changed_by,reason) VALUES(?,?,?,?,?)'
    );
    foreach ($cart as $key => $item) {
        $productId = (int)($item['id'] ?? $key);
        $quantity = (int)$item['quantity'];
        $product = $locked[$productId];
        $oldStock = (int)$product['stock'];
        $detail->execute([$orderId, $productId, $product['name'], (float)$product['price'], $quantity]);
        $stock->execute([$quantity, $quantity, $quantity, $productId, $quantity]);
        if ($stock->rowCount() !== 1) {
            throw new RuntimeException('Không thể trừ tồn kho sản phẩm.');
        }
        $stockLog->execute([$productId, $oldStock, $oldStock - $quantity, logged_in_user_id(), 'Đơn hàng ' . $orderCode]);
    }

    $pdo->prepare('INSERT INTO payments(order_id,method,amount,status) VALUES(?,?,?,?)')
        ->execute([$orderId, $payment, $total, 'pending']);
    $pdo->prepare(
        'INSERT INTO order_status_history(order_id,delivery_status,note,location,changed_by) VALUES(?,?,?,?,?)'
    )->execute([$orderId, 'created', 'Đơn hàng đã được tạo', 'Vĩnh Long', logged_in_user_id()]);

    $pdo->commit();
    $_SESSION['cart'] = [];
    unset($_SESSION['cart_coupon_code'], $_SESSION['checkout_order_code']);
    persist_cart_to_database();

    api_json_response([
        'success' => true,
        'message' => 'Tạo đơn hàng thành công.',
        'data' => ['order_id' => $orderId, 'order_code' => $orderCode, 'total' => $total],
    ], 201);
} catch (InvalidArgumentException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    api_json_response(['success' => false, 'message' => $exception->getMessage()], 422);
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    api_json_response(['success' => false, 'message' => $exception->getMessage()], 409);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Checkout API failed: ' . $exception->getMessage());
    api_json_response(['success' => false, 'message' => 'Không thể tạo đơn hàng do lỗi dữ liệu.'], 500);
}
