USE dac_san_vinh_long;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS date_of_birth DATE NULL AFTER phone;

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS coupon_code VARCHAR(50) NULL AFTER discount,
  ADD COLUMN IF NOT EXISTS shipping_discount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER shipping_fee;
