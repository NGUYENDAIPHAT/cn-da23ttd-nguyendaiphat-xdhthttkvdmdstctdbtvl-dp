<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
api_require_method(['GET']);

if (!is_logged_in()) {
    api_json_response(['success' => false, 'message' => 'Vui lòng đăng nhập.'], 401);
}

$statement = db()->prepare(
    'SELECT order_code,status,payment_method,subtotal,shipping_fee,discount,total,created_at
     FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 100'
);
$statement->execute([logged_in_user_id()]);
$orders = array_map(static function (array $order): array {
    return [
        'order_code' => (string)$order['order_code'],
        'status' => (string)$order['status'],
        'payment_method' => (string)$order['payment_method'],
        'subtotal' => (float)$order['subtotal'],
        'shipping_fee' => (float)$order['shipping_fee'],
        'discount' => (float)$order['discount'],
        'total' => (float)$order['total'],
        'created_at' => (string)$order['created_at'],
    ];
}, $statement->fetchAll());

api_json_response([
    'success' => true,
    'data' => $orders,
    'meta' => ['total' => count($orders)],
]);
