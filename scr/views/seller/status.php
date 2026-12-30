<?php
$statusMessages = [
    'pending' => ['warning', 'Hồ sơ đang chờ quản trị viên duyệt. Bạn chưa thể đăng sản phẩm.'],
    'rejected' => ['danger', 'Hồ sơ bị từ chối. Vui lòng xem lý do bên dưới và liên hệ quản trị viên để được hướng dẫn.'],
    'suspended' => ['danger', 'Tài khoản người bán đang bị khóa. Vui lòng liên hệ quản trị viên.'],
];
$status = (string)($_SESSION['status'] ?? '');
$message = $statusMessages[$status] ?? ['secondary', 'Trạng thái tài khoản không hợp lệ.'];
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trạng thái hồ sơ người bán</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/seller.css" rel="stylesheet">
</head>
<body class="seller-auth-page">
<main class="container py-5">
  <section class="seller-auth-card">
    <h1 class="h3">Trạng thái hồ sơ doanh nghiệp</h1>
    <p>Xin chào <?= e((string)($_SESSION['user']['full_name'] ?? '')) ?>.</p>
    <div class="alert alert-<?= e($message[0]) ?>"><?= e($message[1]) ?></div>
    <?php if ($status === 'rejected' && trim((string)($_SESSION['rejection_reason'] ?? '')) !== ''): ?>
      <p><strong>Lý do từ chối:</strong> <?= e((string)$_SESSION['rejection_reason']) ?></p>
    <?php endif; ?>
    <div class="d-flex gap-2">
      <?php if ($status === 'approved'): ?>
        <a class="btn btn-success" href="dashboard.php">Vào trang quản lý</a>
      <?php endif; ?>
      <a class="btn btn-outline-secondary" href="../logout.php">Đăng xuất</a>
    </div>
  </section>
</main>
</body>
</html>
