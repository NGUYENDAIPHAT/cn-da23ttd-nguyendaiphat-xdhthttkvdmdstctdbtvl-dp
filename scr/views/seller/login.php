<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập người bán - Đặc Sản Vĩnh Long</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link href="../assets/css/seller.css" rel="stylesheet">
</head>
<body class="seller-auth-page">
<main class="container py-5">
  <div class="seller-auth-card">
    <a class="seller-back-link" href="../index.php">&larr; Về trang chủ</a>
    <h1 class="h3 mt-3">Đăng nhập người bán</h1>
    <?php if ($result['error'] !== ''): ?>
      <div class="alert alert-danger" role="alert"><?= e($result['error']) ?></div>
    <?php endif; ?>
    <?php if ($result['registered']): ?>
      <div class="alert alert-success">Đăng ký thành công. Tài khoản đang chờ quản trị viên duyệt.</div>
    <?php endif; ?>
    <form method="post" class="mt-3">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" id="email" name="email" type="email" autocomplete="username" required value="<?= e($result['email']) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Mật khẩu</label>
        <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
      </div>
      <button class="btn btn-success w-100" type="submit">Đăng nhập</button>
    </form>
    <p class="mt-3 mb-0 text-center">Chưa có tài khoản? <a href="register.php">Đăng ký doanh nghiệp</a></p>
  </div>
</main>
</body>
</html>
