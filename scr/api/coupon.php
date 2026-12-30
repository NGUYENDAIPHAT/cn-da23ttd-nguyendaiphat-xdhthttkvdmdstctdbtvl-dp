<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../includes/promotions.php';
api_require_method(['POST']);

$data = api_request_data();
if (!api_verify_csrf($data)) {
    api_json_response(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
}

$code = $data['code'] ?? '';
$subtotal = $data['subtotal'] ?? null;
if (!is_string($code) || !is_numeric($subtotal) || !is_finite((float)$subtotal)
    || (float)$subtotal < 0 || (float)$subtotal > 1000000000) {
    api_json_response([
        'success' => false,
        'message' => 'code phải là chuỗi và subtotal phải từ 0 đến 1.000.000.000.',
    ], 400);
}

$result = calculate_coupon_discount($code, (float)$subtotal);
if ($result['error'] !== '') {
    api_json_response([
        'success' => false,
        'message' => $result['error'],
        'discount' => (float)$result['discount'],
    ], 422);
}

$coupon = $result['coupon'];
api_json_response([
    'success' => true,
    'data' => [
        'code' => (string)$coupon['code'],
        'discount_type' => (string)$coupon['discount_type'],
        'discount_value' => (float)$coupon['discount_value'],
        'subtotal' => round((float)$subtotal),
        'discount' => (float)$result['discount'],
        'subtotal_after_discount' => max(0, round((float)$subtotal - (float)$result['discount'])),
    ],
]);
