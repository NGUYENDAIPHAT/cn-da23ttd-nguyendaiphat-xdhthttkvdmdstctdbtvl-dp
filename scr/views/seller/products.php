<?php
$sellerPageTitle = 'Sản phẩm của tôi';
$statusLabels = [
    '' => 'Tất cả trạng thái',
    'visible' => 'Đang hiển thị',
    'hidden' => 'Đang ẩn',
    'active' => 'Còn hàng',
    'inactive' => 'Hết hàng',
    'out_of_stock' => 'Tồn kho bằng 0',
    'low_stock' => 'Sắp hết (1–9)',
];
require __DIR__ . '/_header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><h1 class="h3 mb-1">Sản phẩm của tôi</h1><p class="text-secondary mb-0"><?= (int)$data['total'] ?> sản phẩm</p></div>
  <a class="btn btn-success" href="product-form.php"><i class="fa-solid fa-plus me-1"></i>Thêm sản phẩm</a>
</div>
<?php if ($data['saved']): ?><div class="alert alert-success">Thao tác đã hoàn tất.</div><?php endif; ?>
<?php if ($data['error'] !== ''): ?><div class="alert alert-danger"><?= e($data['error']) ?></div><?php endif; ?>
<form method="get" class="card card-body mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label" for="q">Tìm theo tên</label><input class="form-control" id="q" name="q" maxlength="100" value="<?= e($data['search']) ?>"></div>
    <div class="col-md-3"><label class="form-label" for="category">Danh mục</label><select class="form-select" id="category" name="category"><option value="">Tất cả</option><?php foreach ($data['categories'] as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $data['category_id'] === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label" for="status">Trạng thái</label><select class="form-select" id="status" name="status"><?php foreach ($statusLabels as $value => $label): ?><option value="<?= e($value) ?>" <?= $data['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-success">Lọc</button></div>
  </div>
</form>
<div class="table-responsive card">
  <table class="table table-hover align-middle mb-0">
    <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Tồn kho</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($data['items'] as $product): ?>
      <tr>
        <td>
          <?php if (!empty($product['image_url'])): ?>
            <img class="seller-product-image me-2" src="../<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>">
          <?php else: ?>
            <span class="seller-product-image d-inline-flex align-items-center justify-content-center me-2"><i class="fa-regular fa-image"></i></span>
          <?php endif; ?>
          <strong><?= e($product['name']) ?></strong>
        </td>
        <td><?= e($product['category_name']) ?></td>
        <td><?= number_format((float)$product['price'], 0, ',', '.') ?> ₫ / <?= e($product['unit']) ?></td>
        <td><span class="<?= (int)$product['stock'] < 10 ? 'text-danger fw-semibold' : '' ?>"><?= (int)$product['stock'] ?></span></td>
        <td>
          <?php if ($product['review_status'] === 'pending'): ?>
            <span class="badge text-bg-warning">Chờ admin duyệt</span>
          <?php elseif ($product['review_status'] === 'rejected'): ?>
            <span class="badge text-bg-danger">Bị từ chối</span>
            <?php if (!empty($product['review_rejection_reason'])): ?><div class="small text-danger mt-1"><?= e($product['review_rejection_reason']) ?></div><?php endif; ?>
          <?php else: ?>
            <span class="badge text-bg-primary">Đã duyệt</span>
          <?php endif; ?>
          <?php if ($product['review_status'] === 'approved'): ?>
            <span class="badge text-bg-<?= $product['seller_visibility'] === 'visible' ? 'success' : 'secondary' ?>"><?= $product['seller_visibility'] === 'visible' ? 'Hiển thị' : 'Đang ẩn' ?></span>
          <?php elseif ($product['seller_visibility'] === 'hidden'): ?>
            <span class="badge text-bg-secondary">Ẩn sau khi duyệt</span>
          <?php endif; ?>
          <?php if ((int)$product['stock'] === 0): ?><span class="badge text-bg-danger">Hết hàng</span><?php endif; ?>
        </td>
        <td class="text-end">
          <div class="d-inline-flex flex-wrap justify-content-end gap-1">
            <a class="btn btn-sm btn-outline-primary" href="product-form.php?id=<?= (int)$product['id'] ?>">Sửa</a>
            <a class="btn btn-sm btn-outline-secondary" href="stock.php?id=<?= (int)$product['id'] ?>">Tồn kho</a>
            <form method="post" class="d-inline">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
              <input type="hidden" name="action" value="visibility">
              <input type="hidden" name="visibility" value="<?= $product['seller_visibility'] === 'visible' ? 'hidden' : 'visible' ?>">
              <button class="btn btn-sm btn-outline-success"><?= $product['seller_visibility'] === 'visible' ? 'Ẩn' : 'Hiện' ?></button>
            </form>
            <form method="post" class="d-inline" onsubmit="return confirm('Chuyển sản phẩm vào lưu trữ? Lịch sử đơn hàng sẽ được giữ lại.');">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
              <input type="hidden" name="action" value="delete">
              <button class="btn btn-sm btn-outline-danger">Xóa</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if ($data['items'] === []): ?><tr><td colspan="6" class="text-center text-secondary py-4">Chưa có sản phẩm phù hợp.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php if ($data['pages'] > 1): ?>
  <nav aria-label="Phân trang sản phẩm" class="mt-3"><ul class="pagination">
    <?php for ($pageNumber = 1; $pageNumber <= $data['pages']; $pageNumber++): ?>
      <li class="page-item <?= $pageNumber === $data['page'] ? 'active' : '' ?>"><a class="page-link" href="?<?= e(http_build_query(array_merge($_GET, ['page' => $pageNumber]))) ?>"><?= $pageNumber ?></a></li>
    <?php endfor; ?>
  </ul></nav>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>
