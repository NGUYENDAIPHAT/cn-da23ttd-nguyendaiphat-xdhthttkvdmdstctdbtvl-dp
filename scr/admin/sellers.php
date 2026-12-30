<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/seller_auth.php';
require_once __DIR__ . '/../controllers/AdminSellerController.php';

$pageData = (new AdminSellerController(db()))->pageData();
require __DIR__ . '/../views/admin/sellers.php';
