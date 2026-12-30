<?php
$sellerName = (string)($_SESSION['user']['full_name'] ?? 'Người bán');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($sellerPageTitle ?? 'Kênh người bán') ?> - Đặc Sản Vĩnh Long</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/seller.css" rel="stylesheet">
</head>
<body class="seller-dashboard-page">
<nav class="navbar navbar-expand-lg navbar-dark seller-navbar">
  <div class="container">
    <a class="navbar-brand fw-bold" href="dashboard.php">Kênh người bán</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sellerNav" aria-controls="sellerNav" aria-expanded="false" aria-label="Mở menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="sellerNav">
      <div class="navbar-nav me-auto">
        <a class="nav-link" href="dashboard.php">Tổng quan</a>
        <a class="nav-link" href="products.php">Sản phẩm</a>
        <a class="nav-link" href="../index.php">Xem cửa hàng</a>
      </div>
      <span class="navbar-text me-3"><?= e($sellerName) ?></span>
      <a class="btn btn-outline-light btn-sm" href="../logout.php">Đăng xuất</a>
    </div>
  </div>
</nav>
<main class="container py-4">
