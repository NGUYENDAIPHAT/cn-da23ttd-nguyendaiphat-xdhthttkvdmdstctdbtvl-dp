<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Seller.php';

final class AdminSellerController
{
    private Seller $sellerModel;

    public function __construct(PDO $pdo)
    {
        $this->sellerModel = new Seller($pdo);
    }

    public function pageData(): array
    {
        if (!checkAdmin()) {
            header('Location: ../login.php');
            exit;
        }

        $error = '';
        $statusFilter = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
        $detailId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!verify_csrf()) {
                http_response_code(400);
                $error = 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
            } else {
                try {
                    $this->handleAction();
                    header('Location: sellers.php?status=' . rawurlencode($statusFilter) . '&saved=1');
                    exit;
                } catch (InvalidArgumentException|RuntimeException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }

        $allowedStatuses = ['pending', 'approved', 'rejected', 'suspended'];
        if (!in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = '';
        }
        $detail = null;
        if ($detailId !== false && $detailId !== null && $detailId > 0) {
            $detail = $this->sellerModel->findRegistration((int)$detailId);
            if ($detail === null) {
                http_response_code(404);
            }
        }

        return [
            'error' => $error,
            'status_filter' => $statusFilter,
            'sellers' => $this->sellerModel->registrations($statusFilter),
            'detail' => $detail,
            'saved' => isset($_GET['saved']),
        ];
    }

    private function handleAction(): void
    {
        $sellerId = filter_var($_POST['seller_id'] ?? null, FILTER_VALIDATE_INT);
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
        if ($sellerId === false || $sellerId < 1) {
            throw new InvalidArgumentException('Hồ sơ doanh nghiệp không hợp lệ.');
        }

        $seller = $this->sellerModel->findRegistration((int)$sellerId);
        if ($seller === null) {
            throw new RuntimeException('Không tìm thấy hồ sơ doanh nghiệp.');
        }
        if (mb_strlen($reason, 'UTF-8') > 2000) {
            throw new InvalidArgumentException('Lý do tối đa 2.000 ký tự.');
        }

        $status = match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'suspend' => 'suspended',
            'restore' => 'approved',
            default => throw new InvalidArgumentException('Thao tác quản trị không hợp lệ.'),
        };
        if ($action === 'restore' && $seller['status'] !== 'suspended') {
            throw new InvalidArgumentException('Chỉ có thể mở khóa tài khoản đang bị khóa.');
        }
        if ($action === 'reject' && $seller['status'] !== 'pending') {
            throw new InvalidArgumentException('Chỉ có thể từ chối hồ sơ đang chờ duyệt.');
        }
        if ($action === 'approve' && !in_array($seller['status'], ['pending', 'rejected'], true)) {
            throw new InvalidArgumentException('Chỉ có thể duyệt hồ sơ đang chờ hoặc đã bị từ chối.');
        }
        if ($action === 'suspend' && $seller['status'] !== 'approved') {
            throw new InvalidArgumentException('Chỉ có thể khóa tài khoản đã được duyệt.');
        }

        $adminId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0);
        if ($adminId < 1) {
            throw new RuntimeException('Không xác định được tài khoản quản trị.');
        }
        $this->sellerModel->updateStatus((int)$sellerId, $status, $reason, $adminId);
    }
}
