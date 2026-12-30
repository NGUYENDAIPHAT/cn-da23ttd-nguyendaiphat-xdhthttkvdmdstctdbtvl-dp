<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if (($_SESSION['role'] ?? null) !== 'seller') {
    header('Location: login.php');
    exit;
}

$sellerPageTitle = 'Trạng thái hồ sơ';
require __DIR__ . '/../views/seller/status.php';
