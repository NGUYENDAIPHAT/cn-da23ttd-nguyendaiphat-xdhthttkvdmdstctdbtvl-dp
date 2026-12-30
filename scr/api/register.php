<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../includes/promotions.php';
api_require_method(['POST']);

$data = api_request_data();
if (!api_verify_csrf($data)) {
    api_json_response(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
}

$name = $data['full_name'] ?? '';
$email = $data['email'] ?? '';
$phone = $data['phone'] ?? '';
$dateOfBirth = $data['date_of_birth'] ?? '';
$password = $data['password'] ?? '';
$confirmPassword = $data['confirm_password'] ?? '';
if (!is_string($name) || !is_string($email) || !is_string($phone)
    || !is_string($dateOfBirth) || !is_string($password) || !is_string($confirmPassword)) {
    api_json_response(['success' => false, 'message' => 'Dữ liệu đăng ký không hợp lệ.'], 400);
}

$name = trim($name);
$email = strtolower(trim($email));
$phone = trim($phone);
$dateOfBirth = trim($dateOfBirth);
if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100
    || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150
    || strlen($phone) > 20 || strlen($password) < 6 || strlen($password) > 4096) {
    api_json_response([
        'success' => false,
        'message' => 'Họ tên, email hoặc mật khẩu chưa hợp lệ (mật khẩu tối thiểu 6 ký tự).',
    ], 400);
}
if (!is_valid_date_of_birth($dateOfBirth)) {
    api_json_response(['success' => false, 'message' => 'Ngày sinh không hợp lệ hoặc ở trong tương lai.'], 400);
}
if ($password !== $confirmPassword) {
    api_json_response(['success' => false, 'message' => 'Mật khẩu xác nhận không khớp.'], 400);
}

try {
    $statement = db()->prepare(
        "INSERT INTO users(role_id,full_name,email,phone,date_of_birth,password_hash,is_active)
         SELECT id,?,?,?,?,?,1 FROM roles WHERE name='customer'"
    );
    $statement->execute([
        $name,
        $email,
        $phone,
        $dateOfBirth !== '' ? $dateOfBirth : null,
        password_hash($password, PASSWORD_DEFAULT),
    ]);
    if ($statement->rowCount() !== 1) {
        throw new RuntimeException('Không tìm thấy vai trò khách hàng.');
    }
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        api_json_response(['success' => false, 'message' => 'Email đã được sử dụng.'], 409);
    }
    throw $exception;
}

api_json_response([
    'success' => true,
    'message' => 'Tạo tài khoản thành công. Hãy đăng nhập để tiếp tục.',
], 201);
