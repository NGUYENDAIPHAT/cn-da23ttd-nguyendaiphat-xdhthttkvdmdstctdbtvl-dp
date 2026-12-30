<?php
require_once __DIR__ . '/../../admin/layout.php';

$statusLabels = [
    'pending' => 'Chờ duyệt',
    'approved' => 'Đã duyệt',
    'rejected' => 'Từ chối',
    'suspended' => 'Đã khóa',
];
$detail = $pageData['detail'];
admin_layout_start('Hồ sơ người bán', 'sellers');
?>
<?php if ($pageData['saved']): ?>
  <div class="alert alert-success">Đã cập nhật trạng thái hồ sơ.</div>
<?php endif; ?>
<?php if ($pageData['error'] !== ''): ?>
  <div class="alert alert-danger"><?= e($pageData['error']) ?></div>
<?php endif; ?>

<?php if ($detail !== null): ?>
  <?php
  $licensePath = (string)$detail['license_file_path'];
  $licensePrefix = 'public/uploads/';
  $licenseName = str_starts_with($licensePath, $licensePrefix) ? basename($licensePath) : '';
  $licenseUrl = $licenseName !== '' ? '../public/uploads/' . rawurlencode($licenseName) : '';
  $licenseIsPdf = strtolower(pathinfo($licenseName, PATHINFO_EXTENSION)) === 'pdf';
  $logoPath = (string)($detail['logo_path'] ?? '');
  $logoName = str_starts_with($logoPath, $licensePrefix) ? basename($logoPath) : '';
  ?>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0"><?= e($detail['business_name']) ?></h2>
    <a class="btn btn-outline-secondary" href="sellers.php?status=<?= e($pageData['status_filter']) ?>">Quay lại danh sách</a>
  </div>
  <div class="card mb-4"><div class="card-body">
    <div class="row g-3">
      <div class="col-md-6"><strong>Trạng thái:</strong> <?= e($statusLabels[$detail['status']] ?? $detail['status']) ?></div>
      <div class="col-md-6"><strong>Mã số thuế:</strong> <?= e($detail['tax_code']) ?></div>
      <div class="col-md-6"><strong>Số giấy phép:</strong> <?= e($detail['business_license_number']) ?></div>
      <div class="col-md-6"><strong>Người đại diện:</strong> <?= e($detail['representative_name']) ?></div>
      <div class="col-md-6"><strong>Email:</strong> <?= e($detail['email']) ?></div>
      <div class="col-md-6"><strong>Điện thoại:</strong> <?= e($detail['phone']) ?></div>
      <div class="col-md-6"><strong>Địa phương:</strong> <?= e($detail['district']) ?></div>
      <div class="col-md-6"><strong>Địa chỉ:</strong> <?= e($detail['address']) ?></div>
      <div class="col-12"><strong>Mô tả:</strong><p class="mb-0"><?= nl2br(e((string)($detail['description'] ?? ''))) ?></p></div>
      <?php if ($detail['rejection_reason'] !== null && $detail['rejection_reason'] !== ''): ?>
        <div class="col-12"><strong>Lý do từ chối/khóa:</strong><p class="mb-0"><?= nl2br(e($detail['rejection_reason'])) ?></p></div>
      <?php endif; ?>
      <div class="col-md-6">
        <strong>Logo:</strong><br>
        <?php if ($logoName !== ''): ?>
          <img src="../public/uploads/<?= e(rawurlencode($logoName)) ?>" alt="Logo <?= e($detail['business_name']) ?>" class="img-thumbnail mt-2" style="max-width:180px">
        <?php else: ?>Chưa tải logo.<?php endif; ?>
      </div>
      <div class="col-md-6">
        <strong>Giấy phép kinh doanh:</strong><br>
        <?php if ($licenseUrl !== '' && $licenseIsPdf): ?>
          <a class="btn btn-outline-primary mt-2" href="<?= e($licenseUrl) ?>" target="_blank" rel="noopener">Mở PDF giấy phép</a>
        <?php elseif ($licenseUrl !== ''): ?>
          <a href="<?= e($licenseUrl) ?>" target="_blank" rel="noopener">
            <img src="<?= e($licenseUrl) ?>" alt="Giấy phép kinh doanh" class="img-thumbnail mt-2" style="max-width:360px">
          </a>
        <?php else: ?>Không có tệp giấy phép hợp lệ.<?php endif; ?>
      </div>
    </div>
  </div></div>

  <?php if (in_array($detail['status'], ['pending', 'approved', 'suspended'], true)): ?>
    <div class="card"><div class="card-body">
      <h3 class="h5">Thao tác hồ sơ</h3>
      <form method="post" class="row g-3">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="seller_id" value="<?= (int)$detail['id'] ?>">
        <?php if ($detail['status'] === 'pending'): ?>
          <div class="col-12"><label class="form-label" for="reason">Lý do từ chối (bắt buộc khi từ chối)</label><textarea class="form-control" id="reason" name="reason" rows="2" maxlength="2000"></textarea></div>
          <div class="col-12 d-flex gap-2">
            <button class="btn btn-success" name="action" value="approve">Duyệt doanh nghiệp</button>
            <button class="btn btn-danger" name="action" value="reject" onclick="return confirm('Từ chối hồ sơ này?')">Từ chối hồ sơ</button>
          </div>
        <?php elseif ($detail['status'] === 'approved'): ?>
          <div class="col-md-8"><label class="form-label" for="reason">Lý do khóa (không bắt buộc)</label><input class="form-control" id="reason" name="reason" maxlength="2000"></div>
          <div class="col-12"><button class="btn btn-warning" name="action" value="suspend" onclick="return confirm('Khóa tài khoản người bán này?')">Khóa tài khoản</button></div>
        <?php else: ?>
          <div class="col-12"><button class="btn btn-success" name="action" value="restore">Mở khóa và khôi phục</button></div>
        <?php endif; ?>
      </form>
    </div></div>
  <?php endif; ?>
