<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
$method = api_require_method(['GET', 'POST']);

if ($method === 'GET') {
    if (!is_logged_in()) {
        api_json_response(['success' => false, 'message' => 'Vui lòng đăng nhập.'], 401);
    }
    $user = $_SESSION['user'];
    api_json_response([
        'success' => true,
        'data' => [
            'id' => (int)$user['id'],
            'full_name' => (string)$user['full_name'],
            'email' => (string)$user['email'],
            'role' => (string)$user['role'],
        ],
    ]);
}

$data = api_request_data();
if (!api_verify_csrf($data)) {
    api_json_response(['success' => false, 'message' => 'CSRF token không hợp lệ.'], 403);
}

$action = $data['action'] ?? '';
if (!is_string($action)) {
    api_json_response(['success' => false, 'message' => 'action không hợp lệ.'], 400);
}
if ($action === 'login') {
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    if (!is_string($email) || !is_string($password)) {
        api_json_response(['success' => false, 'message' => 'Email hoặc mật khẩu không hợp lệ.'], 400);
    }
    $email = strtolower(trim($email));
    if ($email === 'admin') {
        $email = 'admin@dacsanvinhlong.vn';
    }
    if ($email === '' || $password === '') {
        api_json_response(['success' => false, 'message' => 'Vui lòng nhập email và mật khẩu.'], 400);
    }

    $statement = db()->prepare(
        'SELECT u.id,u.role_id,u.full_name,u.email,u.password_hash,r.name AS role
         FROM users u JOIN roles r ON r.id=u.role_id
         WHERE u.email=? AND u.is_active=1 LIMIT 1'
    );
    $statement->execute([$email]);
    $user = $statement->fetch();
    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        api_json_response(['success' => false, 'message' => 'Email hoặc mật khẩu không đúng.'], 401);
    }
    if ($user['role'] === 'seller') {
        api_json_response([
            'success' => false,
            'message' => 'Người bán vui lòng đăng nhập qua trang Kênh người bán.',
        ], 403);
    }
    if (password_needs_rehash((string)$user['password_hash'], PASSWORD_DEFAULT)) {
        $rehash = db()->prepare('UPDATE users SET password_hash=? WHERE id=?');
        $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int)$user['id']]);
    }

    session_regenerate_id(true);
    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    sync_cart_from_database();
    api_json_response([
        'success' => true,
        'message' => 'Đăng nhập thành công.',
        'data' => [
            'id' => (int)$user['id'],
            'full_name' => (string)$user['full_name'],
            'email' => (string)$user['email'],
            'role' => (string)$user['role'],
        ],
    ]);
}

if ($action === 'logout') {
    if (!is_logged_in()) {
        api_json_response(['success' => false, 'message' => 'Bạn chưa đăng nhập.'], 401);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $cookie['path'],
            $cookie['domain'],
            $cookie['secure'],
            $cookie['httponly']
        );
    }
    session_destroy();
    api_json_response(['success' => true, 'message' => 'Đã đăng xuất.']);
}

api_json_response(['success' => false, 'message' => 'action nhận login hoặc logout.'], 400);
