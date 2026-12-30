<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $hostingConfigPath = __DIR__ . '/database.hosting.php';
    $localConfigPath = __DIR__ . '/database.local.php';
    if (is_file($hostingConfigPath) && is_file($localConfigPath)) {
        throw new RuntimeException('Chỉ được bật một cấu hình database: hosting hoặc local.');
    }

    $configPath = is_file($hostingConfigPath) ? $hostingConfigPath : $localConfigPath;
    if (!is_file($configPath)) {
        throw new RuntimeException('Thiếu cấu hình database. Hãy tạo database.local.php hoặc database.hosting.php.');
    }

    $config = require $configPath;
    if (!is_array($config)) {
        throw new RuntimeException('File cấu hình database phải trả về một mảng.');
    }

    foreach (['host', 'database', 'username', 'password'] as $key) {
        if (!isset($config[$key]) || !is_string($config[$key])) {
            throw new RuntimeException('Cấu hình database thiếu trường ' . $key . '.');
        }
        if (in_array($config[$key], ['REPLACE_WITH_INFINITYFREE_' . strtoupper($key), 'CHANGE_ME'], true)) {
            throw new RuntimeException('Hãy điền thông tin thật vào database.hosting.php trước khi chạy website.');
        }
    }

    foreach (['host', 'database', 'username'] as $key) {
        if (trim($config[$key]) === '') {
            throw new RuntimeException('Cấu hình database thiếu trường ' . $key . '.');
        }
    }

    $port = $config['port'] ?? '3306';
    if (!is_string($port) && !is_int($port)) {
        throw new RuntimeException('Cổng database không hợp lệ.');
    }
    $dsn = 'mysql:host=' . trim($config['host'])
        . ';port=' . $port
        . ';dbname=' . trim($config['database'])
        . ';charset=utf8mb4';

    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+07:00'");
    return $pdo;
}
