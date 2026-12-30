<?php
$base_url = '.';
$page_title = 'Tài khoản';
require __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/order_tracking.php';
require_once __DIR__ . '/includes/promotions.php';

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user']['id'];
$profileError = '';
$profileSuccess = '';
$birthdayQuery = db()->prepare('SELECT date_of_birth FROM users WHERE id=? LIMIT 1');
$birthdayQuery->execute([$userId]);
$dateOfBirth = (string)($birthdayQuery->fetchColumn() ?: '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_birthday') {
    $dateOfBirth = trim((string)($_POST['date_of_birth'] ?? ''));
    if (!verify_csrf()) {
        $profileError = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } elseif (!is_valid_date_of_birth($dateOfBirth)) {
        $profileError = 'Ngày sinh không hợp lệ hoặc không thể ở trong tương lai.';
    } else {
        $updateBirthday = db()->prepare('UPDATE users SET date_of_birth=? WHERE id=?');
        $updateBirthday->execute([$dateOfBirth !== '' ? $dateOfBirth : null, $userId]);
        $profileSuccess = 'Đã cập nhật ngày sinh.';
    }
}

$user = $_SESSION['user'];
$ordersQuery = db()->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC');
$ordersQuery->execute([$userId]);
$orders = $ordersQuery->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<main class="section">
  <div class="container">
    <h2>Tài khoản của <?= e($user['full_name']) ?></h2>
    <div class="row g-4 mt-2">
      <aside class="col-md-3">
        <div class="filter-box">
          <a class="d-block mb-2" href="account.php">Lịch sử mua hàng</a>
          <a class="d-block mb-2" href="wishlist.php">Sản phẩm yêu thích</a>
          <a class="d-block" href="logout.php">Đăng xuất</a>
        </div>
      </aside>
      <div class="col-md-9">
        <div class="filter-box mb-4">
          <h5>Voucher sinh nhật</h5>
          <p class="text-muted">Ngày sinh tùy chọn, chỉ dùng để kích hoạt ưu đãi miễn phí vận chuyển vào ngày sinh nhật.</p>
          <?php if ($profileError !== ''): ?><div class="alert alert-danger"><?= e($profileError) ?></div><?php endif; ?>
          <?php if ($profileSuccess !== ''): ?><div class="alert alert-success"><?= e($profileSuccess) ?></div><?php endif; ?>
          <form method="post" class="row g-3 align-items-end">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_birthday">
            <div class="col-md-7">
              <label class="form-label" for="account-date-of-birth">Ngày sinh</label>
              <input class="form-control" type="date" id="account-date-of-birth" name="date_of_birth" value="<?= e($dateOfBirth) ?>" max="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-5">
              <button class="btn btn-green" type="submit">Lưu ngày sinh</button>
            </div>
          </form>
        </div>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Mã đơn</th><th>Ngày</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($orders as $order): ?>
                <tr>
                  <td><a href="order-detail.php?code=<?= rawurlencode($order['order_code']) ?>"><strong><?= e($order['order_code']) ?></strong></a></td>
                  <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                  <td><?= money((float)$order['total']) ?></td>
                  <td><?= e(order_tracking_status_label((string)$order['status'])) ?></td>
                  <td><a class="btn btn-sm btn-outline-success" href="track-order.php?code=<?= rawurlencode($order['order_code']) ?>">Theo dõi</a></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$orders): ?><tr><td colspan="5" class="text-center">Chưa có đơn hàng.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
