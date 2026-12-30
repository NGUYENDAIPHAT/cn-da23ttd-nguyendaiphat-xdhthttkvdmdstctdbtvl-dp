USE dac_san_vinh_long;

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS destination_lat DECIMAL(10,7) NULL AFTER tracking_code,
  ADD COLUMN IF NOT EXISTS destination_lng DECIMAL(10,7) NULL AFTER destination_lat,
  ADD COLUMN IF NOT EXISTS delivery_estimated_at DATETIME NULL AFTER destination_lng,
  ADD COLUMN IF NOT EXISTS delivery_shipping_started_at DATETIME NULL AFTER delivery_estimated_at;

UPDATE orders
SET delivery_estimated_at = DATE_ADD(created_at, INTERVAL 2 DAY)
WHERE delivery_estimated_at IS NULL;

UPDATE orders
SET delivery_shipping_started_at = COALESCE(
      (SELECT MIN(h.created_at)
       FROM order_status_history h
       WHERE h.order_id = orders.id AND h.delivery_status IN ('shipping', 'delivering')),
      delivery_updated_at,
      created_at
    ),
    delivery_estimated_at = DATE_ADD(COALESCE(
      (SELECT MIN(h.created_at)
       FROM order_status_history h
       WHERE h.order_id = orders.id AND h.delivery_status IN ('shipping', 'delivering')),
      delivery_updated_at,
      created_at
    ), INTERVAL 1 DAY)
WHERE delivery_status IN ('shipping', 'delivering')
  AND delivery_shipping_started_at IS NULL;
