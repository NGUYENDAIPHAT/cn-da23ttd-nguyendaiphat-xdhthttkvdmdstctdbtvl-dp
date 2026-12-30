<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/order_tracking.php';
$mapConfig = require __DIR__ . '/../config/maps.php';

function tracking_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_logged_in()) {
    tracking_json_response(['success'=>false,'message'=>'Vui lòng đăng nhập.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        tracking_json_response(['success'=>false,'message'=>'Phiên làm việc không hợp lệ.'], 403);
    }
    $code = trim((string)($_POST['code'] ?? ''));
    $routeJson = (string)($_POST['route'] ?? '');
    if ($code === '' || strlen($routeJson) > 1000000) {
        tracking_json_response(['success'=>false,'message'=>'Dữ liệu tuyến đường không hợp lệ.'], 400);
    }
    $orderQuery = db()->prepare(
        'SELECT id,destination_lat,destination_lng,delivery_route_json
         FROM orders WHERE order_code=? AND user_id=? LIMIT 1'
    );
    $orderQuery->execute([$code, logged_in_user_id()]);
    $order = $orderQuery->fetch();
    if (!$order) {
        tracking_json_response(['success'=>false,'message'=>'Không tìm thấy đơn hàng.'], 404);
    }
    if ($order['delivery_route_json']) {
        tracking_json_response(['success'=>true,'route'=>json_decode((string)$order['delivery_route_json'], true)]);
    }
    if ($order['destination_lat'] === null || $order['destination_lng'] === null) {
        tracking_json_response(['success'=>false,'message'=>'Đơn hàng chưa có tọa độ nhận hàng.'], 422);
    }
    $route = json_decode($routeJson, true);
    if (!is_array($route) || !in_array($route['type'] ?? '', ['road','simulated'], true)
        || !isset($route['points']) || !is_array($route['points'])
        || count($route['points']) < 2 || count($route['points']) > 2000) {
        tracking_json_response(['success'=>false,'message'=>'Tuyến đường không đúng định dạng.'], 422);
    }
    foreach ($route['points'] as $point) {
        if (!is_array($point) || count($point) !== 2
            || !is_numeric($point[0]) || !is_numeric($point[1])
            || (float)$point[0] < -90 || (float)$point[0] > 90
            || (float)$point[1] < -180 || (float)$point[1] > 180) {
            tracking_json_response(['success'=>false,'message'=>'Tọa độ tuyến đường không hợp lệ.'], 422);
        }
    }
    $endpointDistance = static function (array $point, float $lat, float $lng): float {
        $latDifference = deg2rad((float)$point[0] - $lat);
        $lngDifference = deg2rad((float)$point[1] - $lng);
        $a = sin($latDifference / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad((float)$point[0])) * sin($lngDifference / 2) ** 2;
        return 6371000 * 2 * asin(min(1, sqrt($a)));
    };
    $first = $route['points'][0];
    $last = $route['points'][count($route['points']) - 1];
    if ($endpointDistance($first, (float)$mapConfig['shop_lat'], (float)$mapConfig['shop_lng']) > 2500
        || $endpointDistance($last, (float)$order['destination_lat'], (float)$order['destination_lng']) > 2500) {
        tracking_json_response(['success'=>false,'message'=>'Tuyến đường không khớp với điểm đi và điểm nhận của đơn hàng.'], 422);
    }
    $encodedRoute = json_encode($route, JSON_UNESCAPED_UNICODE);
    $saveRoute = db()->prepare(
        'UPDATE orders SET delivery_route_json=COALESCE(delivery_route_json,?)
         WHERE id=? AND user_id=?'
    );
    $saveRoute->execute([$encodedRoute, (int)$order['id'], logged_in_user_id()]);
    $savedRoute = db()->prepare('SELECT delivery_route_json FROM orders WHERE id=? AND user_id=?');
    $savedRoute->execute([(int)$order['id'], logged_in_user_id()]);
    tracking_json_response([
        'success'=>true,
        'route'=>json_decode((string)$savedRoute->fetchColumn(), true),
    ]);
}

$code = trim((string)($_GET['code'] ?? ''));
$stmt = db()->prepare(
    'SELECT id,order_code,status,delivery_status,delivery_updated_at,created_at,delivered_at,courier_name,tracking_code,
            destination_lat,destination_lng,delivery_estimated_at,delivery_shipping_started_at,
            delivery_progress,delivery_route_json
     FROM orders WHERE order_code=? AND user_id=? LIMIT 1'
);
$stmt->execute([$code, logged_in_user_id()]);
$order = $stmt->fetch();
if (!$order) {
    tracking_json_response(['success'=>false,'message'=>'Không tìm thấy đơn hàng.'], 404);
}

$historyStmt = db()->prepare(
    'SELECT delivery_status,note,location,created_at
     FROM order_status_history WHERE order_id=? ORDER BY created_at DESC,id DESC'
);
$historyStmt->execute([(int)$order['id']]);
$history = $historyStmt->fetchAll();
$invoiceStmt = db()->prepare('SELECT invoice_code FROM invoices WHERE order_id=? LIMIT 1');
$invoiceStmt->execute([(int)$order['id']]);
$invoiceCode = $invoiceStmt->fetchColumn();
$status = (string)$order['status'];
$statusLabels = [
    'created'=>'Đơn hàng đã được tạo',
    'confirmed'=>'Đơn hàng đã được xác nhận',
    'packing'=>'Đơn hàng đang được đóng gói',
    'shipping'=>'Đơn hàng đang được vận chuyển',
    'delivering'=>'Đơn hàng đang giao đến người nhận',
    'delivered'=>'Đơn hàng đã được giao thành công',
    'cancelled'=>'Đơn hàng đã bị hủy',
];
$etaTimestamp = $order['delivery_estimated_at']
    ? strtotime((string)$order['delivery_estimated_at'])
    : null;
$shippingStarted = $order['delivery_shipping_started_at']
    ? strtotime((string)$order['delivery_shipping_started_at'])
    : null;
$route = $order['delivery_route_json']
    ? json_decode((string)$order['delivery_route_json'], true)
    : null;
$latestHistory = $history[0] ?? null;
$location = $latestHistory['location'] ?? null;
if (!$location) {
    $location = match ($status) {
        'new', 'confirmed', 'processing' => $mapConfig['shop_name'],
        'completed' => 'Địa chỉ nhận hàng',
        'cancelled' => 'Hành trình đã dừng',
        default => 'Trên tuyến giao hàng dự kiến',
    };
}

tracking_json_response([
    'success'=>true,
    'order_status'=>$status,
    'status'=>$status,
    'label'=>order_tracking_status_label($status),
    'message'=>match ($status) {
        'new'=>'Đơn hàng đã được tạo và đang chờ cửa hàng xác nhận.',
        'confirmed'=>'Đơn hàng đã được xác nhận và đang chờ đóng gói.',
        'processing'=>'Đơn hàng đang được chuẩn bị và đóng gói.',
        'shipping'=>'Đơn hàng đang trên đường vận chuyển đến địa chỉ nhận hàng.',
        'delivering'=>'Đơn hàng đang được giao đến địa chỉ nhận hàng.',
        'completed'=>'Đơn hàng đã được giao thành công. Cảm ơn bạn đã mua hàng!',
        'cancelled'=>'Đơn hàng đã bị hủy. Hành trình mô phỏng đã dừng.',
        default=>'Trạng thái đơn hàng chưa xác định.',
    },
    'updated_at'=>$order['delivery_updated_at']
        ? date('d/m/Y H:i', strtotime((string)$order['delivery_updated_at']))
        : null,
    'courier_name'=>$order['courier_name'],
    'tracking_code'=>$order['tracking_code'],
    'destination'=>[
        'lat'=>$order['destination_lat'] !== null ? (float)$order['destination_lat'] : null,
        'lng'=>$order['destination_lng'] !== null ? (float)$order['destination_lng'] : null,
    ],
    'estimated_delivery_at'=>$etaTimestamp ? date('c', $etaTimestamp) : null,
    'shipping_started_at'=>$shippingStarted ? date('c', $shippingStarted) : null,
    'milestones'=>[
        'ordered_at'=>date('c', strtotime((string)$order['created_at'])),
        'confirmed_at'=>($confirmedAt = order_tracking_event_time($history, 'confirmed'))
            ? date('c', strtotime($confirmedAt))
            : null,
        'packing_at'=>($packingAt = order_tracking_event_time($history, 'packing'))
            ? date('c', strtotime($packingAt))
            : null,
        'shipping_at'=>($shippingAt = order_tracking_event_time($history, 'shipping'))
            ? date('c', strtotime($shippingAt))
            : null,
        'delivering_at'=>($deliveringAt = order_tracking_event_time($history, 'delivering'))
            ? date('c', strtotime($deliveringAt))
            : null,
        'delivered_at'=>!empty($order['delivered_at'])
            ? date('c', strtotime((string)$order['delivered_at']))
            : (($deliveredAt = order_tracking_event_time($history, 'delivered'))
                ? date('c', strtotime($deliveredAt))
                : null),
    ],
    'invoice_url'=>is_string($invoiceCode)
        ? 'invoice.php?invoice=' . rawurlencode($invoiceCode)
        : null,
    'progress'=>round(order_tracking_progress($order), 1),
    'latest_location'=>$location,
    'route'=>$route,
    'history'=>array_map(static function (array $item) use ($statusLabels): array {
        $eventStatus = (string)$item['delivery_status'];
        return [
            'status'=>$eventStatus,
            'text'=>trim((string)$item['note']) !== ''
                ? (string)$item['note']
                : ($statusLabels[$eventStatus] ?? $eventStatus),
            'location'=>$item['location'],
            'created_at'=>date('d-m-Y H:i', strtotime((string)$item['created_at'])),
        ];
    }, $history),
    'progress_steps'=>order_tracking_progress_steps($status),
    'timeline'=>order_tracking_timeline($order, $history),
]);
