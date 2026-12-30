<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/sms.php';

$error = '';
$success = '';
$stage = !empty($_SESSION['password_reset_user_id']) ? 'verify' : 'phone';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Phiên làm việc không hợp lệ.';
    } else {
        $action = (string)($_POST['action'] ?? 'send');

        if ($action === 'send') {
            $phoneInput = (string)($_POST['phone'] ?? '');
            $normalizedInput = normalize_vietnam_phone($phoneInput);
            $matchedUser = null;
            if ($normalizedInput !== null) {
                $users = db()->query(
                    'SELECT id,full_name,phone FROM users WHERE is_active=1 AND phone IS NOT NULL'
                )->fetchAll();
                foreach ($users as $user) {
                    if (normalize_vietnam_phone((string)$user['phone']) === $normalizedInput) {
                        $matchedUser = $user;
                        break;
                    }
                }
            }

            if ($matchedUser) {
                $phone = $normalizedInput;
                $phoneCount = db()->prepare(
                    'SELECT COUNT(*) FROM password_reset_otps
                     WHERE phone=? AND created_at>=DATE_SUB(NOW(),INTERVAL 1 HOUR)'
                );
                $phoneCount->execute([$phone]);
                $hourlyCount = (int)$phoneCount->fetchColumn();

                $latest = db()->prepare(
                    'SELECT last_sent_at,resend_count
                     FROM password_reset_otps WHERE phone=? ORDER BY created_at DESC LIMIT 1'
                );
                $latest->execute([$phone]);
                $latestRow = $latest->fetch();

                $cooldown = false;
                if ($latestRow && $latestRow['last_sent_at']) {
                    $cooldown = strtotime((string)$latestRow['last_sent_at']) + 60 > time();
                }

                if ($hourlyCount >= 5) {
                    $success = 'Nếu số điện thoại hợp lệ, mã xác nhận sẽ được gửi. Vui lòng thử lại sau.';
                } elseif ($cooldown) {
                    $success = 'Nếu số điện thoại hợp lệ, vui lòng đợi trước khi yêu cầu gửi lại mã.';
                } else {
                    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $otpHash = hash('sha256', $otp);
                    $resendCount = $latestRow ? (int)$latestRow['resend_count'] + 1 : 1;

                    $pdo = db();
                    $insert = $pdo->prepare(
                        'INSERT INTO password_reset_otps
                         (user_id,phone,otp_hash,expires_at,resend_count,last_sent_at)
                         VALUES(?,?,?,?,?,NOW())'
                    );
                    $insert->execute([
                        (int)$matchedUser['id'],
                        $phone,
                        $otpHash,
                        date('Y-m-d H:i:s', time() + 300),
                        $resendCount,
                    ]);

                    $send = send_sms($phone, 'Ma OTP khôi phục mật khẩu Đặc Sản Vĩnh Long của bạn là: ' . $otp . '. Mã có hiệu lực 5 phút.');
                    if ($send['success']) {
                        $_SESSION['password_reset_user_id'] = (int)$matchedUser['id'];
                        $_SESSION['password_reset_phone'] = $phone;
                        unset($_SESSION['password_reset_verified']);
                        $success = 'Mã xác nhận đã được gửi đến số điện thoại đã đăng ký.';
                        $stage = 'verify';
                    } elseif (!empty($send['not_configured'])) {
                        $pdo->prepare(
                            'DELETE FROM password_reset_otps WHERE id=?'
                        )->execute([(int)$pdo->lastInsertId()]);
                        $error = 'Dịch vụ SMS chưa được cấu hình trên máy chủ.';
                    } else {
                        $pdo->prepare(
                            'DELETE FROM password_reset_otps WHERE id=?'
                        )->execute([(int)$pdo->lastInsertId()]);
                        $error = 'Không thể gửi SMS lúc này. Vui lòng thử lại sau.';
                    }
                }
            } else {
                $success = 'Nếu số điện thoại hợp lệ, mã xác nhận sẽ được gửi.';
            }
        }

        if ($action === 'verify') {
            $otp = preg_replace('/[^0-9]/', '', (string)($_POST['otp'] ?? ''));
            $userId = (int)($_SESSION['password_reset_user_id'] ?? 0);
            $phone = (string)($_SESSION['password_reset_phone'] ?? '');
            if (!preg_match('/^\d{6}$/', $otp) || $userId < 1) {
                $error = 'Mã OTP không hợp lệ.';
            } else {
                $stmt = db()->prepare(
                    'SELECT * FROM password_reset_otps
                     WHERE user_id=? AND phone=? AND used_at IS NULL
                     ORDER BY created_at DESC LIMIT 1'
                );
                $stmt->execute([$userId, $phone]);
                $record = $stmt->fetch();
                if (!$record) {
                    $error = 'Mã OTP không hợp lệ hoặc đã được sử dụng.';
                } elseif (strtotime((string)$record['expires_at']) < time()) {
                    $error = 'Mã OTP đã hết hạn. Vui lòng yêu cầu mã mới.';
                } elseif ((int)$record['attempts'] >= 5) {
                    $error = 'Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu mã mới.';
                } elseif (!hash_equals((string)$record['otp_hash'], hash('sha256', $otp))) {
                    $update = db()->prepare('UPDATE password_reset_otps SET attempts=attempts+1 WHERE id=?');
                    $update->execute([(int)$record['id']]);
                    $error = 'Mã OTP không chính xác.';
                } else {
                    db()->prepare(
                        'UPDATE password_reset_otps SET verified_at=NOW() WHERE id=?'
                    )->execute([(int)$record['id']]);
                    $_SESSION['password_reset_verified'] = true;
                    $_SESSION['password_reset_otp_id'] = (int)$record['id'];
                    header('Location: reset-password.php');
                    exit;
                }
            }
            $stage = 'verify';
        }
    }
}

$base_url = '.';
$page_title = 'Quên mật khẩu';
require __DIR__ . '/includes/header.php';
?>
<main class="section">
  <div class="container">
    <div class="mx-auto filter-box" style="max-width:520px">
      <h3 class="text-center">Khôi phục mật khẩu</h3>
      <?php if ($error): ?><div class="alert alert-danger mt-3"><?= e($error) ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert alert-success mt-3"><?= e($success) ?></div><?php endif; ?>

      <?php if ($stage === 'verify'): ?>
        <form method="post" class="mt-3">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="verify">
          <label class="form-label" for="otp">Mã OTP 6 chữ số</label>
          <input id="otp" class="form-control" name="otp" inputmode="numeric" maxlength="6" minlength="6" pattern="[0-9]{6}" required>
          <button class="btn btn-green w-100 mt-3">Xác minh mã OTP</button>
        </form>
        <form method="post" class="mt-2">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="send">
          <input type="hidden" name="phone" value="<?= e((string)($_SESSION['password_reset_phone'] ?? '')) ?>">
          <button class="btn btn-outline-secondary w-100">Gửi lại mã OTP</button>
        </form>
      <?php else: ?>
        <form method="post" class="mt-3">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="send">
          <label class="form-label" for="phone">Số điện thoại đã đăng ký</label>
          <input id="phone" class="form-control" name="phone" inputmode="tel" maxlength="20" placeholder="Ví dụ: 0987654321" required>
          <button class="btn btn-green w-100 mt-3">Gửi mã xác nhận</button>
        </form>
      <?php endif; ?>
      <p class="text-center mt-3 mb-0"><a href="login.php">Quay lại đăng nhập</a></p>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
