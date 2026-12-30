<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
api_require_method(['GET']);

api_json_response([
    'success' => true,
    'csrf_token' => csrf_token(),
]);
