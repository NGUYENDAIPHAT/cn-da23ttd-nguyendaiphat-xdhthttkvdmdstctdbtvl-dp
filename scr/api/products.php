<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

$method = api_require_method(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);

if ($method !== 'GET') {
    if (!is_logged_in() || !is_admin()) {
        api_json_response(['success' => false, 'message' => 'Chỉ quản trị viên mới được thao tác sản phẩm.'], 403);
    }
}

if ($method === 'GET') {
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
    $perPage = filter_var($_GET['per_page'] ?? 12, FILTER_VALIDATE_INT);
    if ($page === false || $page < 1 || $perPage === false || $perPage < 1 || $perPage > 50) {
        api_json_response(['success' => false, 'message' => 'page phải >= 1 và per_page từ 1 đến 50.'], 400);
    }

    $conditions = ['p.status=\'active\'', 'c.is_active=1', seller_public_product_condition('p')];
    $parameters = [];

    $query = trim((string)($_GET['q'] ?? ''));
    if (strlen($query) > 100) {
        api_json_response(['success' => false, 'message' => 'Từ khóa tìm kiếm tối đa 100 ký tự.'], 400);
    }
    if ($query !== '') {
        $conditions[] = '(p.name LIKE ? OR p.description LIKE ?)';
        $parameters[] = '%' . $query . '%';
        $parameters[] = '%' . $query . '%';
    }

    if (isset($_GET['category']) && $_GET['category'] !== '') {
        $categoryId = filter_var($_GET['category'], FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1) {
            api_json_response(['success' => false, 'message' => 'category phải là ID danh mục hợp lệ.'], 400);
        }
        $conditions[] = 'p.category_id=?';
        $parameters[] = $categoryId;
    }

    foreach ([['min_price', 'COALESCE(p.sale_price,p.price)>=?'], ['max_price', 'COALESCE(p.sale_price,p.price)<=?']] as $filter) {
        $key = $filter[0];
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            $value = filter_var($_GET[$key], FILTER_VALIDATE_FLOAT);
            if ($value === false || $value < 0) {
                api_json_response(['success' => false, 'message' => $key . ' phải là số không âm.'], 400);
            }
            $conditions[] = $filter[1];
            $parameters[] = $value;
        }
    }

    if (isset($_GET['on_sale']) && in_array(strtolower((string)$_GET['on_sale']), ['true', '1'], true)) {
        $conditions[] = 'p.sale_price IS NOT NULL AND p.sale_price<p.price';
    }
    if (isset($_GET['featured']) && in_array(strtolower((string)$_GET['featured']), ['true', '1'], true)) {
        $conditions[] = 'p.is_featured=1';
    }

    $sortOptions = [
        'newest' => 'p.created_at DESC',
        'price_asc' => 'COALESCE(p.sale_price,p.price) ASC',
        'price_desc' => 'COALESCE(p.sale_price,p.price) DESC',
        'best_selling' => 'p.sold_count DESC',
    ];
    $sort = (string)($_GET['sort'] ?? 'newest');
    if (!isset($sortOptions[$sort])) {
        api_json_response(['success' => false, 'message' => 'sort không hợp lệ.'], 400);
    }

    $whereSql = implode(' AND ', $conditions);
    $count = db()->prepare('SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id WHERE ' . $whereSql);
    $count->execute($parameters);
    $total = (int)$count->fetchColumn();
    $offset = ($page - 1) * $perPage;
    $statement = db()->prepare(
        'SELECT p.id,p.category_id,p.name,p.slug,p.sku,p.origin,p.price,p.sale_price,p.stock,
                p.short_description,p.rating,p.sold_count,p.is_featured,c.name AS category_name,
                (SELECT pi.image_url FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=1 ORDER BY pi.sort_order LIMIT 1) AS image_url
         FROM products p JOIN categories c ON c.id=p.category_id
         WHERE ' . $whereSql . ' ORDER BY ' . $sortOptions[$sort] . '
         LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset
    );
    $statement->execute($parameters);
    $products = array_map(static function (array $product): array {
        $productId = (int)$product['id'];
        $price = (float)$product['price'];
        $salePrice = $product['sale_price'] !== null ? (float)$product['sale_price'] : null;
        return [
            'id' => $productId,
            'category_id' => (int)$product['category_id'],
            'category_name' => (string)$product['category_name'],
            'name' => (string)$product['name'],
            'slug' => (string)$product['slug'],
            'sku' => (string)$product['sku'],
            'origin' => $product['origin'],
            'price' => $price,
            'sale_price' => $salePrice,
            'current_price' => $salePrice !== null && $salePrice < $price ? $salePrice : $price,
            'stock' => (int)$product['stock'],
            'short_description' => $product['short_description'],
            'rating' => (float)$product['rating'],
            'sold_count' => (int)$product['sold_count'],
            'is_featured' => (bool)$product['is_featured'],
            'image_url' => product_image_url($productId),
        ];
    }, $statement->fetchAll());

    api_json_response([
        'success' => true,
        'message' => 'Lấy danh sách sản phẩm thành công.',
        'data' => $products,
        'meta' => ['page' => (int)$page, 'per_page' => (int)$perPage, 'total' => $total, 'total_pages' => (int)ceil($total / $perPage)],
    ]);
}

