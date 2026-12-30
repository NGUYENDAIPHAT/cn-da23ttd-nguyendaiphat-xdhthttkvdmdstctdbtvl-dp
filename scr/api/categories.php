<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
api_require_method(['GET']);

$statement = db()->query(
    'SELECT c.id,c.parent_id,c.name,c.slug,c.image,c.sort_order,
            COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id=c.id AND p.status=\'active\'
         AND ' . seller_public_product_condition('p') . '
     WHERE c.is_active=1
     GROUP BY c.id,c.parent_id,c.name,c.slug,c.image,c.sort_order
     ORDER BY c.sort_order,c.name'
);

$categories = array_map(static function (array $category): array {
    return [
        'id' => (int)$category['id'],
        'parent_id' => $category['parent_id'] !== null ? (int)$category['parent_id'] : null,
        'name' => (string)$category['name'],
        'slug' => (string)$category['slug'],
        'image' => $category['image'],
        'product_count' => (int)$category['product_count'],
    ];
}, $statement->fetchAll());

api_json_response([
    'success' => true,
    'data' => $categories,
    'meta' => ['total' => count($categories)],
]);
