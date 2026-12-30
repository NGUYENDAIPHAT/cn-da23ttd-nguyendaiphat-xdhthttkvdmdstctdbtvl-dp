<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if (!is_admin()) {
    header('Location: ../login.php');
    exit;
}

function admin_layout_start(string $title, string $activePage): void
{
    $fullName = (string)($_SESSION['user']['full_name'] ?? 'Quản trị viên');
    ?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> - Quản trị</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=11" rel="stylesheet">
  <link href="../assets/css/admin.css?v=2" rel="stylesheet">
</head>
<body class="admin-page">
<div class="admin-shell">
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-brand">
      <span class="admin-brand-icon"><i class="fa-solid fa-seedling"></i></span>
      <div><strong>ĐẶC SẢN</strong><small>VĨNH LONG</small></div>
    </div>
    <nav class="admin-nav" aria-label="Điều hướng quản trị">
      <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
        <i class="fa-solid fa-chart-pie"></i><span>Tổng quan</span>
      </a>
      <a class="<?= $activePage === 'products' ? 'active' : '' ?>" href="products.php">
        <i class="fa-solid fa-box-open"></i><span>Quản lý sản phẩm</span>
      </a>
      <a class="<?= $activePage === 'sellers' ? 'active' : '' ?>" href="sellers.php">
        <i class="fa-solid fa-store"></i><span>Hồ sơ người bán</span>
      </a>
      <a class="<?= $activePage === 'customers' ? 'active' : '' ?>" href="customers.php">
        <i class="fa-solid fa-users"></i><span>Tài khoản người dùng</span>
      </a>
      <a class="<?= $activePage === 'orders' ? 'active' : '' ?>" href="orders.php">
        <i class="fa-solid fa-receipt"></i><span>Quản lý đơn hàng</span>
      </a>
      <a class="<?= $activePage === 'invoices' ? 'active' : '' ?>" href="invoices.php">
        <i class="fa-solid fa-file-invoice-dollar"></i><span>Quản lý hóa đơn</span>
      </a>
    </nav>
    <a class="admin-logout" href="../logout.php">
      <i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span>
    </a>
  </aside>
  <main class="admin-content">
    <header class="admin-header">
      <button class="admin-menu-toggle" type="button" data-admin-menu aria-label="Mở menu">
        <i class="fa-solid fa-bars"></i>
      </button>
      <div>
        <span class="admin-header-label">Khu vực quản trị</span>
        <h1><?= e($title) ?></h1>
      </div>
      <div class="admin-user">
        <span class="admin-avatar"><?= e(mb_strtoupper(mb_substr($fullName, 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
        <div><strong><?= e($fullName) ?></strong><small>Quản trị viên</small></div>
      </div>
    </header>
    <div class="admin-main">
    <?php
}

function admin_layout_end(): void
{
    ?>
    </div>
  </main>
</div>
<div id="adminToast" class="admin-toast" aria-live="polite"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelector('[data-admin-menu]')?.addEventListener('click', () => {
  document.getElementById('adminSidebar')?.classList.toggle('open');
});
</script>
</body>
</html>
    <?php
}
