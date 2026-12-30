<?php
$sellerPageTitle = $data['product'] ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm';
$units = ['kg', 'hộp', 'túi', 'trái', 'quả', 'gói', 'chai', 'hũ', 'thùng', 'lốc', 'phần', 'sản phẩm'];
require __DIR__ . '/_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0"><?= e($sellerPageTitle) ?></h1>
  <a class="btn btn-outline-secondary" href="products.php">Quay lại</a>
</div>
<?php if ($data['saved']): ?><div class="alert alert-success">Đã lưu thông tin sản phẩm.</div><?php endif; ?>
<?php if ($data['error'] !== ''): ?><div class="alert alert-danger"><?= e($data['error']) ?></div><?php endif; ?>
<div class="alert alert-info">Sản phẩm mới và các thay đổi sau khi lưu sẽ chờ quản trị viên duyệt trước khi hiển thị trên cửa hàng.</div>

<?php if (!$data['not_found']): ?>
<?php if ($data['product'] && $data['images'] !== []): ?>
  <div class="card mb-3"><div class="card-body">
    <h2 class="h5">Ảnh hiện tại</h2>
    <div class="row g-3">
      <?php foreach ($data['images'] as $image): ?>
        <div class="col-6 col-md-3">
          <img class="img-fluid rounded mb-2" src="../<?= e($image['image_url']) ?>" alt="Ảnh sản phẩm" loading="lazy">
          <?php if ((int)$image['is_primary'] === 1): ?><span class="badge text-bg-success">Ảnh đại diện</span><?php endif; ?>
          <form method="post" class="mt-2" onsubmit="return confirm('Xóa ảnh này khỏi sản phẩm?');">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="product_id" value="<?= (int)$data['product']['id'] ?>">
            <input type="hidden" name="image_id" value="<?= (int)$image['id'] ?>">
            <input type="hidden" name="action" value="remove_image">
            <button class="btn btn-sm btn-outline-danger">Xóa ảnh</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card card-body" id="sellerProductForm">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <?php if ($data['product']): ?><input type="hidden" name="product_id" value="<?= (int)$data['product']['id'] ?>"><?php endif; ?>
  <div class="row g-3">
    <div class="col-md-8"><label class="form-label" for="name">Tên sản phẩm *</label><input class="form-control" id="name" name="name" maxlength="180" required value="<?= e($data['values']['name']) ?>"></div>
    <div class="col-md-4"><label class="form-label" for="category_id">Danh mục *</label><select class="form-select" id="category_id" name="category_id" required><option value="">Chọn danh mục</option><?php foreach ($data['categories'] as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (string)$category['id'] === $data['values']['category_id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label" for="supplier_company">Công ty cung cấp</label><input class="form-control" id="supplier_company" type="text" value="<?= e($data['supplier_company']) ?>" readonly><div class="form-text">Tên doanh nghiệp lấy từ hồ sơ người bán đang đăng nhập.</div></div>
    <div class="col-md-4"><label class="form-label" for="price">Giá bán (₫) *</label><input class="form-control" id="price" name="price" type="number" min="0.01" max="9999999999.99" step="0.01" required value="<?= e($data['values']['price']) ?>"></div>
    <div class="col-md-4"><label class="form-label" for="unit">Đơn vị tính *</label><select class="form-select" id="unit" name="unit" required><?php foreach ($units as $unit): ?><option value="<?= e($unit) ?>" <?= $data['values']['unit'] === $unit ? 'selected' : '' ?>><?= e($unit) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label" for="stock">Số lượng tồn kho *</label><input class="form-control" id="stock" name="stock" type="number" min="0" step="1" required value="<?= e($data['values']['stock']) ?>"></div>
    <div class="col-md-6"><label class="form-label" for="origin">Xuất xứ (địa giới cấp huyện cũ) *</label><select class="form-select" id="origin" name="origin" required><option value="">Chọn địa phương</option><?php foreach ($data['districts'] as $district): ?><option value="<?= e($district) ?>" <?= $data['values']['origin'] === $district ? 'selected' : '' ?>><?= e($district) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label" for="expiry_date">Hạn sử dụng (không bắt buộc)</label><input class="form-control" id="expiry_date" name="expiry_date" type="date" value="<?= e($data['values']['expiry_date']) ?>"></div>
    <div class="col-12"><label class="form-label" for="description">Mô tả *</label><textarea class="form-control" id="description" name="description" rows="4" maxlength="5000" required><?= e($data['values']['description']) ?></textarea></div>
    <div class="col-12"><label class="form-label" for="images">Ảnh sản phẩm</label><input class="form-control" id="images" name="images[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple><div class="form-text">JPG, PNG hoặc WebP; tối đa 5 MB mỗi ảnh, tối đa 10 ảnh mỗi lần. Ảnh đầu tiên sẽ làm ảnh đại diện nếu chưa có ảnh.</div></div>
  </div>
  <button class="btn btn-success mt-4 align-self-start" type="submit">Lưu sản phẩm</button>
</form>
<script>
document.getElementById('sellerProductForm').addEventListener('submit', event => {
  const files = document.getElementById('images').files;
  const maxBytes = 5 * 1024 * 1024;
  const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
  for (const file of files) {
    if (file.size > maxBytes || !validTypes.includes(file.type)) {
      event.preventDefault();
      alert('Mỗi ảnh phải là JPG, PNG hoặc WebP và không vượt quá 5 MB.');
      return;
    }
  }
});
</script>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>
