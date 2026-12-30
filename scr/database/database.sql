-- Mo rong co so du lieu cho tai khoan nguoi ban va quan ly san pham.
-- Chay sau database/dac_san_vinh_long.sql tren database dac_san_vinh_long.
-- Day la migration bo sung, KHONG xoa database hay cac bang du lieu hien co.
-- Tai khoan mau dung mat khau "password"; chi dung cho moi truong do an.

USE dac_san_vinh_long;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET default_storage_engine = InnoDB;

-- Them vai tro seller vao bang roles hien co.
INSERT IGNORE INTO roles (name) VALUES ('seller');

-- Moi tai khoan seller co mot ho so doanh nghiep.
CREATE TABLE IF NOT EXISTS sellers (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    business_name VARCHAR(180) NOT NULL,
    tax_code VARCHAR(13) NOT NULL,
    business_license_number VARCHAR(80) NOT NULL,
    representative_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    district VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    description TEXT NULL,
    logo_path VARCHAR(255) NULL,
    license_file_path VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'suspended') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT NULL,
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sellers_user_id (user_id),
    UNIQUE KEY uq_sellers_tax_code (tax_code),
    UNIQUE KEY uq_sellers_license_number (business_license_number),
    KEY idx_sellers_status_created (status, created_at),
    KEY idx_sellers_district (district),
    CONSTRAINT fk_sellers_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_sellers_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_sellers_tax_code
        CHECK (tax_code REGEXP '^[0-9]{10}([0-9]{3})?$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bo sung truong phuc vu san pham cua nhieu nguoi ban.
-- seller_id de NULL de giu nguyen cac san pham cu chua gan nguoi ban.
ALTER TABLE products
    ADD COLUMN seller_id INT NULL AFTER id,
    ADD COLUMN unit VARCHAR(30) NOT NULL DEFAULT 'sản phẩm' AFTER stock,
    ADD COLUMN expiry_date DATE NULL AFTER unit,
    ADD COLUMN seller_visibility ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible' AFTER status,
    ADD COLUMN deleted_at DATETIME NULL AFTER seller_visibility,
    ADD KEY idx_products_seller_listing (seller_id, deleted_at, seller_visibility),
    ADD CONSTRAINT fk_products_seller
        FOREIGN KEY (seller_id) REFERENCES sellers (id) ON DELETE RESTRICT,
    ADD CONSTRAINT chk_products_price_positive CHECK (price > 0),
    ADD CONSTRAINT chk_products_stock_nonnegative CHECK (stock >= 0);

-- product_images da ton tai trong schema goc; moi anh lien ket voi products.id.
-- Anh co sort_order nho nhat la anh dai dien; is_primary duoc giu tuong thich.

-- Luu tung lan thay doi ton kho, ke ca so luong truoc va sau cap nhat.
CREATE TABLE IF NOT EXISTS stock_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT NOT NULL,
    old_quantity INT NOT NULL,
    new_quantity INT NOT NULL,
    changed_by INT NULL,
    reason VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_stock_logs_product_created (product_id, created_at),
    KEY idx_stock_logs_changed_by (changed_by),
    CONSTRAINT fk_stock_logs_product
        FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT,
    CONSTRAINT fk_stock_logs_user
        FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_stock_logs_quantities CHECK (old_quantity >= 0 AND new_quantity >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ba tai khoan doanh nghiep mau. Mat khau mau: password.
-- Hash bcrypt ben duoi duoc password_verify() chap nhan.
INSERT IGNORE INTO users (role_id, full_name, email, phone, password_hash, address, is_active)
SELECT r.id, 'Đại diện Công ty Nông sản Năm Roi', 'namroi@example.vn',
       '0901000001', '$2y$10$QPApwApvkH1R9CuIsRg7ZuZ7TQZw7Jjfobu4m/TJQxYYhhBPQtrAa',
       'Bình Minh, Vĩnh Long', 1
FROM roles r WHERE r.name = 'seller';

INSERT IGNORE INTO users (role_id, full_name, email, phone, password_hash, address, is_active)
SELECT r.id, 'Đại diện Hợp tác xã Tam Bình', 'tambinh@example.vn',
       '0901000002', '$2y$10$QPApwApvkH1R9CuIsRg7ZuZ7TQZw7Jjfobu4m/TJQxYYhhBPQtrAa',
       'Tam Bình, Vĩnh Long', 1
FROM roles r WHERE r.name = 'seller';

INSERT IGNORE INTO users (role_id, full_name, email, phone, password_hash, address, is_active)
SELECT r.id, 'Đại diện Cơ sở Đặc sản Vĩnh Long', 'dacsan@example.vn',
       '0901000003', '$2y$10$QPApwApvkH1R9CuIsRg7ZuZ7TQZw7Jjfobu4m/TJQxYYhhBPQtrAa',
       'Thành phố Vĩnh Long', 1
FROM roles r WHERE r.name = 'seller';

INSERT IGNORE INTO sellers
    (user_id, business_name, tax_code, business_license_number, representative_name,
     phone, district, address, description, logo_path, license_file_path, status,
     rejection_reason, reviewed_by, reviewed_at)
SELECT u.id, 'Công ty Nông sản Năm Roi', '1501234567', 'GP-DK-0001',
       'Nguyễn Văn An', '0901000001', 'Bình Minh', 'Phường Cái Vồn, thị xã Bình Minh',
       'Chuyên trái cây đặc sản Vĩnh Long, tuyển chọn trực tiếp tại vườn.',
       NULL, 'uploads/sellers/demo-license-namroi.pdf', 'approved', NULL,
       (SELECT admin_user.id FROM users admin_user
        JOIN roles admin_role ON admin_role.id = admin_user.role_id
        WHERE admin_role.name = 'admin' ORDER BY admin_user.id LIMIT 1),
       CURRENT_TIMESTAMP
FROM users u WHERE u.email = 'namroi@example.vn';

INSERT IGNORE INTO sellers
    (user_id, business_name, tax_code, business_license_number, representative_name,
     phone, district, address, description, logo_path, license_file_path, status,
     rejection_reason, reviewed_by, reviewed_at)
SELECT u.id, 'Hợp tác xã Nông nghiệp Tam Bình', '1501234567890', 'GP-DK-0002',
       'Trần Thị Bình', '0901000002', 'Tam Bình', 'Xã Mỹ Lộc, huyện Tam Bình',
       'Liên kết nhà vườn địa phương và cung cấp nông sản theo mùa.',
       NULL, 'uploads/sellers/demo-license-tambinh.pdf', 'approved', NULL,
       (SELECT admin_user.id FROM users admin_user
        JOIN roles admin_role ON admin_role.id = admin_user.role_id
        WHERE admin_role.name = 'admin' ORDER BY admin_user.id LIMIT 1),
       CURRENT_TIMESTAMP
FROM users u WHERE u.email = 'tambinh@example.vn';

INSERT IGNORE INTO sellers
    (user_id, business_name, tax_code, business_license_number, representative_name,
     phone, district, address, description, logo_path, license_file_path, status)
SELECT u.id, 'Cơ sở Đặc sản Vĩnh Long', '1509876543', 'GP-DK-0003',
       'Lê Văn Cường', '0901000003', 'Vĩnh Long', 'Phường 1, thành phố Vĩnh Long',
       'Cơ sở chế biến và kinh doanh đặc sản địa phương.',
       NULL, 'uploads/sellers/demo-license-dacsan.pdf', 'pending'
FROM users u WHERE u.email = 'dacsan@example.vn';

-- San pham mau gan cho hai doanh nghiep da duoc duyet.
-- Slug va SKU rieng de khong trung cac san pham co san trong schema goc.
INSERT IGNORE INTO categories (name, slug, is_active, sort_order)
VALUES ('Đặc sản chế biến', 'dac-san-che-bien', 1, 12);

INSERT IGNORE INTO products
    (category_id, brand_id, name, slug, sku, origin, price, stock,
     short_description, description, status, seller_id, unit, expiry_date,
     seller_visibility)
SELECT c.id, NULL, 'Bưởi Năm Roi - Nông sản Năm Roi', 'buoi-nam-roi-namroi',
       'SELLER-NR-001', 'Bình Minh, Vĩnh Long', 85000, 25,
       'Bưởi Năm Roi tuyển chọn tại vùng trồng Bình Minh.',
       'Trái cây đặc sản Vĩnh Long; đóng gói và giao hàng theo đơn đặt mua.',
       'active', s.id, 'kg', NULL, 'visible'
FROM categories c
JOIN sellers s ON s.tax_code = '1501234567'
WHERE c.slug = 'trai-cay-tuoi';

INSERT IGNORE INTO products
    (category_id, brand_id, name, slug, sku, origin, price, stock,
     short_description, description, status, seller_id, unit, expiry_date,
     seller_visibility)
SELECT c.id, NULL, 'Cam sành Tam Bình - Nông sản Năm Roi', 'cam-sanh-tam-binh-namroi',
       'SELLER-NR-002', 'Tam Bình, Vĩnh Long', 32000, 40,
       'Cam sành trồng tại Tam Bình, Vĩnh Long.',
       'Cam được lựa chọn theo mùa; giá bán tính theo kilogram.',
       'active', s.id, 'kg', NULL, 'visible'
FROM categories c
JOIN sellers s ON s.tax_code = '1501234567'
WHERE c.slug = 'trai-cay-tuoi';

INSERT IGNORE INTO products
    (category_id, brand_id, name, slug, sku, origin, price, stock,
     short_description, description, status, seller_id, unit, expiry_date,
     seller_visibility)
SELECT c.id, NULL, 'Chôm chôm Bình Hòa Phước', 'chom-chom-binh-hoa-phuoc-demo',
       'SELLER-TB-001', 'Bình Hòa Phước, Long Hồ, Vĩnh Long', 45000, 18,
       'Chôm chôm tươi từ vùng cù lao Bình Hòa Phước.',
       'Đặc sản trái cây theo mùa của huyện Long Hồ.',
       'active', s.id, 'kg', NULL, 'visible'
FROM categories c
JOIN sellers s ON s.tax_code = '1501234567890'
WHERE c.slug = 'trai-cay-tuoi';

INSERT IGNORE INTO products
    (category_id, brand_id, name, slug, sku, origin, price, stock,
     short_description, description, status, seller_id, unit, expiry_date,
     seller_visibility)
SELECT c.id, NULL, 'Khoai lang tím Bình Tân', 'khoai-lang-tim-binh-tan-demo',
       'SELLER-TB-002', 'Bình Tân, Vĩnh Long', 18000, 60,
       'Khoai lang tím trồng tại huyện Bình Tân.',
       'Nông sản địa phương, bán theo kilogram.',
       'active', s.id, 'kg', NULL, 'visible'
FROM categories c
JOIN sellers s ON s.tax_code = '1501234567890'
WHERE c.slug = 'gao-va-nong-san';

INSERT IGNORE INTO products
    (category_id, brand_id, name, slug, sku, origin, price, stock,
     short_description, description, status, seller_id, unit, expiry_date,
     seller_visibility)
SELECT c.id, NULL, 'Nem Vĩnh Long - Hợp tác xã Tam Bình', 'nem-vinh-long-tam-binh-demo',
       'SELLER-TB-003', 'Vĩnh Long', 50000, 30,
       'Nem đặc sản Vĩnh Long, đóng gói tiện lợi.',
       'Đặc sản chế biến; hạn sử dụng cần được cập nhật theo lô hàng thực tế.',
       'active', s.id, 'hộp', NULL, 'visible'
FROM categories c
JOIN sellers s ON s.tax_code = '1501234567890'
WHERE c.slug = 'dac-san-che-bien';

-- Anh dai dien cho cac san pham mau cua nguoi ban.
INSERT INTO product_images (product_id, image_url, is_primary, sort_order)
SELECT p.id, 'assets/images/products/buoi-nam-roi.jpg', 1, 1
FROM products p
WHERE p.sku = 'SELLER-NR-001'
  AND NOT EXISTS (SELECT 1 FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1);

INSERT INTO product_images (product_id, image_url, is_primary, sort_order)
SELECT p.id, 'assets/images/products/cam-sanh-tam-binh.jpg', 1, 1
FROM products p
WHERE p.sku = 'SELLER-NR-002'
  AND NOT EXISTS (SELECT 1 FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1);

INSERT INTO product_images (product_id, image_url, is_primary, sort_order)
SELECT p.id, 'assets/images/products/chom-chom-java.jpg', 1, 1
FROM products p
WHERE p.sku = 'SELLER-TB-001'
  AND NOT EXISTS (SELECT 1 FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1);

INSERT INTO product_images (product_id, image_url, is_primary, sort_order)
SELECT p.id, 'assets/images/products/khoai-lang-tim.jpg', 1, 1
FROM products p
WHERE p.sku = 'SELLER-TB-002'
  AND NOT EXISTS (SELECT 1 FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1);

INSERT INTO product_images (product_id, image_url, is_primary, sort_order)
SELECT p.id, 'img/imgcacloaidokho/nemchuachay.jpg', 1, 1
FROM products p
WHERE p.sku = 'SELLER-TB-003'
  AND NOT EXISTS (SELECT 1 FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1);

-- Ghi nhan ton kho ban dau cho cac san pham mau (khong lap lai khi chay lai).
INSERT INTO stock_logs (product_id, old_quantity, new_quantity, changed_by, reason)
SELECT p.id, 0, p.stock, u.id, 'Tạo dữ liệu sản phẩm mẫu'
FROM products p
JOIN sellers s ON s.id = p.seller_id
JOIN users u ON u.id = s.user_id
WHERE p.sku IN (
    'SELLER-NR-001', 'SELLER-NR-002', 'SELLER-TB-001',
    'SELLER-TB-002', 'SELLER-TB-003'
)
AND NOT EXISTS (
    SELECT 1 FROM stock_logs log
    WHERE log.product_id = p.id AND log.reason = 'Tạo dữ liệu sản phẩm mẫu'
);
