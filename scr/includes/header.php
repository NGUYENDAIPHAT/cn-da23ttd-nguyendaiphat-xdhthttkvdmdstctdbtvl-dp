<?php
require_once __DIR__ . '/functions.php';
sync_cart_from_database();
$allCategories = db()->query('SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order')->fetchAll();
$categories = [];
$categoryChildren = [];
$categoriesById = [];
foreach ($allCategories as $category) {
  $categoryId = (int)$category['id'];
  $categoriesById[$categoryId] = $category;
  if ($category['parent_id'] === null) {
    $categories[] = $category;
  } else {
    $categoryChildren[(int)$category['parent_id']][] = $category;
  }
}
$currentPage = basename((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? ''));
$currentCategoryId = (int)($_GET['category'] ?? ($p['category_id'] ?? 0));
$activeRootCategoryId = $currentCategoryId;
while (isset($categoriesById[$activeRootCategoryId]) && !empty($categoriesById[$activeRootCategoryId]['parent_id'])) {
  $activeRootCategoryId = (int)$categoriesById[$activeRootCategoryId]['parent_id'];
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? 'Đặc Sản Vĩnh Long') ?></title>
  <meta name="description" content="<?= e($page_description ?? 'Nông sản và đặc sản Vĩnh Long chất lượng cao') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="<?= e($base_url ?? '.') ?>/assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="site-header">
<div class="topbar">
  <div class="container d-flex justify-content-between">
    <span><i class="fa-solid fa-location-dot me-1"></i> Hàng Việt Nam chất lượng cao</span>
    <span><i class="fa-solid fa-phone me-1"></i> Hotline: <a href="tel:0397923776">0397923776</a></span>
  </div>
</div>
<header class="main-header">
  <div class="container header-main-row">
    <a class="brand flex-shrink-0" href="<?= e($base_url ?? '.') ?>/index.php">
      <span class="brand-mark"><i class="fa-solid fa-seedling"></i></span>
      <span class="brand-text"><strong>ĐẶC SẢN</strong><small>VĨNH LONG</small></span>
    </a>
    <div class="header-search-wrap">
      <form class="search header-search" action="<?= e($base_url ?? '.') ?>/products.php" method="get" role="search"
            data-suggestions-url="<?= e(($base_url ?? '.') . '/api/search-suggestions.php') ?>"
            data-base-url="<?= e($base_url ?? '.') ?>">
        <label class="visually-hidden" for="header-search-input">Tìm kiếm sản phẩm</label>
        <input id="header-search-input" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Tìm đặc sản, trái cây, bánh kẹo..."
               autocomplete="off" aria-autocomplete="list" aria-controls="header-search-suggestions" aria-expanded="false">
        <button type="submit" aria-label="Tìm kiếm"><i class="fa-solid fa-magnifying-glass"></i><span>Tìm kiếm</span></button>
      </form>
      <div class="search-suggestions" id="header-search-suggestions" role="listbox" aria-label="Gợi ý sản phẩm" aria-live="polite" hidden></div>
    </div>
    <div class="header-actions">
      <?php if (!empty($_SESSION['user'])): ?>
        <a class="header-action-link" href="<?= e($base_url ?? '.') ?>/account.php" title="Tài khoản"><i class="fa-regular fa-user"></i><span><small>Tài khoản</small><strong><?= e($_SESSION['user']['full_name']) ?></strong></span></a>
      <?php else: ?>
        <a class="header-action-link" href="<?= e($base_url ?? '.') ?>/login.php" title="Tài khoản"><i class="fa-regular fa-user"></i><span><small>Xin chào</small><strong>Tài khoản</strong></span></a>
      <?php endif; ?>
      <a class="header-action-link cart-link" href="<?= e($base_url ?? '.') ?>/cart.php" title="Giỏ hàng"><i class="fa-solid fa-cart-shopping"></i><b><?= cart_count() ?></b><span><small>Giỏ hàng</small><strong><?= money(cart_total()) ?></strong></span></a>
    </div>
  </div>
  <nav class="navbar-main">
    <div class="container nav-shell">
      <button class="mobile-toggle" type="button" aria-expanded="false" aria-controls="main-navigation"><i class="fa-solid fa-bars"></i><span>Danh mục</span></button>
      <a class="mobile-brand" href="<?= e($base_url ?? '.') ?>/index.php" aria-label="Đặc Sản Vĩnh Long"><i class="fa-solid fa-seedling"></i></a>
      <a class="mobile-cart" href="<?= e($base_url ?? '.') ?>/cart.php" aria-label="Giỏ hàng"><i class="fa-solid fa-cart-shopping"></i><b><?= cart_count() ?></b></a>
      <div class="nav-links" id="main-navigation">
        <a class="<?= $currentPage === 'index.php' ? 'is-active' : '' ?>" href="<?= e($base_url ?? '.') ?>/index.php" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>Trang chủ</a>
        <div class="nav-dropdown category-dropdown">
          <button class="nav-dropdown-toggle <?= $currentCategoryId ? 'is-active' : '' ?>" type="button" aria-expanded="false">
            <i class="fa-solid fa-list-ul" aria-hidden="true"></i>
            <span>Danh mục sản phẩm</span>
            <i class="fa-solid fa-chevron-down dropdown-chevron" aria-hidden="true"></i>
          </button>
          <div class="nav-dropdown-menu category-menu">
            <?php foreach ($categories as $category):
              $categoryId = (int)$category['id'];
              $childActive = $currentCategoryId === $categoryId;
            ?>
              <a class="nav-dropdown-link <?= $childActive ? 'is-active' : '' ?>" href="<?= e($base_url ?? '.') ?>/products.php?category=<?= $categoryId ?>" <?= $childActive ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-leaf" aria-hidden="true"></i>
                <span><?= e($category['name']) ?></span>
                <i class="fa-solid fa-angle-right menu-arrow" aria-hidden="true"></i>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <a class="<?= $currentPage === 'products.php' && !$currentCategoryId ? 'is-active' : '' ?>" href="<?= e($base_url ?? '.') ?>/products.php">Tất cả sản phẩm</a>
        <a class="<?= in_array($currentPage, ['news.php', 'news-detail.php'], true) ? 'is-active' : '' ?>" href="<?= e($base_url ?? '.') ?>/news.php" <?= in_array($currentPage, ['news.php', 'news-detail.php'], true) ? 'aria-current="page"' : '' ?>>Tin tức</a>
        <?php $sellerPortalUrl = ($_SESSION['role'] ?? null) === 'seller'
          ? ((($_SESSION['status'] ?? null) === 'approved') ? '/seller/dashboard.php' : '/seller/index.php')
          : '/seller/login.php'; ?>
        <a href="<?= e($base_url ?? '.') . $sellerPortalUrl ?>">Kênh người bán</a>
      </div>
    </div>
  </nav>
</header>
</div>
  <div class="site-header-spacer" aria-hidden="true"></div>
