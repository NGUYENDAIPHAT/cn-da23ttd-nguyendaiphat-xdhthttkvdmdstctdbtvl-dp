<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

$pdo = db();
$stats = [
    'products' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE deleted_at IS NULL")->fetchColumn(),
    'customers' => (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name='customer'")->fetchColumn(),
    'orders' => (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='new'")->fetchColumn(),
    'revenue' => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='completed'")->fetchColumn(),
];
$lowStock = $pdo->query(
    'SELECT id,name,stock FROM products WHERE status=\'active\' AND deleted_at IS NULL AND stock<30 ORDER BY stock ASC LIMIT 8'
)->fetchAll();
$latestOrders = $pdo->query(
    'SELECT id,order_code,customer_name,total,status,created_at
     FROM orders ORDER BY created_at DESC LIMIT 8'
)->fetchAll();
require_once __DIR__ . '/../includes/order_tracking.php';

admin_layout_start('Tổng quan', 'dashboard');
?>
<section class="stat-grid">
  <article class="stat-card-admin"><span class="stat-icon"><i class="fa-solid fa-box"></i></span><small>Tổng sản phẩm</small><strong><?= $stats['products'] ?></strong></article>
  <article class="stat-card-admin"><span class="stat-icon"><i class="fa-solid fa-users"></i></span><small>Tài khoản khách hàng</small><strong><?= $stats['customers'] ?></strong></article>
  <article class="stat-card-admin"><span class="stat-icon"><i class="fa-solid fa-file-invoice"></i></span><small>Tổng đơn hàng</small><strong><?= $stats['orders'] ?></strong></article>
  <article class="stat-card-admin"><span class="stat-icon"><i class="fa-solid fa-bell"></i></span><small>Đơn chờ xử lý</small><strong><?= $stats['pending'] ?></strong></article>
</section>

<div class="row g-3">
  <div class="col-xl-8">
    <section class="admin-card">
      <div class="admin-card-header"><h2 class="h5 mb-0">Đơn hàng gần đây</h2><a class="btn btn-sm btn-outline-success" href="orders.php">Xem tất cả</a></div>
      <div class="table-responsive">
        <table class="table admin-table">
          <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày đặt</th></tr></thead>
          <tbody>
          <?php foreach ($latestOrders as $order): ?>
            <tr>
              <td><strong><?= e($order['order_code']) ?></strong></td>
              <td><?= e($order['customer_name']) ?></td>
              <td><?= money((float)$order['total']) ?></td>
              <td><?= e(order_tracking_status_label((string)$order['status'])) ?></td>
              <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$latestOrders): ?><tr><td colspan="5" class="text-center py-4">Chưa có đơn hàng.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
  <div class="col-xl-4">
    <section class="admin-card mb-3">
      <div class="admin-card-header"><h2 class="h5 mb-0">Doanh thu hoàn thành</h2></div>
      <div class="admin-card-body"><strong class="fs-4 text-success"><?= money($stats['revenue']) ?></strong></div>
    </section>
    <section class="admin-card">
      <div class="admin-card-header"><h2 class="h5 mb-0">Sản phẩm sắp hết hàng</h2></div>
      <div class="table-responsive">
        <table class="table admin-table">
          <thead><tr><th>Tên</th><th>Tồn kho</th></tr></thead>
          <tbody>
          <?php foreach ($lowStock as $product): ?>
            <tr><td><?= e($product['name']) ?></td><td><span class="badge text-bg-warning"><?= (int)$product['stock'] ?></span></td></tr>
          <?php endforeach; ?>
          <?php if (!$lowStock): ?><tr><td colspan="2" class="text-center">Không có sản phẩm sắp hết.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>
<?php admin_layout_end(); ?>
