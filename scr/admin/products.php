<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

$pdo = db();
$error = '';
$success = (string)($_SESSION['admin_flash'] ?? '');
unset($_SESSION['admin_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        $uploadedPath = null;
        try {
            $id = (int)($_POST['id'] ?? 0);

            if ($action === 'approve_seller_product' || $action === 'reject_seller_product') {
                if ($id < 1) {
                    throw new InvalidArgumentException('Sản phẩm không hợp lệ.');
                }
                $reason = trim((string)($_POST['review_reason'] ?? ''));
                if ($action === 'reject_seller_product' && ($reason === '' || mb_strlen($reason, 'UTF-8') > 1000)) {
                    throw new InvalidArgumentException('Khi từ chối, vui lòng nhập lý do tối đa 1.000 ký tự.');
                }

                $pdo->beginTransaction();
                $reviewQuery = $pdo->prepare(
                    'SELECT seller_id, review_status
                     FROM products
                     WHERE id = ? AND deleted_at IS NULL
                     FOR UPDATE'
                );
                $reviewQuery->execute([$id]);
                $reviewProduct = $reviewQuery->fetch();
                if (!$reviewProduct || $reviewProduct['seller_id'] === null) {
                    throw new InvalidArgumentException('Chỉ có thể duyệt sản phẩm do người bán gửi.');
                }
                if ($reviewProduct['review_status'] !== 'pending') {
                    throw new InvalidArgumentException('Sản phẩm này không còn ở trạng thái chờ duyệt.');
                }

                if ($action === 'approve_seller_product') {
                    $pdo->prepare(
                        'UPDATE products
                         SET review_status = \'approved\', review_rejection_reason = NULL
                         WHERE id = ? AND seller_id IS NOT NULL'
                    )->execute([$id]);
                    $success = 'Đã duyệt sản phẩm. Sản phẩm sẽ hiển thị nếu còn hàng và người bán đang hoạt động.';
                } else {
                    $pdo->prepare(
                        'UPDATE products
                         SET review_status = \'rejected\', review_rejection_reason = ?
                         WHERE id = ? AND seller_id IS NOT NULL'
                    )->execute([$reason, $id]);
                    $success = 'Đã từ chối sản phẩm và lưu lý do.';
                }
                $pdo->commit();
                $_SESSION['admin_flash'] = $success;
                header('Location: products.php');
                exit;
            }

            if ($action === 'toggle' || $action === 'delete') {
                if ($id < 1) throw new InvalidArgumentException('Sản phẩm không hợp lệ.');
                $pdo->beginTransaction();
                $check = $pdo->prepare('SELECT id,seller_id,stock FROM products WHERE id=? FOR UPDATE');
                $check->execute([$id]);
                $product = $check->fetch();
                if (!$product) throw new InvalidArgumentException('Không tìm thấy sản phẩm.');

                if ($action === 'toggle') {
                    $stmt = $product['seller_id'] !== null
                        ? $pdo->prepare("UPDATE products SET seller_visibility=IF(seller_visibility='visible','hidden','visible') WHERE id=?")
                        : $pdo->prepare("UPDATE products SET status=IF(status='active','inactive','active') WHERE id=?");
                    $stmt->execute([$id]);
                    $success = 'Đã cập nhật trạng thái sản phẩm.';
                } else {
                    if ($product['seller_id'] !== null) {
                        $pdo->prepare(
                            "UPDATE products
                             SET deleted_at=CURRENT_TIMESTAMP,status='inactive',seller_visibility='hidden'
                             WHERE id=?"
                        )->execute([$id]);
                        $success = 'Sản phẩm người bán đã được lưu trữ mềm để bảo toàn lịch sử.';
                    } else {
                    $checkOrder = $pdo->prepare('SELECT COUNT(*) FROM order_details WHERE product_id=?');
                    $checkOrder->execute([$id]);
                    if ((int)$checkOrder->fetchColumn() > 0) {
                        $pdo->prepare("UPDATE products SET status='inactive' WHERE id=?")->execute([$id]);
                        $success = 'Sản phẩm đã xuất hiện trong đơn hàng nên được ẩn để bảo toàn lịch sử đơn.';
                    } else {
                        $pdo->prepare('DELETE FROM cart_items WHERE product_id=?')->execute([$id]);
                        $pdo->prepare('DELETE FROM wishlists WHERE product_id=?')->execute([$id]);
                        $pdo->prepare('DELETE FROM reviews WHERE product_id=?')->execute([$id]);
                        $pdo->prepare('DELETE FROM products WHERE id=?')->execute([$id]);
                        $success = 'Đã xóa sản phẩm.';
                    }
                    }
                }
                $pdo->commit();
                $_SESSION['admin_flash'] = $success;
                header('Location: products.php');
                exit;
            }

            if ($action !== 'save') throw new InvalidArgumentException('Thao tác không hợp lệ.');

            $name = trim((string)($_POST['name'] ?? ''));
            $sku = trim((string)($_POST['sku'] ?? ''));
            $origin = trim((string)($_POST['origin'] ?? ''));
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $brandId = (int)($_POST['brand_id'] ?? 0);
            $priceInput = trim((string)($_POST['price'] ?? ''));
            $saleInput = trim((string)($_POST['sale_price'] ?? ''));
            $stockInput = trim((string)($_POST['stock'] ?? ''));
            $shortDescription = trim((string)($_POST['short_description'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $status = (string)($_POST['status'] ?? 'active');

            if (mb_strlen($name) < 2 || mb_strlen($name) > 180 ||
                mb_strlen($sku) < 1 || mb_strlen($sku) > 50 ||
                !preg_match('/^\d+(?:\.\d{1,2})?$/', $priceInput) ||
                !preg_match('/^\d+$/', $stockInput) ||
                !in_array($status, ['active', 'inactive'], true)) {
                throw new InvalidArgumentException('Vui lòng nhập đúng tên, SKU, giá, tồn kho và trạng thái.');
            }
            $price = (float)$priceInput;
            $stock = (int)$stockInput;
            if ($price <= 0) {
                throw new InvalidArgumentException('Giá bán phải lớn hơn 0.');
            }
            $salePrice = null;
            if ($saleInput !== '') {
                if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $saleInput)) {
                    throw new InvalidArgumentException('Giá khuyến mãi không hợp lệ.');
                }
                $salePrice = (float)$saleInput;
                if ($salePrice < 0 || $salePrice > $price) {
                    throw new InvalidArgumentException('Giá khuyến mãi phải từ 0 đến giá bán.');
                }
            }

            $categoryCheck = $pdo->prepare('SELECT id FROM categories WHERE id=? AND is_active=1');
            $categoryCheck->execute([$categoryId]);
            if (!$categoryCheck->fetch()) throw new InvalidArgumentException('Danh mục không hợp lệ.');
            if ($brandId > 0) {
                $brandCheck = $pdo->prepare('SELECT id FROM brands WHERE id=?');
                $brandCheck->execute([$brandId]);
                if (!$brandCheck->fetch()) throw new InvalidArgumentException('Thương hiệu không hợp lệ.');
            } else {
                $brandId = 0;
            }

            $baseSlug = slugify($name);
            $slug = $baseSlug ?: slugify($sku);
            $slugCheck = $pdo->prepare('SELECT id FROM products WHERE slug=? AND id<>? LIMIT 1');
            $suffix = 1;
            while (true) {
                $slugCheck->execute([$slug, $id]);
                if (!$slugCheck->fetch()) break;
                $slug = substr($baseSlug, 0, 185) . '-' . $suffix++;
                if ($suffix > 1000) throw new RuntimeException('Không thể tạo slug duy nhất.');
            }

            $imageFile = $_FILES['product_image'] ?? null;
            $imageExtension = null;
            if (is_array($imageFile) && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                if (($imageFile['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK ||
                    (int)$imageFile['size'] > 5 * 1024 * 1024 ||
                    !is_uploaded_file((string)$imageFile['tmp_name'])) {
                    throw new InvalidArgumentException('Ảnh không hợp lệ hoặc vượt quá 5 MB.');
                }
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($imageFile['tmp_name']);
                $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                if (!isset($allowed[$mime]) || !@getimagesize($imageFile['tmp_name'])) {
                    throw new InvalidArgumentException('Chỉ chấp nhận JPG, PNG hoặc WebP hợp lệ.');
                }
                $imageExtension = $allowed[$mime];
            }

            $pdo->beginTransaction();
            if ($id > 0) {
                $exists = $pdo->prepare('SELECT id,seller_id,stock FROM products WHERE id=? AND deleted_at IS NULL FOR UPDATE');
                $exists->execute([$id]);
                $existingProduct = $exists->fetch();
                if (!$existingProduct) throw new InvalidArgumentException('Không tìm thấy sản phẩm cần sửa.');
                $oldStock = (int)$existingProduct['stock'];
                if ($existingProduct['seller_id'] !== null) {
                    $status = $stock > 0 ? 'active' : 'inactive';
                }
                $save = $pdo->prepare(
                    'UPDATE products SET category_id=?,brand_id=?,name=?,slug=?,sku=?,origin=?,price=?,
                     sale_price=?,stock=?,short_description=?,description=?,status=? WHERE id=?'
                );
                $save->execute([$categoryId,$brandId ?: null,$name,$slug,$sku,$origin,$price,$salePrice,$stock,$shortDescription,$description,$status,$id]);
                if ($existingProduct['seller_id'] !== null && $oldStock !== $stock) {
                    $actorId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0);
                    $pdo->prepare(
                        'INSERT INTO stock_logs
                            (product_id, old_quantity, new_quantity, changed_by, reason)
                         VALUES (?, ?, ?, ?, ?)'
                    )->execute([
                        $id,
                        $oldStock,
                        $stock,
                        $actorId > 0 ? $actorId : null,
                        'Điều chỉnh tồn kho bởi quản trị viên',
                    ]);
                }
                $productId = $id;
                $success = 'Đã cập nhật sản phẩm.';
            } else {
                $save = $pdo->prepare(
                    'INSERT INTO products(category_id,brand_id,name,slug,sku,origin,price,sale_price,stock,
                     short_description,description,status,is_featured,is_new)
                     VALUES(?,?,?,?,?,?,?,?,?,?,?,?,0,0)'
                );
                $save->execute([$categoryId,$brandId ?: null,$name,$slug,$sku,$origin,$price,$salePrice,$stock,$shortDescription,$description,$status]);
                $productId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO product_details(product_id) VALUES(?)')->execute([$productId]);
                $success = 'Đã thêm sản phẩm.';
            }

            if ($imageExtension !== null) {
                $filename = 'product-' . $productId . '-' . bin2hex(random_bytes(6)) . '.' . $imageExtension;
                $directory = __DIR__ . '/../assets/images/products';
                if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
                    throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
                }
                $destination = $directory . DIRECTORY_SEPARATOR . $filename;
                if (!move_uploaded_file((string)$imageFile['tmp_name'], $destination)) {
                    throw new RuntimeException('Không thể lưu ảnh sản phẩm.');
                }
                $uploadedPath = $destination;
                $pdo->prepare('UPDATE product_images SET is_primary=0 WHERE product_id=?')->execute([$productId]);
                $pdo->prepare(
                    'INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES(?,?,1,1)'
                )->execute([$productId, 'assets/images/products/' . $filename]);
            }
            $pdo->commit();
            $_SESSION['admin_flash'] = $success;
            header('Location: products.php');
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($uploadedPath !== null && is_file($uploadedPath)) unlink($uploadedPath);
            error_log('Admin product error: ' . $exception->getMessage());
            $error = 'Không thể lưu sản phẩm. SKU hoặc slug có thể đã tồn tại.';
        } catch (InvalidArgumentException|RuntimeException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($uploadedPath !== null && is_file($uploadedPath)) unlink($uploadedPath);
            $error = $exception->getMessage();
        }
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$categoryFilter = (int)($_GET['category'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$where = ['p.deleted_at IS NULL'];
$params = [];
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($categoryFilter > 0) {
    $where[] = 'p.category_id=?';
    $params[] = $categoryFilter;
}
$whereSql = implode(' AND ', $where);
$count = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$query = $pdo->prepare(
    "SELECT p.*,c.name category_name,
     s.business_name seller_business_name,
     (SELECT pi.image_url FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=1 LIMIT 1) image_url
     FROM products p JOIN categories c ON c.id=p.category_id
     LEFT JOIN sellers s ON s.id=p.seller_id
     WHERE $whereSql
     ORDER BY (p.seller_id IS NOT NULL AND p.review_status='pending') DESC, p.id DESC
     LIMIT $perPage OFFSET $offset"
);
$query->execute($params);
$products = $query->fetchAll();
$categories = $pdo->query('SELECT id,name FROM categories WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
$brands = $pdo->query('SELECT id,name FROM brands ORDER BY name')->fetchAll();
$pendingSellerProductCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM products
     WHERE seller_id IS NOT NULL AND deleted_at IS NULL AND review_status='pending'"
)->fetchColumn();

$editing = null;
if (!empty($_GET['edit'])) {
    $edit = $pdo->prepare('SELECT * FROM products WHERE id=? AND deleted_at IS NULL');
    $edit->execute([(int)$_GET['edit']]);
    $editing = $edit->fetch() ?: null;
}

admin_layout_start('Quản lý sản phẩm', 'products');
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($pendingSellerProductCount > 0): ?><div class="alert alert-warning">Có <?= $pendingSellerProductCount ?> sản phẩm người bán đang chờ duyệt. Các sản phẩm này chưa được hiển thị cho khách hàng.</div><?php endif; ?>
<div class="row g-3">
  <div class="col-xl-4">
    <section class="admin-card">
      <div class="admin-card-header"><h2 class="h5 mb-0"><?= $editing ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm' ?></h2></div>
      <div class="admin-card-body">
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Tên sản phẩm</label><input class="form-control" name="name" required maxlength="180" value="<?= e((string)($editing['name'] ?? '')) ?>"></div>
          <div class="mb-2"><label class="form-label">SKU</label><input class="form-control" name="sku" required maxlength="50" value="<?= e((string)($editing['sku'] ?? '')) ?>"></div>
          <div class="mb-2"><label class="form-label">Danh mục</label><select class="form-select" name="category_id" required><option value="">Chọn danh mục</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($editing['category_id'] ?? 0)===(int)$category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
          <div class="mb-2"><label class="form-label">Thương hiệu</label><select class="form-select" name="brand_id"><option value="0">Không có</option><?php foreach ($brands as $brand): ?><option value="<?= (int)$brand['id'] ?>" <?= (int)($editing['brand_id'] ?? 0)===(int)$brand['id']?'selected':'' ?>><?= e($brand['name']) ?></option><?php endforeach; ?></select></div>
          <div class="row g-2"><div class="col"><label class="form-label">Giá bán</label><input class="form-control" type="number" name="price" min="0" step="0.01" required value="<?= e((string)($editing['price'] ?? '')) ?>"></div><div class="col"><label class="form-label">Giá khuyến mãi</label><input class="form-control" type="number" name="sale_price" min="0" step="0.01" value="<?= e((string)($editing['sale_price'] ?? '')) ?>"></div></div>
          <div class="mb-2 mt-2"><label class="form-label">Tồn kho</label><input class="form-control" type="number" name="stock" min="0" required value="<?= e((string)($editing['stock'] ?? '0')) ?>"></div>
          <div class="mb-2"><label class="form-label">Xuất xứ</label><input class="form-control" name="origin" maxlength="150" value="<?= e((string)($editing['origin'] ?? '')) ?>"></div>
          <div class="mb-2"><label class="form-label">Mô tả ngắn</label><textarea class="form-control" name="short_description" rows="2"><?= e((string)($editing['short_description'] ?? '')) ?></textarea></div>
          <div class="mb-2"><label class="form-label">Mô tả chi tiết</label><textarea class="form-control" name="description" rows="4"><?= e((string)($editing['description'] ?? '')) ?></textarea></div>
          <?php if (!empty($editing['seller_id'])): ?>
            <div class="mb-2"><label class="form-label">Trạng thái tồn kho</label><div class="form-control-plaintext"><?= (int)$editing['stock'] > 0 ? 'Tự động mở bán khi còn hàng' : 'Hết hàng — sản phẩm tự tạm ngừng bán' ?></div></div>
          <?php else: ?>
            <div class="mb-2"><label class="form-label">Trạng thái</label><select class="form-select" name="status"><option value="active" <?= ($editing['status'] ?? 'active')==='active'?'selected':'' ?>>Đang bán</option><option value="inactive" <?= ($editing['status'] ?? '')==='inactive'?'selected':'' ?>>Đã ẩn</option></select></div>
          <?php endif; ?>
          <div class="mb-3"><label class="form-label">Hình ảnh sản phẩm</label><input class="form-control" type="file" name="product_image" accept="image/jpeg,image/png,image/webp"></div>
          <button class="btn btn-success"><?= $editing ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?></button>
          <?php if ($editing): ?><a class="btn btn-outline-secondary" href="products.php">Hủy</a><?php endif; ?>
        </form>
      </div>
    </section>
  </div>
  <div class="col-xl-8">
    <section class="admin-card">
      <div class="admin-card-header"><h2 class="h5 mb-0">Danh sách sản phẩm</h2></div>
      <div class="admin-card-body">
        <form method="get" class="admin-toolbar mb-3">
          <div class="toolbar-search"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Tìm theo tên hoặc SKU"></div>
          <select class="form-select" name="category" style="max-width:210px"><option value="0">Tất cả danh mục</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $categoryFilter==(int)$category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select>
          <button class="btn btn-success">Lọc</button>
          <?php if ($search!=='' || $categoryFilter>0): ?><a class="btn btn-outline-secondary" href="products.php">Xóa lọc</a><?php endif; ?>
        </form>
        <div class="table-responsive">
          <table class="table admin-table admin-table-scroll">
            <thead><tr><th>Ảnh</th><th>Sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Tồn kho</th><th>Duyệt</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($products as $product): ?>
              <?php $productVisible = $product['seller_id'] !== null
                  ? $product['seller_visibility'] === 'visible' && $product['review_status'] === 'approved'
                  : $product['status'] === 'active'; ?>
              <?php $visibilityLabel = $product['seller_id'] !== null && $product['review_status'] !== 'approved'
                  ? 'Chưa công khai'
                  : ($productVisible ? 'Đang hiển thị' : 'Đang ẩn'); ?>
              <?php
              $imagePath = ltrim(str_replace('\\', '/', trim((string)($product['image_url'] ?? ''))), '/');
              $imageSrc = str_starts_with($imagePath, 'img/') ? '/' . $imagePath : '../' . $imagePath;
              ?>
              <tr>
                <td><?php if ($imagePath !== ''): ?><img class="admin-image" src="<?= e($imageSrc) ?>" alt="<?= e($product['name']) ?>"><?php else: ?>—<?php endif; ?></td>
                <td><strong><?= e($product['name']) ?></strong><br><small><?= e($product['sku']) ?> · <?= e($visibilityLabel) ?><?= (int)$product['stock'] === 0 ? ' · Hết hàng' : '' ?></small><?php if (!empty($product['seller_business_name'])): ?><br><small class="text-secondary"><?= e($product['seller_business_name']) ?></small><?php endif; ?></td>
                <td><?= e($product['category_name']) ?></td>
                <td><?= money((float)($product['sale_price'] ?: $product['price'])) ?></td>
                <td><?= (int)$product['stock'] ?></td>
                <td>
                  <?php if ($product['seller_id'] === null): ?>
                    <span class="text-secondary">Không áp dụng</span>
                  <?php elseif ($product['review_status'] === 'pending'): ?>
                    <span class="badge text-bg-warning">Chờ duyệt</span>
                    <form method="post" class="mt-2">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="approve_seller_product">
                      <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                      <button class="btn btn-sm btn-success">Duyệt</button>
                    </form>
                    <form method="post" class="mt-2">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="reject_seller_product">
                      <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                      <textarea class="form-control form-control-sm mb-1" name="review_reason" maxlength="1000" required placeholder="Lý do từ chối"></textarea>
                      <button class="btn btn-sm btn-outline-danger">Từ chối</button>
                    </form>
                  <?php elseif ($product['review_status'] === 'rejected'): ?>
                    <span class="badge text-bg-danger">Đã từ chối</span>
                    <?php if (!empty($product['review_rejection_reason'])): ?><div class="small text-danger mt-1"><?= e($product['review_rejection_reason']) ?></div><?php endif; ?>
                  <?php else: ?>
                    <span class="badge text-bg-success">Đã duyệt</span>
                  <?php endif; ?>
                </td>
                <td class="admin-actions text-nowrap">
                  <a class="btn btn-sm btn-outline-primary" href="products.php?edit=<?= (int)$product['id'] ?>&q=<?= rawurlencode($search) ?>&category=<?= $categoryFilter ?>&page=<?= $page ?>">Sửa</a>
                  <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= $productVisible?'Ẩn':'Hiện' ?></button></form>
                  <form method="post" class="d-inline" onsubmit="return confirm('Lưu trữ sản phẩm? Sản phẩm người bán sẽ được xóa mềm để giữ lịch sử.');"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button class="btn btn-sm btn-outline-danger">Xóa</button></form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?><tr><td colspan="7" class="text-center py-4">Không tìm thấy sản phẩm.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($pages>1): ?>
          <nav><ul class="pagination justify-content-center">
            <?php for ($i=1;$i<=$pages;$i++): ?>
              <li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?<?= http_build_query(['q'=>$search,'category'=>$categoryFilter,'page'=>$i]) ?>"><?= $i ?></a></li>
            <?php endfor; ?>
          </ul></nav>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
<?php admin_layout_end(); ?>
