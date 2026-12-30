<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function seller_public_product_condition(string $alias = 'p'): string
{
    if (preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $alias) !== 1) {
        throw new InvalidArgumentException('Tên bí danh truy vấn không hợp lệ.');
    }

    return $alias . '.deleted_at IS NULL'
        . ' AND ' . $alias . '.seller_visibility = \'visible\''
        . ' AND (' . $alias . '.seller_id IS NULL OR ' . $alias . '.review_status = \'approved\')'
        . ' AND (' . $alias . '.seller_id IS NULL OR EXISTS ('
        . 'SELECT 1 FROM sellers public_seller '
        . 'INNER JOIN users public_seller_user ON public_seller_user.id = public_seller.user_id '
        . 'INNER JOIN roles public_seller_role ON public_seller_role.id = public_seller_user.role_id '
        . 'WHERE public_seller.id = ' . $alias . '.seller_id '
        . 'AND public_seller.status = \'approved\' '
        . 'AND public_seller_user.is_active = 1 '
        . 'AND public_seller_role.name = \'seller\'))';
}

function money(float|int $value): string
{
    return number_format((float)$value, 0, ',', '.') . ' ₫';
}

function product_unit_label(array $product): ?string
{
    $text = mb_strtolower(($product['name'] ?? '') . ' ' . ($product['weight'] ?? ''), 'UTF-8');

    foreach (['kg'=>'kg', 'thùng'=>'thùng', 'lốc'=>'lốc', 'chai'=>'chai', 'hộp'=>'hộp', 'gói'=>'gói', 'lon'=>'lon', 'túi'=>'túi', 'hũ'=>'hũ', 'lọ'=>'lọ'] as $needle=>$unit) {
        if (mb_stripos($text, $needle, 0, 'UTF-8') !== false) {
            return $unit;
        }
    }
    if (preg_match('/\d+\s*(ml|l)\b/u', $text) === 1) {
        return 'chai';
    }
    if (preg_match('/\d+\s*(g|gr)\b/u', $text) === 1) {
        return 'gói';
    }

    if (preg_replace('/\s+/', ' ', $text) !== null) {
        foreach (['bưởi','cam','sầu riêng','xoài','chôm chôm','vú sữa','quýt','chuối','mít','mãng cầu','khổ qua','dừa sáp','dừa xiêm','khoai lang'] as $fruit) {
            if (mb_stripos($text, $fruit, 0, 'UTF-8') !== false) {
                return 'kg';
            }
        }
    }

    return null;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals((string)$_SESSION['csrf'], (string)$_POST['csrf']);
}

function is_admin(): bool
{
    $userId = (int)($_SESSION['user']['id'] ?? 0);
    if ($userId < 1) {
        return false;
    }

    $stmt = db()->prepare(
        'SELECT 1
         FROM users u
         JOIN roles r ON r.id=u.role_id
         WHERE u.id=? AND u.is_active=1 AND r.name=\'admin\'
         LIMIT 1'
    );
    $stmt->execute([$userId]);
    return (bool)$stmt->fetchColumn();
}

function cart_count(): int
{
    return array_sum(array_column($_SESSION['cart'] ?? [], 'quantity'));
}

function cart_total(): float
{
    $total = 0.0;
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $total += (float)$item['price'] * (int)$item['quantity'];
    }
    return $total;
}

function logged_in_user_id(): int
{
    return (int)($_SESSION['user']['id'] ?? 0);
}

function is_logged_in(): bool
{
    return logged_in_user_id() > 0;
}

