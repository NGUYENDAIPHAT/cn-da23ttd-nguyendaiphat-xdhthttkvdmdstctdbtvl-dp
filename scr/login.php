<?php
$base_url = '.';
$page_title = 'Đăng nhập';
$error = '';
require __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Phiên làm việc không hợp lệ.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if ($email === 'admin') {
            $email = 'admin@dacsanvinhlong.vn';
        }
        $password = (string)($_POST['password'] ?? '');
        $stmt = db()->prepare(
            'SELECT u.id,u.role_id,u.full_name,u.email,u.password_hash,r.name AS role
             FROM users u
             JOIN roles r ON r.id=u.role_id
             WHERE u.email=? AND u.is_active=1
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash']) && $user['role'] === 'seller') {
            $error = 'Tài khoản người bán vui lòng đăng nhập tại trang Kênh người bán.';
        } elseif ($user && password_verify($password, $user['password_hash'])) {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $rehash = db()->prepare('UPDATE users SET password_hash=? WHERE id=?');
                $rehash->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            session_regenerate_id(true);
            unset($user['password_hash']);
            $_SESSION['user'] = $user;
            sync_cart_from_database();
            $redirect = $_GET['redirect'] ?? '';
            if ($user['role'] === 'admin') {
                header('Location: admin/index.php');
                exit;
            }
            if (in_array($redirect, ['cart.php','checkout.php','products.php','account.php'], true)) {
                header('Location: ' . $redirect);
                exit;
            }
            header('Location: account.php');
            exit;
        } else {
            $error = 'Email hoặc mật khẩu không đúng.';
        }
    }
}
require __DIR__.'/includes/header.php';
?>
<main class="section"><div class="container"><div class="mx-auto filter-box" style="max-width:460px"><h3 class="text-center">Đăng nhập</h3><?php if(!empty($_GET['registered'])):?><div class="alert alert-success mt-3">Đăng ký thành công. Hãy đăng nhập.</div><?php endif;?><?php if($error):?><div class="alert alert-danger mt-3"><?= e($error) ?></div><?php endif;?><form method="post" class="mt-3" id="login-api-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><div class="mb-3"><label class="form-label">Email hoặc tên đăng nhập</label><input class="form-control" name="email" required autocomplete="username"></div><div class="mb-3"><label class="form-label">Mật khẩu</label><input class="form-control" type="password" name="password" required autocomplete="current-password"></div><div class="d-flex justify-content-end mb-3"><a href="forgot-password.php">Quên mật khẩu?</a></div><button class="btn btn-green w-100">Đăng nhập</button><p class="text-center mt-3">Chưa có tài khoản? <a href="register.php">Đăng ký</a></p></form><hr><p class="text-center mb-0">Bạn là doanh nghiệp? <a href="seller/login.php">Đăng nhập kênh người bán</a> · <a href="seller/register.php">Đăng ký doanh nghiệp</a></p></div></div></main>
<script>
document.getElementById('login-api-form')?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const form = event.currentTarget;
  const csrfResponse = await fetch('api/csrf.php', { headers: { Accept: 'application/json' } });
  const csrf = await csrfResponse.json();
  const payload = Object.fromEntries(new FormData(form).entries());
  payload.action = 'login';
  payload.csrf = csrf.csrf_token || payload.csrf;
  const response = await fetch('api/auth.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': payload.csrf },
    body: JSON.stringify(payload)
  });
  const data = await response.json();
  if (!data.success) {
    alert(data.message || 'Đăng nhập thất bại.');
    return;
  }
  if (data.data.role === 'admin') {
    window.location.href = 'admin/index.php';
  } else {
    const redirect = new URLSearchParams(window.location.search).get('redirect');
    window.location.href = ['cart.php', 'checkout.php', 'products.php', 'account.php'].includes(redirect) ? redirect : 'account.php';
  }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
