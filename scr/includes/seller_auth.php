<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Xác nhận tài khoản người bán còn hoạt động và hồ sơ vẫn được duyệt.
 */
function checkSeller(): bool
{
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    $sellerId = filter_var($_SESSION['seller_id'] ?? null, FILTER_VALIDATE_INT);

    if (
        $userId === false
        || $userId < 1
        || $sellerId === false
        || $sellerId < 1
        || ($_SESSION['role'] ?? null) !== 'seller'
        || ($_SESSION['status'] ?? null) !== 'approved'
    ) {
        return false;
    }

    $statement = db()->prepare(
        'SELECT s.status, s.rejection_reason
         FROM sellers s
         INNER JOIN users u ON u.id = s.user_id
         INNER JOIN roles r ON r.id = u.role_id
         WHERE s.id = :seller_id
           AND s.user_id = :user_id
           AND r.name = :role
           AND u.is_active = 1
         LIMIT 1'
    );
    $statement->execute([
        'seller_id' => $sellerId,
        'user_id' => $userId,
        'role' => 'seller',
    ]);
    $seller = $statement->fetch();

    if (!$seller || !is_string($seller['status'])) {
        unset($_SESSION['status']);
        unset($_SESSION['rejection_reason']);
        return false;
    }

    $_SESSION['status'] = $seller['status'];
    if ($seller['status'] === 'rejected') {
        $_SESSION['rejection_reason'] = (string)($seller['rejection_reason'] ?? '');
    } else {
        unset($_SESSION['rejection_reason']);
    }
    return $seller['status'] === 'approved';
}

/**
 * Xác nhận vai trò admin trong session và trạng thái tài khoản trong database.
 */
function checkAdmin(): bool
{
    $userId = filter_var(
        $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $role = $_SESSION['role'] ?? $_SESSION['user']['role'] ?? null;

    if ($userId === false || $userId < 1 || $role !== 'admin') {
        return false;
    }

    $statement = db()->prepare(
        'SELECT 1
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE u.id = :user_id
           AND u.is_active = 1
           AND r.name = :role
         LIMIT 1'
    );
    $statement->execute([
        'user_id' => $userId,
        'role' => 'admin',
    ]);

    return $statement->fetchColumn() !== false;
}
