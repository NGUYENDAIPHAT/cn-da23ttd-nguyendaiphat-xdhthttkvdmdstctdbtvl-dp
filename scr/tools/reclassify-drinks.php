<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pdo = db();
$drinkCategoryId = (int)$pdo->query(
    "SELECT id FROM categories WHERE slug='tra-va-do-uong' OR name='Trà và đồ uống' ORDER BY id LIMIT 1"
)->fetchColumn();
$sauceCategoryId = (int)$pdo->query(
    "SELECT id FROM categories WHERE slug='nuoc-cham-va-gia-v' OR name='Nước chấm và gia vị' ORDER BY id LIMIT 1"
)->fetchColumn();

if ($drinkCategoryId < 1 || $sauceCategoryId < 1) {
    throw new RuntimeException('Không tìm thấy danh mục Trà và đồ uống hoặc Nước chấm và gia vị');
}

$products = $pdo->prepare(
    'SELECT p.id,p.name,p.category_id,
            COALESCE(p.short_description,\'\') AS short_description,
            COALESCE(p.description,\'\') AS description,
            COALESCE(pd.ingredients,\'\') AS ingredients,
            COALESCE(pd.usage_guide,\'\') AS usage_guide
     FROM products p
     LEFT JOIN product_details pd ON pd.product_id=p.id
     WHERE p.category_id=?'
);
$products->execute([$drinkCategoryId]);

$keywords = [
    'nước mắm',
    'nước tương',
    'mắm nêm',
    'mắm cá',
    'tương hột',
    'tương xay',
    'tương ớt',
    'tương đậu',
    'sốt lẩu',
    'gia vị',
];

$pdo->beginTransaction();
try {
    $update = $pdo->prepare('UPDATE products SET category_id=? WHERE id=?');
    $moved = [];

    foreach ($products->fetchAll() as $product) {
        $text = mb_strtolower(
            implode(' ', [
                (string)$product['name'],
                (string)$product['short_description'],
                (string)$product['description'],
                (string)$product['ingredients'],
                (string)$product['usage_guide'],
            ]),
            'UTF-8'
        );

        $isSauce = false;
        foreach ($keywords as $keyword) {
            if (mb_stripos($text, $keyword, 0, 'UTF-8') !== false) {
                $isSauce = true;
                break;
            }
        }

        if ($isSauce) {
            $update->execute([$sauceCategoryId, (int)$product['id']]);
            $moved[] = [(int)$product['id'], (string)$product['name']];
        }
    }

    $pdo->commit();
    echo 'Da chuyen ' . count($moved) . " san pham sang Nước chấm và gia vị\n";
    foreach ($moved as $item) {
        echo $item[0] . ' | ' . $item[1] . "\n";
    }
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $error;
}
