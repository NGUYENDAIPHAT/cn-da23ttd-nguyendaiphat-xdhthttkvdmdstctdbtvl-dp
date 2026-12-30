<?php
declare(strict_types=1);

$path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
$slug = strtolower((string)basename(rtrim($path, '/')));
$pages = [
    'home' => 'index.php',
    'products' => 'products.php',
    'product' => 'product-detail.php',
    'product-detail' => 'product-detail.php',
    'cart' => 'cart.php',
    'checkout' => 'checkout.php',
    'login' => 'login.php',
    'register' => 'register.php',
    'forgot-password' => 'forgot-password.php',
    'reset-password' => 'reset-password.php',
    'account' => 'account.php',
    'wishlist' => 'wishlist.php',
    'news' => 'news.php',
    'news-detail' => 'news-detail.php',
    'contact' => 'contact.php',
    'track-order' => 'track-order.php',
    'order-detail' => 'order-detail.php',
    'order-success' => 'order-success.php',
    'invoice' => 'invoice.php',
];

if (!isset($pages[$slug])) {
    http_response_code(404);
    exit('Không tìm thấy trang.');
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Phương thức yêu cầu không được hỗ trợ.');
}

$query = $_GET ? '?' . http_build_query($_GET) : '';
header('Location: ../' . $pages[$slug] . $query, true, 302);
exit;