function get_or_create_user_cart_id(int $userId): int
{
    $stmt = db()->prepare('SELECT id FROM carts WHERE user_id=? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId]);
    $cartId = (int)$stmt->fetchColumn();
    if ($cartId > 0) {
        return $cartId;
    }

    $stmt = db()->prepare('INSERT INTO carts(user_id, session_id) VALUES (?, NULL)');
    $stmt->execute([$userId]);
    return (int)db()->lastInsertId();
}

function sync_cart_from_database(): void
{
    $userId = logged_in_user_id();
    if ($userId < 1) {
        $_SESSION['cart'] = [];
        unset($_SESSION['cart_user_id']);
        return;
    }

    $cartId = get_or_create_user_cart_id($userId);
    $stmt = db()->prepare(
        'SELECT ci.product_id, ci.quantity, p.name, p.slug, p.sku,
                COALESCE(p.sale_price,p.price) AS price,
                (SELECT pi.image_url FROM product_images pi
                 WHERE pi.product_id=p.id AND pi.is_primary=1 LIMIT 1) AS image_url
         FROM cart_items ci
         JOIN products p ON p.id=ci.product_id
         JOIN carts c ON c.id=ci.cart_id
         WHERE ci.cart_id=? AND c.user_id=? AND p.status=\'active\'
           AND ' . seller_public_product_condition('p') . '
         ORDER BY ci.id'
    );
    $stmt->execute([$cartId, $userId]);
    $cart = [];
    foreach ($stmt->fetchAll() as $item) {
        $productId = (int)$item['product_id'];
        $cart[$productId] = [
            'id' => $productId,
            'name' => $item['name'],
            'slug' => $item['slug'],
            'sku' => $item['sku'],
            'price' => (float)$item['price'],
            'image_url' => $item['image_url'],
            'quantity' => max(1, (int)$item['quantity']),
        ];
    }
    $_SESSION['cart'] = $cart;
    $_SESSION['cart_user_id'] = $userId;
}

function persist_cart_to_database(): void
{
    $userId = logged_in_user_id();
    if ($userId < 1) {
        $_SESSION['cart'] = [];
        return;
    }

    $pdo = db();
    $cartId = get_or_create_user_cart_id($userId);
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM cart_items WHERE cart_id=?')->execute([$cartId]);
        $insert = $pdo->prepare(
            'INSERT INTO cart_items(cart_id, product_id, quantity) VALUES (?, ?, ?)'
        );
        foreach ($_SESSION['cart'] ?? [] as $item) {
            $productId = (int)($item['id'] ?? 0);
            $quantity = (int)($item['quantity'] ?? 0);
            if ($productId > 0 && $quantity > 0) {
                $insert->execute([$cartId, $productId, $quantity]);
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
    $_SESSION['cart_user_id'] = $userId;
}

function clear_database_cart(int $userId): void
{
    $stmt = db()->prepare('SELECT id FROM carts WHERE user_id=?');
    $stmt->execute([$userId]);
    $cartId = (int)$stmt->fetchColumn();
    if ($cartId > 0) {
        db()->prepare('DELETE FROM cart_items WHERE cart_id=?')->execute([$cartId]);
    }
    $_SESSION['cart'] = [];
    $_SESSION['cart_user_id'] = $userId;
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $map = ['đ'=>'d','Đ'=>'d','á'=>'a','à'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a','ă'=>'a','ắ'=>'a','ằ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a','â'=>'a','ấ'=>'a','ầ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a','é'=>'e','è'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e','ê'=>'e','ế'=>'e','ề'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e','í'=>'i','ì'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i','ó'=>'o','ò'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o','ô'=>'o','ố'=>'o','ồ'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o','ơ'=>'o','ớ'=>'o','ờ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o','ú'=>'u','ù'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u','ư'=>'u','ứ'=>'u','ừ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u','ý'=>'y','ỳ'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y'];
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}

function product_image_url(int $productId): ?string
{
    static $cache = [];
    if (array_key_exists($productId, $cache)) {
        return $cache[$productId];
    }

    $stmt = db()->prepare(
        'SELECT image_url FROM product_images
         WHERE product_id=? AND is_primary=1 AND image_url IS NOT NULL AND image_url<>\'\'
         ORDER BY sort_order LIMIT 1'
    );
    $stmt->execute([$productId]);
    $imageUrl = $stmt->fetchColumn();
    if (!is_string($imageUrl) || trim($imageUrl) === '') {
        $cache[$productId] = null;
        return null;
    }

    $relativePath = ltrim(str_replace(['\\', '/'], '/', $imageUrl), '/');
    $projectRoot = dirname(__DIR__);
    $relativeFilePath = str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (str_starts_with($relativePath, 'img/')) {
        foreach ([$projectRoot, dirname($projectRoot)] as $imageRoot) {
            if (is_file($imageRoot . DIRECTORY_SEPARATOR . $relativeFilePath)) {
                $cache[$productId] = '/' . $relativePath;
                return $cache[$productId];
            }
        }
    }
    if (str_starts_with($relativePath, 'assets/') && is_file($projectRoot . DIRECTORY_SEPARATOR . $relativeFilePath)) {
        $cache[$productId] = $relativePath;
        return $cache[$productId];
    }
    if (str_starts_with($relativePath, 'public/uploads/')) {
        $uploadName = substr($relativePath, strlen('public/uploads/'));
        $uploadDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads';
        if ($uploadName !== '' && basename($uploadName) === $uploadName
            && is_file($uploadDirectory . DIRECTORY_SEPARATOR . $uploadName)) {
            $cache[$productId] = $relativePath;
            return $cache[$productId];
        }
    }

    $cache[$productId] = null;
    return null;
}

function news_image_path(array $newsItem): string
{
    $images = [
        'kham-pha-dac-san-mien-tay-vinh-long' => 'assets/images/news/dac-san-vinh-long.webp',
        'cach-chon-buoi-nam-roi-ngon' => 'assets/images/news/buoi-nam-roi.webp',
        'huong-vi-keo-dua-truyen-thong' => 'assets/images/news/keo-dua-ben-tre.webp',
    ];
    $slug = (string)($newsItem['slug'] ?? '');
    return $images[$slug] ?? (string)($newsItem['image'] ?? '');
}

function news_article_url(array $newsItem): ?string
{
    $links = [
        'kham-pha-dac-san-mien-tay-vinh-long' => 'https://pcit.edu.vn/dat-san-vinh-long',
        'cach-chon-buoi-nam-roi-ngon' => 'https://www.dienmayxanh.com/vao-bep/cach-chon-mua-buoi-nam-roi-ngon-ngot-mong-nuoc-de-dang-nhat-11676',
        'huong-vi-keo-dua-truyen-thong' => 'https://cofresh.vn/vi/keo-dua-ben-tre-dac-san-truyen-thong/',
    ];
    $slug = (string)($newsItem['slug'] ?? '');
    return $links[$slug] ?? null;
}
