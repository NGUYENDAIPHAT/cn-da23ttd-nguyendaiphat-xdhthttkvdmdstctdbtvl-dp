<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/seller_auth.php';
require_once __DIR__ . '/../controllers/SellerProductController.php';

$data = (new SellerProductController(db()))->listings();
require __DIR__ . '/../views/seller/products.php';
