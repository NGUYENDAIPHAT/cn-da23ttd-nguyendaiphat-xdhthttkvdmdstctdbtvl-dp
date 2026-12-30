<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

$pdo = db();
$error = '';
$success = (string)($_SESSION['admin_flash'] ?? '');
unset($_SESSION['admin_flash']);
$primaryAdminEmail = 'admin@dacsanvinhlong.vn';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $name = trim((string)($_POST['full_name'] ?? ''));
                $email = strtolower(trim((string)($_POST['email'] ?? '')));
                $phone = trim((string)($_POST['phone'] ?? ''));
                $address = trim((string)($_POST['address'] ?? ''));
                $password = (string)($_POST['password'] ?? '');
                $roleName = (string)($_POST['role'] ?? 'customer');
                $isActive = (int)($_POST['is_active'] ?? 1) === 1 ? 1 : 0;

                if (mb_strlen($name)<2 || mb_strlen($name)>100 ||
                    !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($address)>255 ||
                    mb_strlen($phone)>20) {
                    throw new InvalidArgumentException('Thông tin tài khoản không hợp lệ.');
                }
                if (!in_array($roleName,['admin','customer'],true)) {
                    throw new InvalidArgumentException('Vai trò không hợp lệ.');
                }
                if (($id===0 && mb_strlen($password)<12) || ($password!=='' && mb_strlen($password)<12)) {
                    throw new InvalidArgumentException('Mật khẩu phải có ít nhất 12 ký tự.');
                }

                $pdo->beginTransaction();
                $role = $pdo->prepare('SELECT id FROM roles WHERE name=? LIMIT 1');
                $role->execute([$roleName]);
                $roleId = $role->fetchColumn();
                if (!$roleId) throw new InvalidArgumentException('Vai trò không tồn tại.');

                if ($id>0) {
                    $current = $pdo->prepare(
                        'SELECT u.id,u.email,u.role_id,u.is_active,r.name role
                         FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? FOR UPDATE'
                    );
                    $current->execute([$id]);
                    $record = $current->fetch();
                    if (!$record) throw new InvalidArgumentException('Không tìm thấy tài khoản.');

                    $isPrimaryAdmin = strtolower((string)$record['email']) === $primaryAdminEmail;
                    if ($isPrimaryAdmin) {
                        $roleId = (int)$record['role_id'];
                        $isActive = 1;
                        $email = (string)$record['email'];
                    }
                    if ($id === (int)($_SESSION['user']['id'] ?? 0)) {
                        $roleId = (int)$record['role_id'];
                        $isActive = (int)$record['is_active'];
                    }

                    if ($record['role']==='admin' && (int)$record['is_active']===1 &&
                        ((int)$roleId!=(int)$record['role_id'] || $isActive!==1)) {
                        $activeAdmins = $pdo->query(
                            "SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id
                             WHERE r.name='admin' AND u.is_active=1 FOR UPDATE"
                        )->fetchAll();
                        if (count($activeAdmins)<=1) {
                            throw new InvalidArgumentException('Không thể khóa hoặc hạ quyền quản trị viên cuối cùng.');
                        }
                    }

                    if ($password !== '') {
                        $update = $pdo->prepare(
                            'UPDATE users SET full_name=?,email=?,phone=?,address=?,role_id=?,is_active=?,password_hash=? WHERE id=?'
                        );
                        $update->execute([$name,$email,$phone,$address,(int)$roleId,$isActive,password_hash($password,PASSWORD_DEFAULT),$id]);
                    } else {
                        $update = $pdo->prepare(
                            'UPDATE users SET full_name=?,email=?,phone=?,address=?,role_id=?,is_active=? WHERE id=?'
                        );
                        $update->execute([$name,$email,$phone,$address,(int)$roleId,$isActive,$id]);
                    }
                    $success = 'Đã cập nhật tài khoản.';
                } else {
                    $insert = $pdo->prepare(
                        'INSERT INTO users(role_id,full_name,email,phone,address,password_hash,is_active)
                         VALUES(?,?,?,?,?,?,?)'
                    );
                    $insert->execute([(int)$roleId,$name,$email,$phone,$address,password_hash($password,PASSWORD_DEFAULT),$isActive]);
                    $success = 'Đã tạo tài khoản.';
                }
                $pdo->commit();
                $_SESSION['admin_flash'] = $success;
                header('Location: customers.php');
                exit;
            }

            if ($action === 'toggle') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id<1) throw new InvalidArgumentException('Tài khoản không hợp lệ.');
                $target = $pdo->prepare(
                    'SELECT u.id,u.email,u.is_active,r.name role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?'
                );
                $target->execute([$id]);
                $record = $target->fetch();
                if (!$record) throw new InvalidArgumentException('Không tìm thấy tài khoản.');
                if ($record['role'] === 'seller') {
                    throw new InvalidArgumentException('Hãy quản lý trạng thái doanh nghiệp trong mục Hồ sơ người bán.');
                }
                if ($id === (int)($_SESSION['user']['id'] ?? 0)) {
                    throw new InvalidArgumentException('Không thể khóa tài khoản đang đăng nhập.');
                }
                if (strtolower((string)$record['email']) === $primaryAdminEmail) {
                    throw new InvalidArgumentException('Không thể khóa tài khoản quản trị chính.');
                }
                $pdo->prepare('UPDATE users SET is_active=IF(is_active=1,0,1) WHERE id=?')->execute([$id]);
                $success = 'Đã cập nhật trạng thái tài khoản.';
                $_SESSION['admin_flash'] = $success;
                header('Location: customers.php');
                exit;
            }

            if ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id<1) throw new InvalidArgumentException('Tài khoản không hợp lệ.');
                if ($id === (int)($_SESSION['user']['id'] ?? 0)) {
                    throw new InvalidArgumentException('Không thể xóa tài khoản đang đăng nhập.');
                }
                $target = $pdo->prepare(
                    'SELECT u.id,u.email,r.name role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? FOR UPDATE'
                );
                $target->execute([$id]);
                $record = $target->fetch();
                if (!$record) throw new InvalidArgumentException('Không tìm thấy tài khoản.');
                if ($record['role'] === 'seller') {
                    throw new InvalidArgumentException('Không thể xóa tài khoản có hồ sơ người bán; hãy khóa doanh nghiệp trong mục Hồ sơ người bán.');
                }
                if (strtolower((string)$record['email']) === $primaryAdminEmail) {
                    throw new InvalidArgumentException('Không thể xóa tài khoản quản trị chính.');
                }
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE orders SET user_id=NULL WHERE user_id=?')->execute([$id]);
                $pdo->prepare('UPDATE reviews SET user_id=NULL WHERE user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
                $pdo->commit();
                $success = 'Đã xóa tài khoản; đơn hàng và đánh giá được giữ lại.';
                $_SESSION['admin_flash'] = $success;
                header('Location: customers.php');
                exit;
            }
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin account error: ' . $exception->getMessage());
            $error = 'Không thể lưu thao tác. Email có thể đã được sử dụng.';
        } catch (InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        }
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$page = max(1,(int)($_GET['page'] ?? 1));
$perPage = 12;
$params = [];
$where = "WHERE r.name IN ('admin','customer')";
if ($search !== '') {
    $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
    $params = ['%' . $search . '%','%' . $search . '%'];
}
$count = $pdo->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id $where");
$count->execute($params);
$total = (int)$count->fetchColumn();
$pages = max(1,(int)ceil($total/$perPage));
$page = min($page,$pages);
$offset = ($page-1)*$perPage;
$usersQuery = $pdo->prepare(
    "SELECT u.id,u.full_name,u.email,u.phone,u.address,u.role_id,u.is_active,u.created_at,r.name role
     FROM users u JOIN roles r ON r.id=u.role_id $where
     ORDER BY u.id DESC LIMIT $perPage OFFSET $offset"
);
$usersQuery->execute($params);
$users = $usersQuery->fetchAll();
$roles = $pdo->query("SELECT id,name FROM roles WHERE name IN ('admin','customer') ORDER BY id")->fetchAll();

