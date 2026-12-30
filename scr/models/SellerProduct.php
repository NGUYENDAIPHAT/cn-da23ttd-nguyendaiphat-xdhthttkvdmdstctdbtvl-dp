<?php
declare(strict_types=1);

final class SellerProduct
{
    public function __construct(private PDO $pdo)
    {
    }

    public function categories(): array
    {
        return $this->pdo->query(
            'SELECT id, name FROM categories WHERE is_active = 1 ORDER BY sort_order, name'
        )->fetchAll();
    }

    public function businessName(int $sellerId): string
    {
        $statement = $this->pdo->prepare(
            'SELECT business_name FROM sellers WHERE id = :seller_id LIMIT 1'
        );
        $statement->execute(['seller_id' => $sellerId]);
        return (string)$statement->fetchColumn();
    }

    public function dashboard(int $sellerId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) AS product_count,
                    COALESCE(SUM(stock > 0 AND stock < 10), 0) AS low_stock_count,
                    COALESCE(SUM(stock = 0), 0) AS out_of_stock_count
             FROM products
             WHERE seller_id = :seller_id AND deleted_at IS NULL'
        );
        $statement->execute(['seller_id' => $sellerId]);
        $totals = $statement->fetch() ?: [];
        return [
            'product_count' => (int)($totals['product_count'] ?? 0),
            'low_stock_count' => (int)($totals['low_stock_count'] ?? 0),
            'out_of_stock_count' => (int)($totals['out_of_stock_count'] ?? 0),
        ];
    }

    public function listings(
        int $sellerId,
        string $search,
        int $categoryId,
        string $status,
        int $page,
        int $perPage = 10
    ): array {
        $conditions = ['p.seller_id = :seller_id', 'p.deleted_at IS NULL'];
        $parameters = ['seller_id' => $sellerId];

        if ($search !== '') {
            $conditions[] = 'p.name LIKE :search';
            $parameters['search'] = '%' . $search . '%';
        }
        if ($categoryId > 0) {
            $conditions[] = 'p.category_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }

        $statusConditions = [
            'visible' => 'p.seller_visibility = \'visible\'',
            'hidden' => 'p.seller_visibility = \'hidden\'',
            'active' => 'p.status = \'active\'',
            'inactive' => 'p.status = \'inactive\'',
            'out_of_stock' => 'p.stock = 0',
            'low_stock' => 'p.stock > 0 AND p.stock < 10',
        ];
        if (isset($statusConditions[$status])) {
            $conditions[] = $statusConditions[$status];
        }

        $where = implode(' AND ', $conditions);
        $countStatement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM products p WHERE ' . $where
        );
        $countStatement->execute($parameters);
        $total = (int)$countStatement->fetchColumn();
        $offset = ($page - 1) * $perPage;

        $statement = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name,
                    (SELECT pi.image_url
                     FROM product_images pi
                     WHERE pi.product_id = p.id
                     ORDER BY pi.is_primary DESC, pi.sort_order, pi.id
                     LIMIT 1) AS image_url
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE ' . $where . '
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset
        );
        $statement->execute($parameters);

        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public function findOwned(int $productId, int $sellerId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = :product_id
               AND p.seller_id = :seller_id
               AND p.deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute(['product_id' => $productId, 'seller_id' => $sellerId]);
        $product = $statement->fetch();
        return $product ?: null;
    }

    public function images(int $productId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, image_url, is_primary
             FROM product_images
             WHERE product_id = :product_id
             ORDER BY is_primary DESC, sort_order, id'
        );
        $statement->execute(['product_id' => $productId]);
        return $statement->fetchAll();
    }

    public function create(array $data, array $imagePaths, int $sellerId, int $userId): int
    {
        $this->pdo->beginTransaction();
        try {
            $sku = 'S' . $sellerId . '-' . strtoupper(bin2hex(random_bytes(6)));
            $slug = $this->slug($data['name']) . '-' . strtolower(bin2hex(random_bytes(4)));
            $statement = $this->pdo->prepare(
                'INSERT INTO products
                    (seller_id, category_id, brand_id, name, slug, sku, origin, price,
                     sale_price, stock, short_description, description, status, unit,
                     expiry_date, seller_visibility, review_status, review_rejection_reason)
                 VALUES
                    (:seller_id, :category_id, NULL, :name, :slug, :sku, :origin, :price,
                     NULL, :stock, :short_description, :description, :status, :unit,
                     :expiry_date, \'visible\', \'pending\', NULL)'
            );
            $statement->execute([
                'seller_id' => $sellerId,
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'slug' => $slug,
                'sku' => $sku,
                'origin' => $data['origin'],
                'price' => $data['price'],
                'stock' => $data['stock'],
                'short_description' => $this->shortDescription($data['description']),
                'description' => $data['description'],
                'status' => $data['stock'] > 0 ? 'active' : 'inactive',
                'unit' => $data['unit'],
                'expiry_date' => $data['expiry_date'] !== '' ? $data['expiry_date'] : null,
            ]);
            $productId = (int)$this->pdo->lastInsertId();
            $this->insertImages($productId, $imagePaths);

            $logStatement = $this->pdo->prepare(
                'INSERT INTO stock_logs (product_id, old_quantity, new_quantity, changed_by, reason)
                 VALUES (:product_id, 0, :new_quantity, :changed_by, :reason)'
            );
            $logStatement->execute([
                'product_id' => $productId,
                'new_quantity' => $data['stock'],
                'changed_by' => $userId,
                'reason' => 'Tạo sản phẩm',
            ]);

            $this->pdo->commit();
            return $productId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function update(
        int $productId,
        int $sellerId,
        array $data,
        array $newImagePaths
    ): void {
        $this->pdo->beginTransaction();
        try {
            $existing = $this->ownedForUpdate($productId, $sellerId);
            if ($existing === null) {
                throw new RuntimeException('Không tìm thấy sản phẩm thuộc tài khoản của bạn.');
            }

            $slug = $this->slug($data['name']) . '-' . strtolower(bin2hex(random_bytes(4)));
            $statement = $this->pdo->prepare(
                'UPDATE products
                 SET category_id = :category_id,
                     name = :name,
                     slug = :slug,
                     origin = :origin,
                     price = :price,
                     stock = :stock,
                     short_description = :short_description,
                     description = :description,
                     status = :status,
                     unit = :unit,
                     expiry_date = :expiry_date,
                     review_status = \'pending\',
                     review_rejection_reason = NULL
                 WHERE id = :product_id AND seller_id = :seller_id AND deleted_at IS NULL'
            );
            $statement->execute([
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'slug' => $slug,
                'origin' => $data['origin'],
                'price' => $data['price'],
                'stock' => $existing['stock'],
                'short_description' => $this->shortDescription($data['description']),
                'description' => $data['description'],
                'status' => (int)$existing['stock'] > 0 ? 'active' : 'inactive',
                'unit' => $data['unit'],
                'expiry_date' => $data['expiry_date'] !== '' ? $data['expiry_date'] : null,
                'product_id' => $productId,
                'seller_id' => $sellerId,
            ]);
            $this->insertImages($productId, $newImagePaths);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function removeImages(int $productId, int $sellerId, array $imageIds): array
    {
        $this->pdo->beginTransaction();
        try {
            if ($this->ownedForUpdate($productId, $sellerId) === null) {
                throw new RuntimeException('Không tìm thấy sản phẩm thuộc tài khoản của bạn.');
            }

            $removedPaths = [];
            $select = $this->pdo->prepare(
                'SELECT pi.id, pi.image_url
                 FROM product_images pi
                 INNER JOIN products p ON p.id = pi.product_id
                 WHERE pi.id = :image_id
                   AND pi.product_id = :product_id
                   AND p.seller_id = :seller_id
                   AND p.deleted_at IS NULL
                 FOR UPDATE'
            );
            $delete = $this->pdo->prepare(
                'DELETE pi FROM product_images pi
                 INNER JOIN products p ON p.id = pi.product_id
                 WHERE pi.id = :image_id
                   AND pi.product_id = :product_id
                   AND p.seller_id = :seller_id
                   AND p.deleted_at IS NULL'
            );

            foreach ($imageIds as $imageId) {
                $select->execute([
                    'image_id' => $imageId,
                    'product_id' => $productId,
                    'seller_id' => $sellerId,
                ]);
                $image = $select->fetch();
                if (!$image) {
                    continue;
                }
                $delete->execute([
                    'image_id' => $imageId,
                    'product_id' => $productId,
                    'seller_id' => $sellerId,
                ]);
                $removedPaths[] = (string)$image['image_url'];
            }

            $remaining = $this->pdo->prepare(
                'SELECT id FROM product_images WHERE product_id = :product_id
                 ORDER BY is_primary DESC, sort_order, id FOR UPDATE'
            );
            $remaining->execute(['product_id' => $productId]);
            $remainingIds = array_map('intval', $remaining->fetchAll(PDO::FETCH_COLUMN));
            if ($remainingIds !== []) {
                $this->pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')
                    ->execute([$productId]);
                $this->pdo->prepare('UPDATE product_images SET is_primary = 1 WHERE id = ? AND product_id = ?')
                    ->execute([$remainingIds[0], $productId]);
            }
            if ($removedPaths !== []) {
                $this->pdo->prepare(
                    'UPDATE products
                     SET review_status = \'pending\', review_rejection_reason = NULL
                     WHERE id = :product_id AND seller_id = :seller_id AND deleted_at IS NULL'
                )->execute(['product_id' => $productId, 'seller_id' => $sellerId]);
            }

            $this->pdo->commit();
            return $removedPaths;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function setVisibility(int $productId, int $sellerId, string $visibility): void
    {
        if (!in_array($visibility, ['visible', 'hidden'], true)) {
            throw new InvalidArgumentException('Trạng thái hiển thị không hợp lệ.');
        }
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET seller_visibility = :visibility
             WHERE id = :product_id AND seller_id = :seller_id AND deleted_at IS NULL'
        );
        $statement->execute([
            'visibility' => $visibility,
            'product_id' => $productId,
            'seller_id' => $sellerId,
        ]);
        if ($statement->rowCount() !== 1 && $this->findOwned($productId, $sellerId) === null) {
            throw new RuntimeException('Không tìm thấy sản phẩm thuộc tài khoản của bạn.');
        }
    }

    public function softDelete(int $productId, int $sellerId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET deleted_at = CURRENT_TIMESTAMP, status = \'inactive\'
             WHERE id = :product_id AND seller_id = :seller_id AND deleted_at IS NULL'
        );
        $statement->execute(['product_id' => $productId, 'seller_id' => $sellerId]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Không tìm thấy sản phẩm thuộc tài khoản của bạn.');
        }
    }

    public function adjustStock(
        int $productId,
        int $sellerId,
        int $userId,
        string $action,
        int $amount,
        string $reason
    ): void {
        if (!in_array($action, ['add', 'subtract'], true) || $amount < 1) {
            throw new InvalidArgumentException('Số lượng thay đổi không hợp lệ.');
        }
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Vui lòng nhập lý do điều chỉnh tồn kho.');
        }

        $this->pdo->beginTransaction();
        try {
            $product = $this->ownedForUpdate($productId, $sellerId);
            if ($product === null) {
                throw new RuntimeException('Không tìm thấy sản phẩm thuộc tài khoản của bạn.');
            }

            $oldQuantity = (int)$product['stock'];
            $newQuantity = $action === 'add' ? $oldQuantity + $amount : $oldQuantity - $amount;
            if ($newQuantity < 0) {
                throw new InvalidArgumentException('Số lượng giảm không thể lớn hơn tồn kho hiện tại.');
            }
            if ($newQuantity > 2147483647) {
                throw new InvalidArgumentException('Tồn kho vượt quá giới hạn cho phép.');
            }

            $update = $this->pdo->prepare(
                'UPDATE products
                 SET stock = :stock, status = :status
                 WHERE id = :product_id AND seller_id = :seller_id AND deleted_at IS NULL'
            );
            $update->execute([
                'stock' => $newQuantity,
                'status' => $newQuantity > 0 ? 'active' : 'inactive',
                'product_id' => $productId,
                'seller_id' => $sellerId,
            ]);

            $log = $this->pdo->prepare(
                'INSERT INTO stock_logs
                    (product_id, old_quantity, new_quantity, changed_by, reason)
                 VALUES
                    (:product_id, :old_quantity, :new_quantity, :changed_by, :reason)'
            );
            $log->execute([
                'product_id' => $productId,
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity,
                'changed_by' => $userId,
                'reason' => trim($reason),
            ]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function stockHistory(int $productId, int $sellerId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT l.old_quantity, l.new_quantity, l.reason, l.created_at, u.full_name
             FROM stock_logs l
             INNER JOIN products p ON p.id = l.product_id
             LEFT JOIN users u ON u.id = l.changed_by
             WHERE l.product_id = :product_id AND p.seller_id = :seller_id
             ORDER BY l.created_at DESC, l.id DESC'
        );
        $statement->execute(['product_id' => $productId, 'seller_id' => $sellerId]);
        return $statement->fetchAll();
    }

    private function ownedForUpdate(int $productId, int $sellerId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, stock
             FROM products
             WHERE id = :product_id
               AND seller_id = :seller_id
               AND deleted_at IS NULL
             FOR UPDATE'
        );
        $statement->execute(['product_id' => $productId, 'seller_id' => $sellerId]);
        $product = $statement->fetch();
        return $product ?: null;
    }

    private function insertImages(int $productId, array $imagePaths): void
    {
        if ($imagePaths === []) {
            return;
        }

        $imageState = $this->pdo->prepare(
            'SELECT COUNT(*) AS image_count, COALESCE(MAX(sort_order), -1) AS max_sort_order
             FROM product_images WHERE product_id = :product_id'
        );
        $imageState->execute(['product_id' => $productId]);
        $currentImages = $imageState->fetch();
        $sortOrder = (int)$currentImages['max_sort_order'] + 1;
        $isPrimary = (int)$currentImages['image_count'] === 0;
        $statement = $this->pdo->prepare(
            'INSERT INTO product_images (product_id, image_url, is_primary, sort_order)
             VALUES (:product_id, :image_url, :is_primary, :sort_order)'
        );
        foreach ($imagePaths as $imagePath) {
            $statement->execute([
                'product_id' => $productId,
                'image_url' => $imagePath,
                'is_primary' => $isPrimary ? 1 : 0,
                'sort_order' => $sortOrder++,
            ]);
            $isPrimary = false;
        }
    }

    private function shortDescription(string $description): string
    {
        return mb_substr($description, 0, 500, 'UTF-8');
    }

    private function slug(string $value): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $slug = strtolower((string)$ascii);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        return trim($slug, '-') ?: 'san-pham';
    }
}
