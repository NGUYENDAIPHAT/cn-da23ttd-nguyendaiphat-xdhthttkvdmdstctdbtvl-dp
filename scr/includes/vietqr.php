<?php
declare(strict_types=1);

function vietqr_config(): array
{
    static $config = null;
    if ($config === null) {
        $loaded = require __DIR__ . '/../config/vietqr.php';
        $config = is_array($loaded) ? $loaded : [];
    }
    return $config;
}

function vietqr_is_configured(?array $config = null): bool
{
    $config = $config ?? vietqr_config();
    $bankId = trim((string)($config['bank_id'] ?? ''));
    $accountNo = trim((string)($config['account_no'] ?? ''));
    return trim((string)($config['account_name'] ?? '')) !== ''
        && preg_match('/^[A-Za-z0-9]+$/', $bankId) === 1
        && preg_match('/^[0-9]+$/', $accountNo) === 1;
}

function vietqr_transfer_content(string $orderCode, ?array $config = null): string
{
    $config = $config ?? vietqr_config();
    $prefix = trim((string)($config['transfer_prefix'] ?? ''));
    return $prefix === '' ? $orderCode : $prefix . ' ' . $orderCode;
}

function vietqr_image_url(int $amount, string $transferContent, ?array $config = null): ?string
{
    $config = $config ?? vietqr_config();
    $bankId = trim((string)($config['bank_id'] ?? ''));
    $accountNo = trim((string)($config['account_no'] ?? ''));
    $accountName = trim((string)($config['account_name'] ?? ''));
    if ($amount <= 0 || !vietqr_is_configured($config)
        || !preg_match('/^[A-Za-z0-9]+$/', $bankId)
        || !preg_match('/^[0-9]+$/', $accountNo)) {
        return null;
    }

    $query = http_build_query([
        'amount' => $amount,
        'addInfo' => $transferContent,
        'accountName' => $accountName,
    ], '', '&', PHP_QUERY_RFC3986);
    return 'https://img.vietqr.io/image/' . rawurlencode($bankId) . '-' . rawurlencode($accountNo)
        . '-compact2.png?' . $query;
}