$data = $method === 'DELETE'
    ? array_merge($_GET, api_request_data())
    : ($method === 'POST' && !empty($_POST) ? $_POST : api_request_data());

if ($method === 'DELETE') {
    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        api_json_response(['success' => false, 'message' => 'ID sản phẩm không hợp lệ.'], 400);
    }
    if (!api_verify_csrf($data)) {
        api_json_response(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $check = $pdo->prepare('SELECT id,deleted_at FROM products WHERE id=? FOR UPDATE');
        $check->execute([$id]);
        $product = $check->fetch();
        if (!$product) {
            throw new RuntimeException('Không tìm thấy sản phẩm.');
        }
        $detailCheck = $pdo->prepare('SELECT COUNT(*) FROM order_details WHERE product_id=?');
        $detailCheck->execute([$id]);
        if ((int)$detailCheck->fetchColumn() > 0) {
            $pdo->prepare("UPDATE products SET status='inactive', deleted_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$id]);
            $pdo->commit();
            api_json_response(['success' => true, 'message' => 'Sản phẩm đã có lịch sử đơn hàng nên được xóa mềm.', 'data' => ['id' => $id]]);
        }
        $pdo->prepare('DELETE FROM cart_items WHERE product_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM wishlists WHERE product_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM reviews WHERE product_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM product_images WHERE product_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM product_details WHERE product_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM products WHERE id=?')->execute([$id]);
        $pdo->commit();
        api_json_response(['success' => true, 'message' => 'Đã xóa sản phẩm.', 'data' => ['id' => $id]]);
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        api_json_response(['success' => false, 'message' => $exception->getMessage()], 404);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Product delete failed: ' . $exception->getMessage());
        api_json_response(['success' => false, 'message' => 'Không thể xóa sản phẩm.'], 500);
    }
}

$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
if (in_array($method, ['PUT', 'PATCH'], true) && ($id === false || $id < 1)) {
    api_json_response(['success' => false, 'message' => 'ID sản phẩm không hợp lệ.'], 400);
}
if (!api_verify_csrf($data)) {
    api_json_response(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
}

$required = ['name', 'category_id', 'price', 'stock'];
foreach ($required as $field) {
    if ($method === 'PATCH' && !array_key_exists($field, $data)) continue;
    if (!array_key_exists($field, $data) || $data[$field] === '') {
        api_json_response(['success' => false, 'message' => 'Thiếu trường ' . $field . '.'], 422);
    }
}

$pdo = db();
try {
    $pdo->beginTransaction();
    if (in_array($method, ['PUT', 'PATCH'], true)) {
        $check = $pdo->prepare('SELECT id FROM products WHERE id=? AND deleted_at IS NULL FOR UPDATE');
        $check->execute([$id]);
        if (!$check->fetch()) throw new RuntimeException('Không tìm thấy sản phẩm.');
    }

    $existing = null;
    if (in_array($method, ['PUT', 'PATCH'], true)) {
        $existing = $pdo->prepare('SELECT * FROM products WHERE id=?');
        $existing->execute([$id]);
        $existing = $existing->fetch();
    }
    $name = trim((string)($data['name'] ?? $existing['name']));
    $categoryId = (int)($data['category_id'] ?? $existing['category_id']);
    $price = (float)($data['price'] ?? $existing['price']);
    $stock = (int)($data['stock'] ?? $existing['stock']);
    $salePrice = array_key_exists('sale_price', $data) && $data['sale_price'] !== '' ? (float)$data['sale_price'] : ($existing['sale_price'] ?? null);
    $origin = trim((string)($data['origin'] ?? $existing['origin'] ?? ''));
    $shortDescription = trim((string)($data['short_description'] ?? $existing['short_description'] ?? ''));
    $description = trim((string)($data['description'] ?? $existing['description'] ?? ''));
    $sku = trim((string)($data['sku'] ?? $existing['sku'] ?? ''));
    $status = (string)($data['status'] ?? $existing['status'] ?? 'active');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 180 || $categoryId < 1 || $price <= 0 || $stock < 0
        || !in_array($status, ['active', 'inactive'], true)
        || ($salePrice !== null && ($salePrice < 0 || $salePrice > $price))) {
        throw new InvalidArgumentException('Dữ liệu sản phẩm không hợp lệ.');
    }
    $category = $pdo->prepare('SELECT id FROM categories WHERE id=? AND is_active=1');
    $category->execute([$categoryId]);
    if (!$category->fetch()) throw new InvalidArgumentException('Danh mục không hợp lệ.');
    if ($sku === '') $sku = 'SP-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));

    $baseSlug = function_exists('slugify') ? slugify($name) : preg_replace('/[^a-z0-9]+/', '-', strtolower($name));
    $baseSlug = trim((string)$baseSlug, '-');
    $slug = $baseSlug ?: 'san-pham';
    $slugCheck = $pdo->prepare('SELECT id FROM products WHERE slug=? AND id<>? LIMIT 1');
    $currentId = in_array($method, ['PUT', 'PATCH'], true) ? (int)$id : 0;
    $suffix = 1;
    while (true) {
        $slugCheck->execute([$slug, $currentId]);
        if (!$slugCheck->fetch()) break;
        $slug = substr($baseSlug, 0, 185) . '-' . $suffix++;
    }

    if (in_array($method, ['PUT', 'PATCH'], true)) {
        $save = $pdo->prepare('UPDATE products SET category_id=?,name=?,slug=?,sku=?,origin=?,price=?,sale_price=?,stock=?,short_description=?,description=?,status=? WHERE id=?');
        $save->execute([$categoryId, $name, $slug, $sku, $origin, $price, $salePrice, $stock, $shortDescription, $description, $stock > 0 ? $status : 'inactive', $id]);
        $productId = (int)$id;
        $message = 'Đã cập nhật sản phẩm.';
    } else {
        $save = $pdo->prepare('INSERT INTO products(category_id,name,slug,sku,origin,price,sale_price,stock,short_description,description,status,is_featured,is_new) VALUES(?,?,?,?,?,?,?,?,?,?,?,0,1)');
        $save->execute([$categoryId, $name, $slug, $sku, $origin, $price, $salePrice, $stock, $shortDescription, $description, $stock > 0 ? $status : 'inactive']);
        $productId = (int)$pdo->lastInsertId();
        $message = 'Đã thêm sản phẩm.';
    }

    if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $image = $_FILES['image'];
        if (($image['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || (int)$image['size'] > 5 * 1024 * 1024 || !is_uploaded_file((string)$image['tmp_name'])) {
            throw new InvalidArgumentException('Ảnh không hợp lệ hoặc vượt quá 5 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($image['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime]) || !@getimagesize($image['tmp_name'])) {
            throw new InvalidArgumentException('Chỉ chấp nhận JPG, PNG hoặc WebP hợp lệ.');
        }
        $directory = dirname(__DIR__) . '/assets/images/products';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục tải ảnh.');
        }
        $filename = 'product-' . $productId . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($image['tmp_name'], $directory . '/' . $filename)) {
            throw new RuntimeException('Không thể lưu ảnh sản phẩm.');
        }
        $url = 'assets/images/products/' . $filename;
        $pdo->prepare('UPDATE product_images SET is_primary=0 WHERE product_id=?')->execute([$productId]);
        $pdo->prepare('INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES(?,?,1,0)')->execute([$productId, $url]);
    }

    $pdo->commit();
    api_json_response(['success' => true, 'message' => $message, 'data' => ['id' => $productId]], in_array($method, ['POST'], true) ? 201 : 200);
} catch (InvalidArgumentException | RuntimeException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    api_json_response(['success' => false, 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Product write failed: ' . $exception->getMessage());
    api_json_response(['success' => false, 'message' => 'Không thể lưu sản phẩm.'], 500);
}
