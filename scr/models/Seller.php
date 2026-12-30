<?php
declare(strict_types=1);

final class Seller
{
    public function __construct(private PDO $pdo)
    {
    }

    public function emailExists(string $email): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        return $statement->fetchColumn() !== false;
    }

    public function taxCodeExists(string $taxCode): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM sellers WHERE tax_code = :tax_code LIMIT 1');
        $statement->execute(['tax_code' => $taxCode]);
        return $statement->fetchColumn() !== false;
    }

    public function licenseNumberExists(string $licenseNumber): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM sellers WHERE business_license_number = :license_number LIMIT 1'
        );
        $statement->execute(['license_number' => $licenseNumber]);
        return $statement->fetchColumn() !== false;
    }

    public function register(array $data, string $passwordHash): int
    {
        $this->pdo->beginTransaction();
        try {
            $roleStatement = $this->pdo->prepare('SELECT id FROM roles WHERE name = :role LIMIT 1');
            $roleStatement->execute(['role' => 'seller']);
            $roleId = $roleStatement->fetchColumn();
            if ($roleId === false) {
                throw new RuntimeException('Vai trò người bán chưa được khởi tạo trong database.');
            }

            $userStatement = $this->pdo->prepare(
                'INSERT INTO users (role_id, full_name, email, phone, password_hash, address, is_active)
                 VALUES (:role_id, :full_name, :email, :phone, :password_hash, :address, 1)'
            );
            $userStatement->execute([
                'role_id' => (int)$roleId,
                'full_name' => $data['representative_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password_hash' => $passwordHash,
                'address' => $data['address'],
            ]);
            $userId = (int)$this->pdo->lastInsertId();

            $sellerStatement = $this->pdo->prepare(
                'INSERT INTO sellers
                    (user_id, business_name, tax_code, business_license_number,
                     representative_name, phone, district, address, description,
                     logo_path, license_file_path, status)
                 VALUES
                    (:user_id, :business_name, :tax_code, :license_number,
                     :representative_name, :phone, :district, :address, :description,
                     :logo_path, :license_file_path, :status)'
            );
            $sellerStatement->execute([
                'user_id' => $userId,
                'business_name' => $data['business_name'],
                'tax_code' => $data['tax_code'],
                'license_number' => $data['business_license_number'],
                'representative_name' => $data['representative_name'],
                'phone' => $data['phone'],
                'district' => $data['district'],
                'address' => $data['address'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'logo_path' => $data['logo_path'],
                'license_file_path' => $data['license_file_path'],
                'status' => 'pending',
            ]);

            $sellerId = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();
            return $sellerId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function findForLogin(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id AS user_id, u.role_id, u.full_name, u.email, u.password_hash, u.is_active,
                    r.name AS role, s.id AS seller_id, s.status, s.rejection_reason
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             LEFT JOIN sellers s ON s.user_id = u.id
             WHERE u.email = :email AND r.name = :role
             LIMIT 1'
        );
        $statement->execute(['email' => $email, 'role' => 'seller']);
        $account = $statement->fetch();
        return $account ?: null;
    }

    public function registrations(string $status): array
    {
        $allowedStatuses = ['pending', 'approved', 'rejected', 'suspended'];
        $sql = 'SELECT s.id, s.business_name, s.tax_code, s.district, s.status,
                       s.created_at, u.email, s.phone
                FROM sellers s
                INNER JOIN users u ON u.id = s.user_id';
        $parameters = [];
        if (in_array($status, $allowedStatuses, true)) {
            $sql .= ' WHERE s.status = :status';
            $parameters['status'] = $status;
        }
        $sql .= ' ORDER BY FIELD(s.status, \'pending\', \'approved\', \'rejected\', \'suspended\'),
                         s.created_at DESC, s.id DESC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function findRegistration(int $sellerId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT s.*, u.email, u.is_active, u.full_name AS account_name,
                    reviewer.full_name AS reviewer_name
             FROM sellers s
             INNER JOIN users u ON u.id = s.user_id
             LEFT JOIN users reviewer ON reviewer.id = s.reviewed_by
             WHERE s.id = :seller_id
             LIMIT 1'
        );
        $statement->execute(['seller_id' => $sellerId]);
        $seller = $statement->fetch();
        return $seller ?: null;
    }

    public function updateStatus(int $sellerId, string $status, string $reason, int $adminId): void
    {
        if (!in_array($status, ['approved', 'rejected', 'suspended'], true)) {
            throw new InvalidArgumentException('Trạng thái hồ sơ không hợp lệ.');
        }
        if ($status === 'rejected' && trim($reason) === '') {
            throw new InvalidArgumentException('Vui lòng nhập lý do từ chối hồ sơ.');
        }

        $reasonValue = trim($reason);
        $statement = $this->pdo->prepare(
            'UPDATE sellers
             SET status = :status,
                 rejection_reason = :reason,
                 reviewed_by = :admin_id,
                 reviewed_at = CURRENT_TIMESTAMP
             WHERE id = :seller_id'
        );
        $statement->execute([
            'status' => $status,
            'reason' => $status === 'approved' || $reasonValue === '' ? null : $reasonValue,
            'admin_id' => $adminId,
            'seller_id' => $sellerId,
        ]);
        if ($statement->rowCount() < 1 && $this->findRegistration($sellerId) === null) {
            throw new RuntimeException('Không tìm thấy hồ sơ doanh nghiệp.');
        }
    }
}
