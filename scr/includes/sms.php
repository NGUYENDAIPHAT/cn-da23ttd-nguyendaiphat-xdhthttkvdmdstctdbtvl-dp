<?php
declare(strict_types=1);

function sms_config(): array
{
    static $config = null;
    if ($config === null) {
        $loaded = require __DIR__ . '/../config/sms.php';
        $config = is_array($loaded) ? $loaded : [];
    }
    return $config;
}

function sms_is_configured(?array $config = null): bool
{
    $config = $config ?? sms_config();
    return trim((string)($config['account_sid'] ?? '')) !== ''
        && trim((string)($config['auth_token'] ?? '')) !== ''
        && trim((string)($config['from_number'] ?? '')) !== '';
}

function normalize_vietnam_phone(string $phone): ?string
{
    $phone = trim(preg_replace('/[^0-9+]/', '', $phone) ?? '');
    if (str_starts_with($phone, '+84')) {
        $phone = '0' . substr($phone, 3);
    } elseif (str_starts_with($phone, '84') && strlen($phone) >= 11) {
        $phone = '0' . substr($phone, 2);
    }
    if (!preg_match('/^0[0-9]{9}$/', $phone)) {
        return null;
    }
    return '+84' . substr($phone, 1);
}

function send_sms(string $to, string $message): array
{
    $config = sms_config();
    if (!sms_is_configured($config)) {
        return ['success' => false, 'not_configured' => true, 'error' => 'Dịch vụ SMS chưa được cấu hình.'];
    }
    if (!function_exists('curl_init')) {
        return ['success' => false, 'error' => 'Máy chủ chưa bật thư viện cURL.'];
    }

    $accountSid = (string)$config['account_sid'];
    $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($accountSid) . '/Messages.json';
    $fields = http_build_query(['To' => $to, 'From' => (string)$config['from_number'], 'Body' => $message]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $fields,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $accountSid . ':' . (string)$config['auth_token'],
        CURLOPT_TIMEOUT => 20,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($response === false || $curlError !== '') {
        return ['success' => false, 'error' => 'Không thể kết nối dịch vụ SMS.'];
    }
    $decoded = json_decode((string)$response, true);
    if ($httpCode >= 200 && $httpCode < 300) {
        return ['success' => true, 'provider_sid' => (string)($decoded['sid'] ?? '')];
    }
    error_log('SMS gateway error HTTP ' . $httpCode . ': ' . (string)$response);
    return ['success' => false, 'error' => 'Không thể gửi SMS lúc này.'];
}
