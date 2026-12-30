<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$error = '';
$success = '';
$allowed = !empty($_SESSION['password_reset_verified'])
    && (int)($_SESSION['password_reset_user_id'] ?? 0) > 0
    && (int)($_SESSION['password_reset_otp_id'] ?? 0) > 0;

if (!$allowed) {
    header('Location: forgot-password.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Phiên làm việc không hợp lệ.';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (strlen($password)<12) {
            $error = 'Mật khẩu mới phải có ít nhất 12 ký tự.';
        } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
            || !preg_match('/\d/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
            $error = 'Mật khẩu phải gồm chữ hoa, chữ thường, số và ký tự đặc biệt.';
        } elseif (!hash_equals($password, $confirm)) {
            $error = 'Hai ô mật khẩu không khớp.';
        } else {
            $pdo = db();
            $otpId = (int)$_SESSION['password_reset_otp_id'];
            $otpStmt = $pdo->prepare(
                'SELECT id,user_id,verified_at,used_at,expires_at
                 FROM password_reset_otps WHERE id=? LIMIT 1'
            );
            $otpStmt->execute([$otpId]);
            $otp = $otpStmt->fetch();
            if (!$otp || (int)$otp['user_id'] !== (int)$_SESSION['password_reset_user_id']
                || empty($otp['verified_at']) || !empty($otp['used_at'])
                || strtotime((string)$otp['expires_at']) < time()) {
                $error = 'Phiên khôi phục mật khẩu không hợp lệ hoặc đã hết hạn.';
            } else {
                $pdo->beginTransaction();
                $update = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
                $update->execute([password_hash($password,PASSWORD_DEFAULT),(int)$_SESSION['password_reset_user_id']]);
                $use = $pdo->prepare('UPDATE password_reset_otps SET used_at=NOW() WHERE id=?');
                $use->execute([$otpId]);
                $pdo->commit();

                unset($_SESSION['password_reset_verified'],$_SESSION['password_reset_user_id'],$_SESSION['password_reset_phone'],$_SESSION['password_reset_otp_id']);
                $success = 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.';
            }
        }
    }
}

$base_url = '.';
$page_title = 'Đặt lại mật khẩu';
require __DIR__ . '/includes/header.php';
?>
<main class="section">
  <div class="container">
    <div class="mx-auto filter-box" style="max-width:520px">
      <h3 class="text-center">Đặt lại mật khẩu</h3>
      <?php if ($error): ?><div class="alert alert-danger mt-3"><?= e($error) ?></div><?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success mt-3"><?= e($success) ?></div>
        <a class="btn btn-green w-100" href="login.php">Quay lại đăng nhập</a>
      <?php elseif ($allowed): ?>
        <form method="post" class="mt-3">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <div class="mb-3"><label class="form-label" for="password">Mật khẩu mới</label><input id="password" class="form-control" type="password" name="password" minlength="12" autocomplete="new-password" required></div>
          <div class="mb-3"><label class="form-label" for="confirm-password">Nhập lại mật khẩu mới</label><input id="confirm-password" class="form-control" type="password" name="confirm_password" minlength="12" autocomplete="new-password" required></div>
          <button class="btn btn-green w-100">Đặt lại mật khẩu</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
