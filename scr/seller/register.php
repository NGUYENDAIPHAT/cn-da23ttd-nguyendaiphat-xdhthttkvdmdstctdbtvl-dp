<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../controllers/SellerAuthController.php';

$result = (new SellerAuthController(db()))->register();
require __DIR__ . '/../views/seller/register.php';
