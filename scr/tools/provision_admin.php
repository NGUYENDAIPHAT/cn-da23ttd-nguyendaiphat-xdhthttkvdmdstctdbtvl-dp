<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$email = 'admin@dacsanvinhlong.vn';
$password = getenv('ADMIN_INITIAL_PASSWORD');
$resetExisting = getenv('ADMIN_RESET_EXISTING_PASSWORD') === '1';
if (!is_string($password) || strlen($password) < 12) {
    fwrite(STDERR, "Set ADMIN_INITIAL_PASSWORD to a password of at least 12 characters.\n");
    exit(1);
}

$pdo = db();
$pdo->beginTransaction();
try {
    $find = $pdo->prepare(
        'SELECT u.id,u.is_active,r.name AS role
         FROM users u JOIN roles r ON r.id=u.role_id
         WHERE u.email=? LIMIT 1 FOR UPDATE'
    );
    $find->execute([$email]);
    $existing = $find->fetch();
    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($existing) {
        if ($existing['role'] !== 'admin') {
            $pdo->rollBack();
            fwrite(STDERR, "The email exists but is not an admin. No account data was changed.\n");
            exit(2);
        }
        if (!$resetExisting) {
            $pdo->rollBack();
            fwrite(STDOUT, "Admin account already exists; password and status were not changed.\n");
            exit(0);
        }
        if (!(int)$existing['is_active']) {
            $pdo->rollBack();
            fwrite(STDERR, "The existing admin account is inactive; no data was changed.\n");
            exit(3);
        }
        $update = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
        $update->execute([$hash, $existing['id']]);
        $pdo->commit();
        fwrite(STDOUT, "Existing admin password updated by explicit reset request.\n");
        exit(0);
    }

    $role = $pdo->prepare("SELECT id FROM roles WHERE name='admin' LIMIT 1");
    $role->execute();
    $roleId = $role->fetchColumn();
    if (!$roleId) {
        throw new RuntimeException('Admin role does not exist in the roles table.');
    }
    $insert = $pdo->prepare(
        'INSERT INTO users(role_id,full_name,email,password_hash,is_active)
         VALUES(?,?,?,?,1)'
    );
    $insert->execute([(int)$roleId, 'Quản trị viên', $email, $hash]);
    $pdo->commit();
    fwrite(STDOUT, "Admin account created and active. Password was not printed.\n");
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Admin provisioning failed: " . $exception->getMessage() . "\n");
    exit(1);
}
