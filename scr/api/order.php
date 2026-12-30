<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
api_require_method(['GET']);

if (!is_logged_in()) {
    api_json_response(['success' => false, 'message' => 'Vui lòng đăng nhập.'], 401);
}

$orderCode = $_GET['code'] ?? '';
if (!is_string($orderCode)) {
    api_json_response(['success' => false, 'message' => 'Mã đơn hàng không hợp lệ.'], 400);
}
$orderCode = trim($orderCode);
if ($orderCode === '' || strlen($orderCode) > 30) {
    api_json_response(['success' => false, 'message' => 'Vui lòng truyền mã đơn hàng hợp lệ trong tham số code.'], 400);
}

$statement = db()->prepare(
    'SELECT id,order_code,status,payment_method,customer_name,phone,email,address,province,ward,
            subtotal,shipping_fee,shipping_discount,discount,coupon_code,total,created_at
     FROM orders WHERE order_code=? AND user_id=? LIMIT 1'
);
$statement->execute([$orderCode, logged_in_user_id()]);
$order = $statement->fetch();
if (!$order) {
    api_json_response(['success' => false, 'message' => 'Không tìm thấy đơn hàng.'], 404);
}

$itemsStatement = db()->prepare(
    'SELECT od.product_id,od.product_name,od.price,od.quantity
     FROM order_details od WHERE od.order_id=? ORDER BY od.id'
);
$itemsStatement->execute([(int)$order['id']]);
$items = array_map(static function (array $item): array {
    return [
        'product_id' => (int)$item['product_id'],
        'product_name' => (string)$item['product_name'],
        'price' => (float)$item['price'],
        'quantity' => (int)$item['quantity'],
        'line_total' => (float)$item['price'] * (int)$item['quantity'],
    ];
}, $itemsStatement->fetchAll());
unset($order['id']);

api_json_response([
    'success' => true,
    'data' => $order + ['items' => $items],
]);
