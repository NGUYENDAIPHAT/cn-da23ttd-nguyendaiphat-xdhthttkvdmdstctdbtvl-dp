<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

$pdo = db();
$search = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$whereSql = '';
$params = [];
if ($search !== '') {
    $whereSql = 'WHERE i.invoice_code LIKE ? OR o.order_code LIKE ?';
    $params = ['%' . $search . '%', '%' . $search . '%'];
}

$countQuery = $pdo->prepare(
    "SELECT COUNT(*) FROM invoices i JOIN orders o ON o.id=i.order_id $whereSql"
);
$countQuery->execute($params);
$total = (int)$countQuery->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$invoiceQuery = $pdo->prepare(
    "SELECT i.invoice_code,i.issued_at,o.order_code,o.customer_name,o.total
     FROM invoices i
     JOIN orders o ON o.id=i.order_id
     $whereSql
     ORDER BY i.issued_at DESC
     LIMIT $perPage OFFSET $offset"
);
$invoiceQuery->execute($params);
$invoices = $invoiceQuery->fetchAll();

admin_layout_start('Quản lý hóa đơn', 'invoices');
?>
<section class="admin-card">
  <div class="admin-card-header"><h2 class="h5 mb-0">Hóa đơn đã phát hành</h2></div>
  <div class="admin-card-body">
    <form method="get" class="admin-toolbar mb-3">
      <div class="toolbar-search">
        <input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Tìm mã hóa đơn hoặc mã đơn hàng">
      </div>
      <button class="btn btn-success">Tìm kiếm</button>
      <?php if ($search !== ''): ?><a class="btn btn-outline-secondary" href="invoices.php">Xóa lọc</a><?php endif; ?>
    </form>
    <div class="table-responsive">
      <table class="table admin-table">
        <thead><tr><th>Mã hóa đơn</th><th>Mã đơn hàng</th><th>Khách hàng</th><th>Ngày phát hành</th><th>Tổng thanh toán</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $invoice): ?>
          <tr>
            <td><strong><?= e($invoice['invoice_code']) ?></strong></td>
            <td><?= e($invoice['order_code']) ?></td>
            <td><?= e($invoice['customer_name']) ?></td>
            <td><?= date('d/m/Y H:i', strtotime((string)$invoice['issued_at'])) ?></td>
            <td><?= money((float)$invoice['total']) ?></td>
            <td><a class="btn btn-sm btn-outline-success" href="../invoice.php?invoice=<?= rawurlencode($invoice['invoice_code']) ?>">Xem / In / Tải PDF</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$invoices): ?><tr><td colspan="6" class="text-center py-4">Chưa có hóa đơn phù hợp.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages > 1): ?>
      <nav aria-label="Phân trang hóa đơn">
        <ul class="pagination justify-content-center">
          <?php for ($index = 1; $index <= $pages; $index++): ?>
            <li class="page-item <?= $index === $page ? 'active' : '' ?>">
              <a class="page-link" href="?<?= http_build_query(['q'=>$search,'page'=>$index]) ?>"><?= $index ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    <?php endif; ?>
  </div>
</section>
<?php admin_layout_end(); ?>
