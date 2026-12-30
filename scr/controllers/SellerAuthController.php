<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Seller.php';
require_once __DIR__ . '/../includes/seller_uploads.php';

final class SellerAuthController
{
    private Seller $sellerModel;

    public function __construct(PDO $pdo)
    {
        $this->sellerModel = new Seller($pdo);
    }

    public function register(): array
    {
        $result = [
            'error' => '',
            'values' => $this->registrationValues($_POST),
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $result;
        }
        if (!verify_csrf()) {
            http_response_code(400);
            $result['error'] = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
            return $result;
        }

        $data = $this->registrationValues($_POST);
        $result['values'] = $data;
        $errors = $this->validateRegistration($data, $_POST);
        if ($errors !== []) {
            $result['error'] = implode(' ', $errors);
            return $result;
        }

        if ($this->sellerModel->emailExists($data['email'])) {
            $result['error'] = 'Email này đã được sử dụng.';
            return $result;
        }
        if ($this->sellerModel->taxCodeExists($data['tax_code'])) {
            $result['error'] = 'Mã số thuế này đã được đăng ký.';
            return $result;
        }
        if ($this->sellerModel->licenseNumberExists($data['business_license_number'])) {
            $result['error'] = 'Số giấy phép đăng ký kinh doanh này đã được đăng ký.';
            return $result;
        }

        $savedPaths = [];
        try {
            $sellerConfig = require __DIR__ . '/../config/seller.php';
            $logoPath = save_seller_upload(
                $this->singleUpload($_FILES['logo'] ?? null),
                $sellerConfig['logo_mime_types']
            );
            if ($logoPath !== null) {
                $savedPaths[] = $logoPath;
            }

            $licensePath = save_seller_upload(
                $this->singleUpload($_FILES['license_file'] ?? null),
                $sellerConfig['license_mime_types'],
                true
            );
            if ($licensePath === null) {
                throw new RuntimeException('Vui lòng tải lên giấy phép đăng ký kinh doanh.');
            }
            $savedPaths[] = $licensePath;
            $data['logo_path'] = $logoPath;
            $data['license_file_path'] = $licensePath;

            $this->sellerModel->register($data, password_hash((string)($_POST['password'] ?? ''), PASSWORD_DEFAULT));
        } catch (PDOException $exception) {
            $this->deleteSavedFiles($savedPaths);
            if ($exception->getCode() === '23000') {
                $result['error'] = 'Email, mã số thuế hoặc số giấy phép đã được đăng ký.';
                return $result;
            }
            throw $exception;
        } catch (RuntimeException $exception) {
            $this->deleteSavedFiles($savedPaths);
            $result['error'] = $exception->getMessage();
            return $result;
        } catch (Throwable $exception) {
            $this->deleteSavedFiles($savedPaths);
            throw $exception;
        }

        $_SESSION['seller_registration_success'] = true;
        header('Location: login.php');
        exit;
    }

    public function login(): array
    {
        $registered = !empty($_SESSION['seller_registration_success']);
        unset($_SESSION['seller_registration_success']);
        $result = [
            'error' => '',
            'email' => is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '',
            'registered' => $registered,
        ];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $result;
        }
        if (!verify_csrf()) {
            http_response_code(400);
            $result['error'] = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
            return $result;
        }

        $email = strtolower(is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $result['error'] = 'Email hoặc mật khẩu không đúng.';
            return $result;
        }

        $account = $this->sellerModel->findForLogin($email);
        if (!$account || !password_verify($password, (string)$account['password_hash'])) {
            $result['error'] = 'Email hoặc mật khẩu không đúng.';
            return $result;
        }
        if ((int)$account['is_active'] !== 1) {
            $result['error'] = 'Tài khoản người bán đã bị khóa. Vui lòng liên hệ quản trị viên.';
            return $result;
        }
        if (empty($account['seller_id']) || !is_string($account['status'])) {
            $result['error'] = 'Hồ sơ người bán chưa được khởi tạo. Vui lòng liên hệ quản trị viên.';
            return $result;
        }

