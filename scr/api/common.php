<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

function api_json_response(array $payload, int $statusCode = 200): void
{
    if (!array_key_exists('success', $payload)) {
        $payload = ['success' => $statusCode >= 200 && $statusCode < 400] + $payload;
    }
    if (!array_key_exists('message', $payload)) {
        $payload['message'] = $payload['success'] ? 'Thao tác thành công.' : 'Thao tác không thành công.';
    }
    if (!array_key_exists('data', $payload)) {
        $payload['data'] = $payload['success'] ? new stdClass() : null;
    }
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_INVALID_UTF8_SUBSTITUTE
        | JSON_PRETTY_PRINT
    );
    exit;
}

function api_require_method(array $allowedMethods): string
{
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, $allowedMethods, true)) {
        header('Allow: ' . implode(', ', $allowedMethods));
        api_json_response([
            'success' => false,
            'message' => 'Phương thức yêu cầu không được hỗ trợ.',
        ], 405);
    }

    return $method;
}

function api_request_data(): array
{
    $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if (str_contains($contentType, 'application/json')) {
        $rawBody = file_get_contents('php://input');
        $data = json_decode($rawBody === false ? '' : $rawBody, true);
        if (!is_array($data)) {
            api_json_response([
                'success' => false,
                'message' => 'JSON gửi lên không hợp lệ.',
            ], 400);
        }
        return $data;
    }

    return $_POST;
}

function api_verify_csrf(array $data): bool
{
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $formToken = $data['csrf'] ?? '';
    if (!is_string($headerToken) || !is_string($formToken)) {
        return false;
    }
    $token = $headerToken !== '' ? $headerToken : $formToken;
    return isset($_SESSION['csrf'])
        && $token !== ''
        && hash_equals((string)$_SESSION['csrf'], $token);
}
