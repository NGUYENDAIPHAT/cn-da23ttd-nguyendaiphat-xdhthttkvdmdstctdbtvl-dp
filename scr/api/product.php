<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
api_require_method(['GET']);

$id = $_GET['id'] ?? null;
$slug = $_GET['slug'] ?? null;
if (($id === null || $id === '') && ($slug === null || $slug === '')) {
    api_json_response(['success' => false, 'message' => 'Cần truyền id hoặc slug sản phẩm.'], 400);
}

if ($id !== null && $id !== '') {
    if (!is_string($id)) {
        api_json_response(['success' => false, 'message' => 'id sản phẩm không hợp lệ.'], 400);
    }
    $productId = filter_var($id, FILTER_VALIDATE_INT);
    if ($productId === false || $productId < 1) {
        api_json_response(['success' => false, 'message' => 'id sản phẩm không hợp lệ.'], 400);
    }
    $statement = db()->prepare(
        'SELECT p.id,p.category_id,p.name,p.slug,p.sku,p.origin,p.price,p.sale_price,p.stock,
                p.short_description,p.description,p.rating,p.sold_count,c.name AS category_name
         FROM products p JOIN categories c ON c.id=p.category_id
         WHERE p.id=? AND p.status=\'active\' AND c.is_active=1
           AND ' . seller_public_product_condition('p') . ' LIMIT 1'
    );
    $statement->execute([$productId]);
} else {
    if (!is_string($slug) || strlen($slug) > 200) {
        api_json_response(['success' => false, 'message' => 'slug sản phẩm không hợp lệ.'], 400);
    }
    $statement = db()->prepare(
        'SELECT p.id,p.category_id,p.name,p.slug,p.sku,p.origin,p.price,p.sale_price,p.stock,
                p.short_description,p.description,p.rating,p.sold_count,c.name AS category_name
         FROM products p JOIN categories c ON c.id=p.category_id
         WHERE p.slug=? AND p.status=\'active\' AND c.is_active=1
           AND ' . seller_public_product_condition('p') . ' LIMIT 1'
    );
    $statement->execute([$slug]);
}

$product = $statement->fetch();
if (!$product) {
    api_json_response(['success' => false, 'message' => 'Không tìm thấy sản phẩm.'], 404);
}

$productId = (int)$product['id'];
$imageStatement = db()->prepare(
    'SELECT image_url,is_primary,sort_order FROM product_images
     WHERE product_id=? ORDER BY is_primary DESC,sort_order,id'
);
$imageStatement->execute([$productId]);
$images = array_map(static function (array $image): array {
    return [
        'url' => (string)$image['image_url'],
        'is_primary' => (bool)$image['is_primary'],
        'sort_order' => (int)$image['sort_order'],
    ];
}, $imageStatement->fetchAll());

$relatedStatement = db()->prepare(
    'SELECT p.id,p.category_id,p.name,p.slug,p.price,p.sale_price,p.stock,p.rating,p.sold_count,
            (SELECT pi.image_url FROM product_images pi
             WHERE pi.product_id=p.id AND pi.is_primary=1 ORDER BY pi.sort_order LIMIT 1) AS image_url
     FROM products p
     JOIN categories c ON c.id=p.category_id
     WHERE p.category_id=? AND p.id<>? AND p.status=\'active\' AND c.is_active=1
       AND ' . seller_public_product_condition('p') . '
     ORDER BY p.sold_count DESC,p.is_featured DESC,p.id DESC LIMIT 8'
);
$relatedStatement->execute([(int)$product['category_id'], $productId]);
$related = array_map(static function (array $item): array {
    $price = (float)$item['price'];
    $salePrice = $item['sale_price'] !== null ? (float)$item['sale_price'] : null;
    return [
        'id' => (int)$item['id'],
        'category_id' => (int)$item['category_id'],
        'name' => (string)$item['name'],
        'slug' => (string)$item['slug'],
        'price' => $price,
        'sale_price' => $salePrice,
        'current_price' => $salePrice !== null && $salePrice < $price ? $salePrice : $price,
        'stock' => (int)$item['stock'],
        'rating' => (float)$item['rating'],
        'sold_count' => (int)$item['sold_count'],
        'image_url' => product_image_url((int)$item['id']),
    ];
}, $relatedStatement->fetchAll());

api_json_response([
    'success' => true,
    'data' => [
        'id' => $productId,
        'category_id' => (int)$product['category_id'],
        'category_name' => (string)$product['category_name'],
        'name' => (string)$product['name'],
        'slug' => (string)$product['slug'],
        'sku' => (string)$product['sku'],
        'origin' => $product['origin'],
        'price' => (float)$product['price'],
        'sale_price' => $product['sale_price'] !== null ? (float)$product['sale_price'] : null,
        'current_price' => $product['sale_price'] !== null
            && (float)$product['sale_price'] < (float)$product['price']
                ? (float)$product['sale_price']
                : (float)$product['price'],
        'stock' => (int)$product['stock'],
        'short_description' => $product['short_description'],
        'description' => $product['description'],
        'rating' => (float)$product['rating'],
        'sold_count' => (int)$product['sold_count'],
        'image_url' => product_image_url($productId),
        'images' => $images,
        'related' => $related,
    ],
]);