        if (password_needs_rehash((string)$account['password_hash'], PASSWORD_DEFAULT)) {
            $statement = db()->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :user_id');
            $statement->execute([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'user_id' => (int)$account['user_id'],
            ]);
        }

        session_regenerate_id(true);
        unset($_SESSION['csrf']);
        csrf_token();
        $_SESSION['user'] = [
            'id' => (int)$account['user_id'],
            'role_id' => (int)$account['role_id'],
            'full_name' => (string)$account['full_name'],
            'email' => (string)$account['email'],
            'role' => 'seller',
        ];
        $_SESSION['user_id'] = (int)$account['user_id'];
        $_SESSION['role'] = 'seller';
        $_SESSION['seller_id'] = (int)$account['seller_id'];
        $_SESSION['status'] = (string)$account['status'];
        if ((string)$account['status'] === 'rejected') {
            $_SESSION['rejection_reason'] = (string)($account['rejection_reason'] ?? '');
        } else {
            unset($_SESSION['rejection_reason']);
        }

        header('Location: index.php');
        exit;
    }

    private function registrationValues(array $input): array
    {
        return [
            'business_name' => $this->inputString($input, 'business_name'),
            'tax_code' => $this->inputString($input, 'tax_code'),
            'business_license_number' => $this->inputString($input, 'business_license_number'),
            'representative_name' => $this->inputString($input, 'representative_name'),
            'phone' => $this->inputString($input, 'phone'),
            'email' => strtolower($this->inputString($input, 'email')),
            'district' => $this->inputString($input, 'district'),
            'address' => $this->inputString($input, 'address'),
            'description' => $this->inputString($input, 'description'),
            'logo_path' => null,
            'license_file_path' => '',
        ];
    }

    private function inputString(array $input, string $key): string
    {
        return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    }

    private function validateRegistration(array $data, array $input): array
    {
        $errors = [];
        $sellerConfig = require __DIR__ . '/../config/seller.php';
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        $confirmation = is_string($input['password_confirmation'] ?? null)
            ? $input['password_confirmation']
            : '';

        if (mb_strlen($data['business_name'], 'UTF-8') < 2 || mb_strlen($data['business_name'], 'UTF-8') > 180) {
            $errors[] = 'Tên doanh nghiệp phải từ 2 đến 180 ký tự.';
        }
        if (preg_match('/^\d{10}(?:\d{3})?$/', $data['tax_code']) !== 1) {
            $errors[] = 'Mã số thuế phải gồm 10 hoặc 13 chữ số.';
        }
        if ($data['business_license_number'] === '' || mb_strlen($data['business_license_number'], 'UTF-8') > 80) {
            $errors[] = 'Vui lòng nhập số giấy phép đăng ký kinh doanh hợp lệ.';
        }
        if (mb_strlen($data['representative_name'], 'UTF-8') < 2 || mb_strlen($data['representative_name'], 'UTF-8') > 150) {
            $errors[] = 'Họ tên người đại diện phải từ 2 đến 150 ký tự.';
        }
        if (preg_match('/^[0-9+().\-\s]{8,20}$/', $data['phone']) !== 1) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email'], 'UTF-8') > 150) {
            $errors[] = 'Email không hợp lệ.';
        }
        if (!in_array($data['district'], $sellerConfig['districts'], true)) {
            $errors[] = 'Vui lòng chọn địa phương thuộc tỉnh Vĩnh Long mới.';
        }
        if ($data['address'] === '' || mb_strlen($data['address'], 'UTF-8') > 255) {
            $errors[] = 'Địa chỉ chi tiết không được để trống và tối đa 255 ký tự.';
        }
        if (mb_strlen($data['description'], 'UTF-8') > 5000) {
            $errors[] = 'Mô tả cửa hàng tối đa 5.000 ký tự.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Mật khẩu phải có từ 8 đến 72 byte.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'Mật khẩu xác nhận không khớp.';
        }

        return $errors;
    }

    private function singleUpload(mixed $file): ?array
    {
        if (!is_array($file) || !isset($file['name'])) {
            return null;
        }
        return $file;
    }

    private function deleteSavedFiles(array $paths): void
    {
        foreach ($paths as $path) {
            delete_seller_upload((string)$path);
        }
    }
}