<?php else: ?>
  <form method="get" class="row g-2 align-items-end mb-3">
    <div class="col-sm-5 col-md-3">
      <label class="form-label" for="status">Lọc theo trạng thái</label>
      <select class="form-select" id="status" name="status">
        <option value="">Tất cả</option>
        <?php foreach ($statusLabels as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $pageData['status_filter'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto"><button class="btn btn-primary">Lọc hồ sơ</button></div>
  </form>
  <div class="table-responsive">
    <table class="table table-striped align-middle">
      <thead><tr><th>Doanh nghiệp</th><th>Mã số thuế</th><th>Địa phương</th><th>Email/Điện thoại</th><th>Ngày đăng ký</th><th>Trạng thái</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pageData['sellers'] as $seller): ?>
        <tr>
          <td><?= e($seller['business_name']) ?></td>
          <td><?= e($seller['tax_code']) ?></td>
          <td><?= e($seller['district']) ?></td>
          <td><?= e($seller['email']) ?><br><small><?= e($seller['phone']) ?></small></td>
          <td><?= e($seller['created_at']) ?></td>
          <td><span class="badge text-bg-<?= $seller['status'] === 'approved' ? 'success' : ($seller['status'] === 'pending' ? 'warning' : 'secondary') ?>"><?= e($statusLabels[$seller['status']] ?? $seller['status']) ?></span></td>
          <td><a class="btn btn-sm btn-outline-primary" href="sellers.php?id=<?= (int)$seller['id'] ?>&amp;status=<?= e($pageData['status_filter']) ?>">Xem hồ sơ</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($pageData['sellers'] === []): ?>
        <tr><td colspan="7" class="text-center text-secondary">Không có hồ sơ phù hợp.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php admin_layout_end(); ?>
