<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/seller.php';

/**
 * Luu tep upload sau khi doi chieu MIME, phan mo rong va dung luong.
 */
function save_seller_upload(?array $file, array $allowedMimeTypes, bool $required = false): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new RuntimeException('Vui lòng chọn tệp tải lên.');
        }
        return null;
    }

    $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    $temporaryPath = $file['tmp_name'] ?? null;
    $originalName = $file['name'] ?? null;
    if (!is_int($uploadError) || !is_string($temporaryPath) || !is_string($originalName)) {
        throw new RuntimeException('Thông tin tệp tải lên không hợp lệ.');
    }
    if ($uploadError !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tệp tải lên không hoàn tất. Vui lòng thử lại.');
    }

    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $size = is_file($temporaryPath) ? filesize($temporaryPath) : false;
    $config = require __DIR__ . '/../config/seller.php';

    if (
        $temporaryPath === ''
        || !is_uploaded_file($temporaryPath)
        || $size === false
        || $size < 1
        || $size > (int)$config['max_upload_bytes']
    ) {
        throw new RuntimeException('Tệp không hợp lệ hoặc vượt quá giới hạn 5 MB.');
    }

    if (preg_match('/\.(php[0-9]?|phtml|pht|phar|cgi|pl|py|sh)(\.|$)/i', $originalName) === 1) {
        throw new RuntimeException('Không chấp nhận tệp có phần mở rộng thực thi.');
    }

    $acceptedExtensions = [];
    foreach ($allowedMimeTypes as $mimeType => $storedExtension) {
        $acceptedExtensions[$mimeType] = [$storedExtension];
        if ($mimeType === 'image/jpeg') {
            $acceptedExtensions[$mimeType][] = 'jpeg';
        }
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($temporaryPath);
    if (
        !is_string($mimeType)
        || !isset($allowedMimeTypes[$mimeType])
        || !in_array($extension, $acceptedExtensions[$mimeType], true)
    ) {
        throw new RuntimeException('Định dạng tệp không được hỗ trợ hoặc không khớp nội dung.');
    }

    $uploadDirectory = (string)$config['upload_directory'];
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu tệp tải lên.');
    }
    if (!is_writable($uploadDirectory)) {
        throw new RuntimeException('Thư mục lưu tệp tải lên không có quyền ghi.');
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $allowedMimeTypes[$mimeType];
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . DIRECTORY_SEPARATOR . $storedName)) {
        throw new RuntimeException('Không thể lưu tệp tải lên.');
    }

    return rtrim((string)$config['upload_relative_directory'], '/\\') . '/' . $storedName;
}

function delete_seller_upload(string $relativePath): void
{
    $config = require __DIR__ . '/../config/seller.php';
    $prefix = rtrim((string)$config['upload_relative_directory'], '/\\') . '/';
    if (!str_starts_with($relativePath, $prefix)) {
        throw new RuntimeException('Đường dẫn tệp tải lên không hợp lệ.');
    }

    $fileName = substr($relativePath, strlen($prefix));
    if ($fileName === '' || basename($fileName) !== $fileName || str_contains($fileName, '\\')) {
        throw new RuntimeException('Đường dẫn tệp tải lên không hợp lệ.');
    }

    $filePath = (string)$config['upload_directory'] . DIRECTORY_SEPARATOR . $fileName;
    if (is_file($filePath) && !unlink($filePath)) {
        throw new RuntimeException('Không thể xóa tệp tải lên cũ.');
    }
}