$editing = null;
if (!empty($_GET['edit'])) {
    $edit = $pdo->prepare(
        'SELECT u.id,u.full_name,u.email,u.phone,u.address,u.role_id,u.is_active,r.name role
         FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND r.name IN (\'admin\',\'customer\')'
    );
    $edit->execute([(int)$_GET['edit']]);
    $editing = $edit->fetch() ?: null;
}
$selfEditing = $editing && (int)$editing['id'] === (int)($_SESSION['user']['id'] ?? 0);
$editingPrimary = $editing && strtolower((string)$editing['email']) === $primaryAdminEmail;

admin_layout_start('Quản lý tài khoản', 'customers');
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-xl-4">
    <section class="admin-card">
      <div class="admin-card-header"><h2 class="h5 mb-0"><?= $editing?'Chỉnh sửa tài khoản':'Thêm tài khoản' ?></h2></div>
      <div class="admin-card-body">
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Họ tên</label><input class="form-control" name="full_name" required minlength="2" maxlength="100" value="<?= e((string)($editing['full_name'] ?? '')) ?>"></div>
          <div class="mb-2"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required maxlength="150" <?= $editingPrimary?'readonly':'' ?> value="<?= e((string)($editing['email'] ?? '')) ?>"></div>
          <div class="mb-2"><label class="form-label">Số điện thoại</label><input class="form-control" name="phone" maxlength="20" value="<?= e((string)($editing['phone'] ?? '')) ?>"></div>
          <div class="mb-2"><label class="form-label">Địa chỉ</label><input class="form-control" name="address" maxlength="255" value="<?= e((string)($editing['address'] ?? '')) ?>"></div>
          <div class="mb-2"><label class="form-label">Mật khẩu <?= $editing?'(để trống để giữ nguyên)':'(tối thiểu 12 ký tự)' ?></label><input class="form-control" type="password" name="password" <?= $editing?'':'required minlength="12"' ?> autocomplete="new-password"></div>
          <?php if ($selfEditing || $editingPrimary): ?>
            <p class="small text-muted">Không thể tự thay đổi vai trò/trạng thái hoặc thay đổi tài khoản quản trị chính.</p>
          <?php else: ?>
            <div class="mb-2"><label class="form-label">Vai trò</label><select class="form-select" name="role"><?php foreach ($roles as $role): ?><option value="<?= e($role['name']) ?>" <?= ($editing['role'] ?? 'customer')==$role['name']?'selected':'' ?>><?= $role['name']==='admin'?'Quản trị viên':'Khách hàng' ?></option><?php endforeach; ?></select></div>
            <div class="mb-3"><label class="form-label">Trạng thái</label><select class="form-select" name="is_active"><option value="1" <?= (int)($editing['is_active'] ?? 1)==1?'selected':'' ?>>Hoạt động</option><option value="0" <?= isset($editing['is_active'])&&(int)$editing['is_active']==0?'selected':'' ?>>Đã khóa</option></select></div>
          <?php endif; ?>
          <button class="btn btn-success"><?= $editing?'Lưu thay đổi':'Tạo tài khoản' ?></button>
          <?php if ($editing): ?><a class="btn btn-outline-secondary" href="customers.php">Hủy</a><?php endif; ?>
        </form>
      </div>
    </section>
  </div>
  <div class="col-xl-8">
    <section class="admin-card">
      <div class="admin-card-header"><h2 class="h5 mb-0">Danh sách tài khoản</h2></div>
      <div class="admin-card-body">
        <form method="get" class="admin-toolbar mb-3"><div class="toolbar-search"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Tìm theo tên hoặc email"></div><button class="btn btn-success">Tìm</button><?php if ($search!==''): ?><a class="btn btn-outline-secondary" href="customers.php">Xóa lọc</a><?php endif; ?></form>
        <div class="table-responsive">
          <table class="table admin-table admin-table-scroll">
            <thead><tr><th>Tài khoản</th><th>Vai trò</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
              <tr>
                <td><strong><?= e($user['full_name']) ?></strong><br><small><?= e($user['email']) ?><?= $user['phone']?' · '.e($user['phone']):'' ?></small></td>
                <td><?= $user['role']==='admin'?'Quản trị viên':'Khách hàng' ?></td>
                <td><span class="badge <?= (int)$user['is_active']===1?'text-bg-success':'text-bg-secondary' ?>"><?= (int)$user['is_active']===1?'Hoạt động':'Đã khóa' ?></span></td>
                <td><?= date('d/m/Y',strtotime($user['created_at'])) ?></td>
                <td class="admin-actions text-nowrap">
                  <a class="btn btn-sm btn-outline-primary" href="customers.php?edit=<?= (int)$user['id'] ?>">Sửa</a>
                  <?php if ((int)$user['id'] !== (int)($_SESSION['user']['id'] ?? 0) && strtolower((string)$user['email']) !== $primaryAdminEmail): ?>
                    <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= (int)$user['is_active']===1?'Khóa':'Mở khóa' ?></button></form>
                    <form method="post" class="d-inline" onsubmit="return confirm('Xóa tài khoản này? Đơn hàng và đánh giá sẽ được giữ lại.');"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><button class="btn btn-sm btn-outline-danger">Xóa</button></form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td colspan="5" class="text-center py-4">Không tìm thấy tài khoản.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($pages>1): ?><nav><ul class="pagination justify-content-center"><?php for($i=1;$i<=$pages;$i++): ?><li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?<?= http_build_query(['q'=>$search,'page'=>$i]) ?>"><?= $i ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
      </div>
    </section>
  </div>
</div>
<?php admin_layout_end(); ?>
