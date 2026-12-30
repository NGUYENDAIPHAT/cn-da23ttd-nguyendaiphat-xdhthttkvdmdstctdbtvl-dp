<?php
$sellerPageTitle = 'Cập nhật tồn kho';
require __DIR__ . '/_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h1 class="h3 mb-1">Cập nhật tồn kho</h1><?php if ($data['product']): ?><p class="text-secondary mb-0"><?= e($data['product']['name']) ?> — hiện có <?= (int)$data['product']['stock'] ?> <?= e($data['product']['unit']) ?></p><?php endif; ?></div>
  <a class="btn btn-outline-secondary" href="products.php">Quay lại danh sách</a>
</div>
<?php if ($data['saved']): ?><div class="alert alert-success">Đã cập nhật tồn kho và lưu nhật ký.</div><?php endif; ?>
<?php if ($data['error'] !== ''): ?><div class="alert alert-danger"><?= e($data['error']) ?></div><?php endif; ?>
<?php if ($data['product']): ?>
  <form method="post" class="card card-body mb-4">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="product_id" value="<?= (int)$data['product']['id'] ?>">
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="stock_action">Thao tác</label><select class="form-select" id="stock_action" name="stock_action" required><option value="add">Nhập thêm</option><option value="subtract">Giảm tồn kho</option></select></div>
      <div class="col-md-4"><label class="form-label" for="amount">Số lượng thay đổi</label><input class="form-control" id="amount" name="amount" type="number" min="1" step="1" required></div>
      <div class="col-md-12"><label class="form-label" for="reason">Ghi chú lý do *</label><input class="form-control" id="reason" name="reason" maxlength="500" required></div>
      <div class="col-12"><button class="btn btn-success">Lưu thay đổi</button></div>
    </div>
  </form>
  <section class="card card-body">
    <h2 class="h5">Lịch sử thay đổi tồn kho</h2>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Thời gian</th><th>Số cũ</th><th>Số mới</th><th>Người sửa</th><th>Lý do</th></tr></thead>
      <tbody>
      <?php foreach ($data['history'] as $entry): ?>
        <tr><td><?= e($entry['created_at']) ?></td><td><?= (int)$entry['old_quantity'] ?></td><td><?= (int)$entry['new_quantity'] ?></td><td><?= e((string)($entry['full_name'] ?? 'Tài khoản đã xóa')) ?></td><td><?= e($entry['reason']) ?></td></tr>
      <?php endforeach; ?>
      <?php if ($data['history'] === []): ?><tr><td colspan="5" class="text-center text-secondary">Chưa có lịch sử.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>
