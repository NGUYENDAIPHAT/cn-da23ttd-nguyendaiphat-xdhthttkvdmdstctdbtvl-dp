<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/SellerProduct.php';
require_once __DIR__ . '/../includes/seller_uploads.php';

final class SellerProductController
{
    private SellerProduct $productModel;

    public function __construct(PDO $pdo)
    {
        $this->productModel = new SellerProduct($pdo);
    }

    public function dashboard(): array
    {
        [$sellerId] = $this->requireApprovedSeller();
        return $this->productModel->dashboard($sellerId);
    }

    public function listings(): array
    {
        [$sellerId] = $this->requireApprovedSeller();
        $error = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!verify_csrf()) {
                http_response_code(400);
                $error = 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
            } else {
                try {
                    $this->handleListingAction($sellerId);
                    header('Location: products.php?saved=1');
                    exit;
                } catch (InvalidArgumentException|RuntimeException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }

        $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        if (mb_strlen($search, 'UTF-8') > 100) {
            $search = mb_substr($search, 0, 100, 'UTF-8');
        }
        $categoryId = filter_var($_GET['category'] ?? 0, FILTER_VALIDATE_INT);
        $categoryId = $categoryId !== false && $categoryId > 0 ? $categoryId : 0;
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $page !== false && $page > 0 ? min($page, 100000) : 1;
        $categories = $this->productModel->categories();
        $listing = $this->productModel->listings($sellerId, $search, $categoryId, $status, $page);
        if ($page > $listing['pages']) {
            $page = $listing['pages'];
            $listing = $this->productModel->listings($sellerId, $search, $categoryId, $status, $page);
        }

        return [
            'error' => $error,
            'items' => $listing['items'],
            'total' => $listing['total'],
            'pages' => $listing['pages'],
            'page' => $page,
            'search' => $search,
            'category_id' => $categoryId,
            'status' => $status,
            'categories' => $categories,
            'saved' => isset($_GET['saved']),
        ];
    }

