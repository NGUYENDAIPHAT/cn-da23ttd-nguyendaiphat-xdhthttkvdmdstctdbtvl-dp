<?php
declare(strict_types=1);

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET' || $method === 'HEAD') {
    $query = $_GET ? '?' . http_build_query($_GET) : '';
    header('Location: ../login.php' . $query, true, 302);
    exit;
}

require __DIR__ . '/auth.php';
