<?php
$pageTitle = 'Đăng ký người bán';
$sellerConfig = require __DIR__ . '/../../config/seller.php';
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> - Đặc Sản Vĩnh Long</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link href="../assets/css/seller.css" rel="stylesheet">
</head>
<body class="seller-auth-page">
<main class="container py-5">
  <div class="seller-auth-card seller-register-card">
    <a class="seller-back-link" href="../index.php">&larr; Về trang chủ</a>
    <h1 class="h3 mt-3">Đăng ký tài khoản doanh nghiệp</h1>
    <p class="text-secondary">Hồ sơ sẽ được quản trị viên xem xét trước khi bạn đăng sản phẩm.</p>

    <?php if ($result['error'] !== ''): ?>
      <div class="alert alert-danger" role="alert"><?= e($result['error']) ?></div>
    <?php endif; ?>
      <form method="post" enctype="multipart/form-data" id="sellerRegisterForm" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="business_name">Tên doanh nghiệp *</label>
            <input class="form-control" id="business_name" name="business_name" minlength="2" maxlength="180" required value="<?= e($result['values']['business_name']) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="tax_code">Mã số thuế *</label>
            <input class="form-control" id="tax_code" name="tax_code" inputmode="numeric" pattern="[0-9]{10}([0-9]{3})?" maxlength="13" required value="<?= e($result['values']['tax_code']) ?>">
            <div class="form-text">Gồm 10 hoặc 13 chữ số.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="business_license_number">Số giấy phép đăng ký kinh doanh *</label>
            <input class="form-control" id="business_license_number" name="business_license_number" minlength="1" maxlength="80" required value="<?= e($result['values']['business_license_number']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="representative_name">Người đại diện *</label>
            <input class="form-control" id="representative_name" name="representative_name" minlength="2" maxlength="150" required value="<?= e($result['values']['representative_name']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="phone">Số điện thoại *</label>
            <input class="form-control" id="phone" name="phone" type="tel" pattern="[0-9+().\-\s]{8,20}" maxlength="20" required value="<?= e($result['values']['phone']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="email">Email đăng nhập *</label>
            <input class="form-control" id="email" name="email" type="email" maxlength="150" autocomplete="email" required value="<?= e($result['values']['email']) ?>">
          </div>
          <div class="col-md-5">
            <label class="form-label" for="district">Huyện/thị xã/thành phố (địa giới cũ) *</label>
            <select class="form-select" id="district" name="district" required>
              <option value="">Chọn địa phương</option>
              <?php foreach ($sellerConfig['district_groups'] as $province => $districtOptions): ?>
                <optgroup label="<?= e($province) ?>">
                  <?php foreach ($districtOptions as $districtName => $districtValue): ?>
                    <option value="<?= e($districtValue) ?>" <?= $result['values']['district'] === $districtValue ? 'selected' : '' ?>><?= e($districtName) ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Gồm địa danh thuộc Vĩnh Long, Bến Tre và Trà Vinh trước sáp nhập.</div>
          </div>
          <div class="col-md-7">
            <label class="form-label" for="address">Địa chỉ chi tiết *</label>
            <input class="form-control" id="address" name="address" maxlength="255" required value="<?= e($result['values']['address']) ?>">
          </div>
          <div class="col-12">
            <label class="form-label" for="description">Mô tả cửa hàng</label>
            <textarea class="form-control" id="description" name="description" rows="3" maxlength="5000"><?= e($result['values']['description']) ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="logo">Logo cửa hàng</label>
            <input class="form-control" id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
            <div class="form-text">JPG hoặc PNG, tối đa 5 MB.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="license_file">Ảnh/PDF giấy phép kinh doanh *</label>
            <input class="form-control" id="license_file" name="license_file" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required>
            <div class="form-text">JPG, PNG hoặc PDF; tối đa 5 MB.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="password">Mật khẩu *</label>
            <input class="form-control" id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="password_confirmation">Xác nhận mật khẩu *</label>
            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
          </div>
        </div>
        <button class="btn btn-success w-100 mt-4" type="submit">Gửi hồ sơ đăng ký</button>
      </form>
      <p class="mt-3 mb-0 text-center">Đã có tài khoản? <a href="login.php">Đăng nhập người bán</a></p>
  </div>
</main>
<script>
(() => {
  const form = document.getElementById('sellerRegisterForm');
  if (!form) return;
  const maxBytes = <?= (int)$sellerConfig['max_upload_bytes'] ?>;
  const password = form.elements.password;
  const confirmation = form.elements.password_confirmation;
  const validateFiles = (input, allowedTypes, required) => {
    const file = input.files[0];
    input.setCustomValidity('');
    if (!file) {
      if (required) input.setCustomValidity('Vui lòng chọn tệp.');
      return;
    }
    if (file.size > maxBytes) input.setCustomValidity('Tệp tải lên không được vượt quá 5 MB.');
    else if (!allowedTypes.includes(file.type)) input.setCustomValidity('Định dạng tệp không được hỗ trợ.');
  };
  const validatePasswords = () => {
    confirmation.setCustomValidity(password.value === confirmation.value ? '' : 'Mật khẩu xác nhận không khớp.');
  };
  form.addEventListener('submit', event => {
    validateFiles(form.elements.logo, ['image/jpeg', 'image/png'], false);
    validateFiles(form.elements.license_file, ['image/jpeg', 'image/png', 'application/pdf'], true);
    validatePasswords();
    if (!form.checkValidity()) {
      event.preventDefault();
      event.stopPropagation();
      form.classList.add('was-validated');
    }
  });
  password.addEventListener('input', validatePasswords);
  confirmation.addEventListener('input', validatePasswords);
})();
</script>
</body>
</html>
