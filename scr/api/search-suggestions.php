<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Phương thức yêu cầu không được hỗ trợ.'], $jsonFlags);
    exit;
}

$query = $_GET['q'] ?? '';
if (!is_string($query)) {
    http_response_code(400);
    echo json_encode(['error' => 'Từ khóa tìm kiếm không hợp lệ.'], $jsonFlags);
    exit;
}

$query = trim($query);
if ($query === '') {
    echo json_encode(['products' => []], $jsonFlags);
    exit;
}

if (mb_strlen($query, 'UTF-8') > 100) {
    http_response_code(400);
    echo json_encode(['error' => 'Từ khóa tìm kiếm quá dài.'], $jsonFlags);
    exit;
}

$escapedQuery = strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']);
$searchPattern = '%' . $escapedQuery . '%';
$prefixPattern = $escapedQuery . '%';

try {
    $statement = db()->prepare(
        "SELECT p.id,p.name,p.price,p.sale_price,p.stock,
                CASE
                  WHEN p.sale_price IS NOT NULL AND p.sale_price<p.price THEN p.sale_price
                  ELSE p.price
                END AS current_price
         FROM products p
         WHERE p.status='active' AND " . seller_public_product_condition('p') . "
           AND p.name LIKE ? ESCAPE '!'
         ORDER BY
           CASE WHEN p.name LIKE ? ESCAPE '!' THEN 0 ELSE 1 END,
           p.is_featured DESC,p.sold_count DESC,p.id DESC
         LIMIT 8"
    );
    $statement->execute([$searchPattern, $prefixPattern]);

    $products = [];
    foreach ($statement->fetchAll() as $product) {
        $products[] = [
            'id' => (int)$product['id'],
            'name' => (string)$product['name'],
            'price' => (float)$product['price'],
            'sale_price' => $product['sale_price'] !== null ? (float)$product['sale_price'] : null,
            'current_price' => (float)$product['current_price'],
            'stock' => (int)$product['stock'],
            'image_url' => product_image_url((int)$product['id']),
        ];
    }

    echo json_encode(['products' => $products], $jsonFlags);
} catch (PDOException $exception) {
    error_log('Product search suggestion query failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Không thể tải gợi ý tìm kiếm lúc này.'], $jsonFlags);
}