    public function productForm(): array
    {
        [$sellerId, $userId] = $this->requireApprovedSeller();
        $productId = filter_var($_GET['id'] ?? $_POST['product_id'] ?? 0, FILTER_VALIDATE_INT);
        $productId = $productId !== false && $productId > 0 ? $productId : 0;
        $product = $productId > 0 ? $this->productModel->findOwned($productId, $sellerId) : null;
        if ($productId > 0 && $product === null) {
            http_response_code(404);
            return $this->emptyFormData('Không tìm thấy sản phẩm thuộc tài khoản của bạn.', $sellerId);
        }

        $error = '';
        $values = $this->productValues($_POST, $product);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!verify_csrf()) {
                http_response_code(400);
                $error = 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
            } else {
                $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : 'save';
                if ($action === 'remove_image') {
                    try {
                        return $this->removeProductImage($productId, $sellerId);
                    } catch (InvalidArgumentException|RuntimeException $exception) {
                        $error = $exception->getMessage();
                    }
                }

                if ($error === '') {
                    $errors = $this->validateProduct($values);
                    if ($errors !== []) {
                        $error = implode(' ', $errors);
                    } else {
                    $savedPaths = [];
                    try {
                        $imagePaths = $this->saveProductImages($savedPaths);
                        if ($productId > 0) {
                            $this->productModel->update($productId, $sellerId, $values, $imagePaths);
                        } else {
                            $productId = $this->productModel->create($values, $imagePaths, $sellerId, $userId);
                        }
                        header('Location: product-form.php?id=' . $productId . '&saved=1');
                        exit;
                    } catch (RuntimeException $exception) {
                        $this->deleteSavedFiles($savedPaths);
                        $error = $exception->getMessage();
                    } catch (Throwable $exception) {
                        $this->deleteSavedFiles($savedPaths);
                        throw $exception;
                    }
                    }
                }
            }
        }

        return [
            'error' => $error,
            'values' => $values,
            'product' => $product,
            'images' => $product ? $this->productModel->images((int)$product['id']) : [],
            'categories' => $this->productModel->categories(),
            'districts' => (require __DIR__ . '/../config/seller.php')['districts'],
            'supplier_company' => $this->productModel->businessName($sellerId),
            'saved' => isset($_GET['saved']),
            'seller_id' => $sellerId,
            'not_found' => false,
        ];
    }

    public function stockPage(): array
    {
        [$sellerId, $userId] = $this->requireApprovedSeller();
        $productId = filter_var($_GET['id'] ?? $_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId === null || $productId < 1) {
            http_response_code(400);
            return ['error' => 'Mã sản phẩm không hợp lệ.', 'product' => null, 'history' => [], 'saved' => false];
        }
        $product = $this->productModel->findOwned((int)$productId, $sellerId);
        if ($product === null) {
            http_response_code(404);
            return [
                'error' => 'Không tìm thấy sản phẩm thuộc tài khoản của bạn.',
                'product' => null,
                'history' => [],
                'saved' => false,
            ];
        }

        $error = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!verify_csrf()) {
                http_response_code(400);
                $error = 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
            } else {
                $action = is_string($_POST['stock_action'] ?? null) ? $_POST['stock_action'] : '';
                $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_INT);
                $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
                if ($amount === false || $amount < 1 || mb_strlen($reason, 'UTF-8') > 500) {
                    $error = 'Số lượng phải là số nguyên dương và ghi chú tối đa 500 ký tự.';
                } else {
                    try {
                        $this->productModel->adjustStock(
                            (int)$productId,
                            $sellerId,
                            $userId,
                            $action,
                            $amount,
                            $reason
                        );
                        header('Location: stock.php?id=' . (int)$productId . '&saved=1');
                        exit;
                    } catch (InvalidArgumentException|RuntimeException $exception) {
                        $error = $exception->getMessage();
                    }
                }
            }
        }

        return [
            'error' => $error,
            'product' => $product,
            'history' => $this->productModel->stockHistory((int)$productId, $sellerId),
            'saved' => isset($_GET['saved']),
        ];
    }

    private function handleListingAction(int $sellerId): void
    {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1) {
            throw new InvalidArgumentException('Mã sản phẩm không hợp lệ.');
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        if ($action === 'delete') {
            $this->productModel->softDelete((int)$productId, $sellerId);
            return;
        }
        if ($action === 'visibility') {
            $visibility = is_string($_POST['visibility'] ?? null) ? $_POST['visibility'] : '';
            $this->productModel->setVisibility((int)$productId, $sellerId, $visibility);
            return;
        }
        throw new InvalidArgumentException('Thao tác sản phẩm không hợp lệ.');
    }

    private function removeProductImage(int $productId, int $sellerId): array
    {
        $imageId = filter_var($_POST['image_id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId < 1 || $imageId === false || $imageId < 1) {
            throw new InvalidArgumentException('Ảnh sản phẩm không hợp lệ.');
        }
        $removedPaths = $this->productModel->removeImages($productId, $sellerId, [(int)$imageId]);
        foreach ($removedPaths as $path) {
            delete_seller_upload($path);
        }
        header('Location: product-form.php?id=' . $productId . '&saved=1');
        exit;
    }

    private function productValues(array $input, ?array $product): array
    {
        $getString = static function (string $key, string $fallback = '') use ($input): string {
            return is_string($input[$key] ?? null) ? trim($input[$key]) : $fallback;
        };
        return [
            'name' => $getString('name', (string)($product['name'] ?? '')),
            'category_id' => $getString('category_id', (string)($product['category_id'] ?? '')),
            'price' => $getString('price', (string)($product['price'] ?? '')),
            'unit' => $getString('unit', (string)($product['unit'] ?? 'kg')),
            'stock' => $getString('stock', (string)($product['stock'] ?? '0')),
            'origin' => $getString('origin', (string)($product['origin'] ?? '')),
            'description' => $getString('description', (string)($product['description'] ?? '')),
            'expiry_date' => $getString('expiry_date', (string)($product['expiry_date'] ?? '')),
        ];
    }

    private function validateProduct(array &$values): array
    {
        $errors = [];
        $nameLength = mb_strlen($values['name'], 'UTF-8');
        if ($nameLength < 2 || $nameLength > 180) {
            $errors[] = 'Tên sản phẩm phải từ 2 đến 180 ký tự.';
        }

        $categoryId = filter_var($values['category_id'], FILTER_VALIDATE_INT);
        $validCategories = array_map(
            'intval',
            array_column($this->productModel->categories(), 'id')
        );
        if ($categoryId === false || !in_array($categoryId, $validCategories, true)) {
            $errors[] = 'Vui lòng chọn danh mục đang hoạt động.';
        } else {
            $values['category_id'] = (int)$categoryId;
        }

        if (!is_numeric($values['price']) || !is_finite((float)$values['price']) || (float)$values['price'] <= 0 || (float)$values['price'] > 9999999999.99) {
            $errors[] = 'Giá bán phải lớn hơn 0 và nằm trong giới hạn cho phép.';
        } else {
            $values['price'] = number_format((float)$values['price'], 2, '.', '');
        }

        $stock = filter_var($values['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0 || $stock > 2147483647) {
            $errors[] = 'Tồn kho phải là số nguyên không âm.';
        } else {
            $values['stock'] = (int)$stock;
        }

        $allowedUnits = ['kg', 'hộp', 'túi', 'trái', 'quả', 'gói', 'chai', 'hũ', 'thùng', 'lốc', 'phần', 'sản phẩm'];
        if (!in_array($values['unit'], $allowedUnits, true)) {
            $errors[] = 'Đơn vị tính không hợp lệ.';
        }
        $districts = (require __DIR__ . '/../config/seller.php')['districts'];
        if (!in_array($values['origin'], $districts, true)) {
            $errors[] = 'Vui lòng chọn xuất xứ thuộc tỉnh Vĩnh Long mới.';
        }
        if (mb_strlen($values['description'], 'UTF-8') < 2 || mb_strlen($values['description'], 'UTF-8') > 5000) {
            $errors[] = 'Mô tả sản phẩm phải từ 2 đến 5.000 ký tự.';
        }
        if ($values['expiry_date'] !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $values['expiry_date']);
            if (!$date || $date->format('Y-m-d') !== $values['expiry_date']) {
                $errors[] = 'Hạn sử dụng không đúng định dạng ngày.';
            }
        }

        return $errors;
    }

    private function saveProductImages(array &$savedPaths): array
    {
        $files = $_FILES['images'] ?? null;
        if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
            return [];
        }
        $fileCount = count($files['name']);
        if ($fileCount > 10) {
            throw new RuntimeException('Mỗi lần chỉ được tải lên tối đa 10 ảnh.');
        }

        $config = require __DIR__ . '/../config/seller.php';
        $paths = [];
        for ($index = 0; $index < $fileCount; $index++) {
            $file = [
                'name' => $files['name'][$index] ?? '',
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ];
            if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $path = save_seller_upload($file, $config['product_image_mime_types'] ?? $config['logo_mime_types']);
            if ($path !== null) {
                $paths[] = $path;
                $savedPaths[] = $path;
            }
        }
        return $paths;
    }

    private function deleteSavedFiles(array $paths): void
    {
        foreach ($paths as $path) {
            delete_seller_upload((string)$path);
        }
    }

    private function emptyFormData(string $error, int $sellerId): array
    {
        return [
            'error' => $error,
            'values' => $this->productValues([], null),
            'product' => null,
            'images' => [],
            'categories' => $this->productModel->categories(),
            'districts' => (require __DIR__ . '/../config/seller.php')['districts'],
            'supplier_company' => $this->productModel->businessName($sellerId),
            'saved' => false,
            'seller_id' => $sellerId,
            'not_found' => true,
        ];
    }

    private function requireApprovedSeller(): array
    {
        if (($_SESSION['role'] ?? null) !== 'seller') {
            header('Location: login.php');
            exit;
        }
        if (!checkSeller()) {
            header('Location: index.php');
            exit;
        }
        return [(int)$_SESSION['seller_id'], (int)$_SESSION['user_id']];
    }
}
