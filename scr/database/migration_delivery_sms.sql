USE dac_san_vinh_long;

ALTER TABLE orders
  MODIFY COLUMN delivery_status ENUM('packing','shipping','delivering','delivered') NOT NULL DEFAULT 'packing',
  ADD COLUMN IF NOT EXISTS delivery_updated_at TIMESTAMP NULL DEFAULT NULL AFTER delivery_status,
  ADD COLUMN IF NOT EXISTS courier_lat DECIMAL(10,7) NULL AFTER delivery_updated_at,
  ADD COLUMN IF NOT EXISTS courier_lng DECIMAL(10,7) NULL AFTER courier_lat,
  ADD COLUMN IF NOT EXISTS courier_name VARCHAR(100) NULL AFTER courier_lng,
  ADD COLUMN IF NOT EXISTS tracking_code VARCHAR(100) NULL AFTER courier_name;

UPDATE orders
SET delivery_status = CASE
    WHEN status='completed' THEN 'delivered'
    WHEN status='shipping' THEN 'shipping'
    ELSE 'packing'
END,
delivery_updated_at = COALESCE(delivery_updated_at, created_at);

CREATE TABLE IF NOT EXISTS order_status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  delivery_status ENUM('packing','shipping','delivering','delivered') NOT NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_status_history_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
  INDEX idx_order_status_history_order (order_id, created_at)
) ENGINE=InnoDB;

ALTER TABLE order_status_history
  MODIFY COLUMN delivery_status ENUM('packing','shipping','delivering','delivered') NOT NULL,
  ADD COLUMN IF NOT EXISTS location VARCHAR(255) NULL AFTER note;

INSERT INTO order_status_history(order_id,delivery_status,note,created_at)
SELECT o.id,o.delivery_status,'Khởi tạo trạng thái giao hàng',COALESCE(o.delivery_updated_at,o.created_at)
FROM orders o
WHERE NOT EXISTS (
  SELECT 1 FROM order_status_history h WHERE h.order_id=o.id
);

CREATE TABLE IF NOT EXISTS password_reset_otps (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  phone VARCHAR(20) NOT NULL,
  otp_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  verified_at DATETIME NULL,
  used_at DATETIME NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  resend_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_sent_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_password_reset_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_password_reset_phone_created(phone,created_at),
  INDEX idx_password_reset_expiry(expires_at)
) ENGINE=InnoDB;
