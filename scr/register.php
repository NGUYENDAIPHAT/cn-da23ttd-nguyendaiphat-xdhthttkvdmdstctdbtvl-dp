<?php
$base_url = '.';
$page_title = 'Đăng ký';
$error = '';
require __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/promotions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $dateOfBirth = trim((string)($_POST['date_of_birth'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (!verify_csrf()) {
        $error = 'Phiên làm việc không hợp lệ.';
    } elseif (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Vui lòng nhập thông tin hợp lệ và mật khẩu ít nhất 6 ký tự.';
    } elseif (!is_valid_date_of_birth($dateOfBirth)) {
        $error = 'Ngày sinh không hợp lệ hoặc không thể ở trong tương lai.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        try {
            $statement = db()->prepare(
                "INSERT INTO users(role_id,full_name,email,phone,date_of_birth,password_hash,is_active)
                 SELECT id,?,?,?,?,?,1 FROM roles WHERE name='customer'"
            );
            $statement->execute([
                $name,
                $email,
                $phone,
                $dateOfBirth !== '' ? $dateOfBirth : null,
                password_hash($password, PASSWORD_DEFAULT),
            ]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Không tìm thấy vai trò khách hàng.');
            }
            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $exception) {
            $error = 'Email đã được sử dụng hoặc không thể tạo tài khoản.';
        } catch (RuntimeException $exception) {
            $error = 'Không thể tạo tài khoản do cấu hình vai trò.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<main class="section">
  <div class="container">
    <div class="mx-auto filter-box" style="max-width:520px">
      <h3 class="text-center">Tạo tài khoản</h3>
      <?php if ($error !== ''): ?><div class="alert alert-danger mt-3"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="mt-3" id="register-api-form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3"><label class="form-label" for="register-name">Họ tên</label><input id="register-name" class="form-control" name="full_name" value="<?= e((string)($_POST['full_name'] ?? '')) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="register-email">Email</label><input id="register-email" class="form-control" type="email" name="email" value="<?= e((string)($_POST['email'] ?? '')) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="register-phone">Số điện thoại</label><input id="register-phone" class="form-control" name="phone" value="<?= e((string)($_POST['phone'] ?? '')) ?>"></div>
        <div class="mb-3">
          <label class="form-label" for="register-date-of-birth">Ngày sinh (tùy chọn)</label>
          <input id="register-date-of-birth" class="form-control" type="date" name="date_of_birth" value="<?= e((string)($_POST['date_of_birth'] ?? '')) ?>" max="<?= date('Y-m-d') ?>">
          <div class="form-text">Dùng để tự động áp dụng voucher miễn phí vận chuyển vào ngày sinh nhật.</div>
        </div>
        <div class="mb-3"><label class="form-label" for="register-password">Mật khẩu</label><input id="register-password" class="form-control" type="password" name="password" required></div>
        <div class="mb-3"><label class="form-label" for="register-confirm-password">Nhập lại mật khẩu</label><input id="register-confirm-password" class="form-control" type="password" name="confirm_password" required></div>
        <button class="btn btn-green w-100" type="submit">Đăng ký</button>
        <p class="text-center mt-3">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
      </form>
    </div>
  </div>
</main>
<script>
document.getElementById('register-api-form')?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const form = event.currentTarget;
  const csrfResponse = await fetch('api/csrf.php', { headers: { Accept: 'application/json' } });
  const csrf = await csrfResponse.json();
  const payload = Object.fromEntries(new FormData(form).entries());
  payload.csrf = csrf.csrf_token || payload.csrf;
  const response = await fetch('api/register.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': payload.csrf },
    body: JSON.stringify(payload)
  });
  const data = await response.json();
  if (data.success) {
    window.location.href = 'login.php?registered=1';
  } else {
    alert(data.message || 'Không thể đăng ký tài khoản.');
  }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
