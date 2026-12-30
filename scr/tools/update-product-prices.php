<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$sourceFile = __DIR__ . '/../product_source_data.json';
$source = json_decode((string)file_get_contents($sourceFile), true);
if (!is_array($source)) {
    throw new RuntimeException('Không thể đọc product_source_data.json');
}

$pdo = db();
$pdo->beginTransaction();
try {
    $update = $pdo->prepare(
        'UPDATE products SET price=?, sale_price=? WHERE id=?'
    );
    $sourceUpdated = 0;
    foreach (array_values($source) as $index => $product) {
        $id = 61 + $index;
        $price = (float)($product['regularPrice'] ?? 0);
        $sale = $product['salePrice'] ?? null;
        $salePrice = $sale === null ? null : (float)$sale;
        if ($price <= 0) {
            continue;
        }
        $update->execute([$price, $salePrice, $id]);
        $sourceUpdated += $update->rowCount();
    }

    $fallbacks = [
        95 => 45000,
        116 => 350000,
        117 => 280000,
        118 => 320000,
        119 => 250000,
        120 => 300000,
        121 => 290000,
    ];
    $updateFallback = $pdo->prepare(
        'UPDATE products SET price=?, sale_price=NULL WHERE id=? AND (price IS NULL OR price<=0)'
    );
    $fallbackUpdated = 0;
    foreach ($fallbacks as $id => $price) {
        $updateFallback->execute([$price, $id]);
        $fallbackUpdated += $updateFallback->rowCount();
    }

    $pdo->exec("UPDATE products SET sale_price=NULL WHERE sale_price<=0");
    $pdo->commit();

    echo "Source records processed: " . count($source) . PHP_EOL;
    echo "Source product IDs updated: " . $sourceUpdated . PHP_EOL;
    echo "Fallback prices updated: " . $fallbackUpdated . PHP_EOL;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $error;
}
