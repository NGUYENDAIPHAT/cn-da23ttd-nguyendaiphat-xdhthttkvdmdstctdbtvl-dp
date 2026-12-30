<?php
$sellerPageTitle = 'Tổng quan người bán';
require __DIR__ . '/_header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div><h1 class="h3 mb-1">Tổng quan</h1><p class="text-secondary mb-0">Theo dõi tình hình sản phẩm và tồn kho.</p></div>
  <a class="btn btn-success" href="product-form.php"><i class="fa-solid fa-plus me-1"></i>Thêm sản phẩm</a>
</div>
<div class="row g-3">
  <div class="col-md-4"><div class="card seller-stat-card"><span>Tổng sản phẩm</span><strong><?= (int)$stats['product_count'] ?></strong></div></div>
  <div class="col-md-4"><div class="card seller-stat-card"><span>Sắp hết hàng (1–9)</span><strong><?= (int)$stats['low_stock_count'] ?></strong></div></div>
  <div class="col-md-4"><div class="card seller-stat-card"><span>Hết hàng</span><strong><?= (int)$stats['out_of_stock_count'] ?></strong></div></div>
</div>
<div class="card mt-4"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div><h2 class="h5 mb-1">Quản lý danh mục sản phẩm</h2><p class="text-secondary mb-0">Thêm, cập nhật thông tin, ảnh và số lượng tồn kho.</p></div>
  <a class="btn btn-outline-success" href="products.php">Mở danh sách sản phẩm</a>
</div></div>
<?php require __DIR__ . '/_footer.php'; ?>
