USE dac_san_vinh_long;

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS delivered_at DATETIME NULL AFTER delivery_estimated_at;

CREATE TABLE IF NOT EXISTS invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_code VARCHAR(40) NOT NULL UNIQUE,
  order_id INT NOT NULL UNIQUE,
  issued_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_invoices_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO settings(setting_key,setting_value)
VALUES ('delivery_eta_hours','48')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);

DELETE h
FROM order_status_history h
JOIN orders o ON o.id=h.order_id
WHERE h.created_at=o.created_at
  AND h.delivery_status<>'created'
  AND h.note IN (
    'Khởi tạo trạng thái giao hàng',
    'Đơn hàng đã được xác nhận',
    'Đơn hàng đang được đóng gói',
    'Đơn hàng đang được vận chuyển',
    'Đơn hàng đã được giao thành công',
    'Đơn hàng đã bị hủy'
  );

SET @delivery_eta_hours = COALESCE(
  (SELECT CAST(setting_value AS UNSIGNED)
   FROM settings
   WHERE setting_key='delivery_eta_hours'
   LIMIT 1),
  48
);

UPDATE orders o
SET o.delivery_shipping_started_at=(
      SELECT MIN(h.created_at)
      FROM order_status_history h
      WHERE h.order_id=o.id
        AND h.delivery_status IN ('shipping','delivering')
        AND h.created_at>o.created_at
    ),
    o.delivery_estimated_at=DATE_ADD((
      SELECT MIN(h.created_at)
      FROM order_status_history h
      WHERE h.order_id=o.id
        AND h.delivery_status IN ('shipping','delivering')
        AND h.created_at>o.created_at
    ), INTERVAL @delivery_eta_hours HOUR)
WHERE o.status IN ('shipping','delivering')
  AND EXISTS (
    SELECT 1
    FROM order_status_history h
    WHERE h.order_id=o.id
      AND h.delivery_status IN ('shipping','delivering')
      AND h.created_at>o.created_at
  );

UPDATE orders o
SET o.delivery_shipping_started_at=NULL,
    o.delivery_estimated_at=NULL
WHERE o.status IN ('new','confirmed','processing')
   OR (
     o.status IN ('shipping','delivering')
     AND NOT EXISTS (
       SELECT 1
       FROM order_status_history h
       WHERE h.order_id=o.id
         AND h.delivery_status IN ('shipping','delivering')
         AND h.created_at>o.created_at
     )
   );

UPDATE orders o
SET o.delivered_at=COALESCE(
  (
    SELECT MAX(h.created_at)
    FROM order_status_history h
    WHERE h.order_id=o.id
      AND h.delivery_status='delivered'
      AND h.created_at>o.created_at
  ),
  CASE WHEN o.delivery_updated_at>o.created_at THEN o.delivery_updated_at ELSE NULL END
)
WHERE o.status='completed'
  AND o.delivered_at IS NULL
  AND (
    EXISTS (
      SELECT 1
      FROM order_status_history h
      WHERE h.order_id=o.id
        AND h.delivery_status='delivered'
        AND h.created_at>o.created_at
    )
    OR o.delivery_updated_at>o.created_at
  );

INSERT INTO invoices(invoice_code,order_id,issued_at)
SELECT CONCAT('HD-',DATE_FORMAT(o.delivered_at,'%Y%m%d'),'-',LPAD(o.id,8,'0')),
       o.id,
       o.delivered_at
FROM orders o
WHERE o.status='completed'
  AND o.delivered_at IS NOT NULL
ON DUPLICATE KEY UPDATE order_id=VALUES(order_id);
