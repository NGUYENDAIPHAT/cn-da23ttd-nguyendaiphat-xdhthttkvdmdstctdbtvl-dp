<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../includes/promotions.php';
$method = api_require_method(['GET', 'POST']);

if (!is_logged_in()) {
    api_json_response(['success' => false, 'message' => 'Vui lòng đăng nhập.'], 401);
}

$userId = logged_in_user_id();
if ($method === 'POST') {
    $data = api_request_data();
    if (!api_verify_csrf($data)) {
        api_json_response(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
    }
    if (($data['action'] ?? '') !== 'update_birthday') {
        api_json_response(['success' => false, 'message' => 'action hợp lệ là update_birthday.'], 400);
    }
    $dateOfBirth = $data['date_of_birth'] ?? '';
    if (!is_string($dateOfBirth) || !is_valid_date_of_birth($dateOfBirth)) {
        api_json_response(['success' => false, 'message' => 'Ngày sinh không hợp lệ hoặc ở trong tương lai.'], 400);
    }

    $update = db()->prepare('UPDATE users SET date_of_birth=? WHERE id=? AND is_active=1');
    $update->execute([trim($dateOfBirth) !== '' ? trim($dateOfBirth) : null, $userId]);
}

$statement = db()->prepare(
    'SELECT full_name,email,phone,date_of_birth,created_at
     FROM users WHERE id=? AND is_active=1 LIMIT 1'
);
$statement->execute([$userId]);
$profile = $statement->fetch();
if (!$profile) {
    api_json_response(['success' => false, 'message' => 'Không tìm thấy tài khoản đang hoạt động.'], 404);
}

api_json_response([
    'success' => true,
    'data' => $profile,
    'message' => $method === 'POST' ? 'Đã cập nhật ngày sinh.' : null,
]);
