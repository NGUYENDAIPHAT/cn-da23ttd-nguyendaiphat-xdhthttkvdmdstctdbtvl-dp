USE dac_san_vinh_long;

ALTER TABLE orders
  MODIFY COLUMN status ENUM('new','confirmed','processing','shipping','delivering','completed','cancelled') NULL DEFAULT 'new',
  ADD COLUMN IF NOT EXISTS delivery_progress DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER delivery_shipping_started_at,
  ADD COLUMN IF NOT EXISTS delivery_route_json LONGTEXT NULL AFTER delivery_progress;

ALTER TABLE order_status_history
  MODIFY COLUMN delivery_status ENUM('created','confirmed','packing','shipping','delivering','delivered','cancelled') NOT NULL,
  ADD COLUMN IF NOT EXISTS changed_by INT NULL AFTER location;

UPDATE order_status_history h
JOIN orders o ON o.id=h.order_id
SET h.delivery_status='created',
    h.note='Đơn hàng đã được tạo'
WHERE h.delivery_status='packing'
  AND h.note LIKE 'Đơn hàng đã được tạo%'
  AND h.created_at=o.created_at;

INSERT INTO order_status_history(order_id,delivery_status,note,created_at)
SELECT o.id,'created','Đơn hàng đã được tạo',o.created_at
FROM orders o
WHERE NOT EXISTS (
  SELECT 1 FROM order_status_history h
  WHERE h.order_id=o.id AND h.delivery_status='created'
);

INSERT INTO order_status_history(order_id,delivery_status,note,created_at)
SELECT o.id,
       CASE
         WHEN o.status='confirmed' THEN 'confirmed'
         WHEN o.status='processing' THEN 'packing'
         WHEN o.status='shipping' THEN CASE WHEN o.delivery_status='delivering' THEN 'delivering' ELSE 'shipping' END
         WHEN o.status='delivering' THEN 'delivering'
         WHEN o.status='completed' THEN 'delivered'
         WHEN o.status='cancelled' THEN 'cancelled'
       END,
       CASE
         WHEN o.status='confirmed' THEN 'Đơn hàng đã được xác nhận'
         WHEN o.status='processing' THEN 'Đơn hàng đang được đóng gói'
         WHEN o.status IN ('shipping','delivering') THEN 'Đơn hàng đang được vận chuyển'
         WHEN o.status='completed' THEN 'Đơn hàng đã được giao thành công'
         WHEN o.status='cancelled' THEN 'Đơn hàng đã bị hủy'
       END,
       COALESCE(o.delivery_updated_at,o.created_at)
FROM orders o
WHERE o.status IN ('confirmed','processing','shipping','delivering','completed','cancelled')
  AND NOT EXISTS (
    SELECT 1 FROM order_status_history h
    WHERE h.order_id=o.id
      AND h.delivery_status=CASE
        WHEN o.status='confirmed' THEN 'confirmed'
        WHEN o.status='processing' THEN 'packing'
        WHEN o.status='shipping' THEN CASE WHEN o.delivery_status='delivering' THEN 'delivering' ELSE 'shipping' END
        WHEN o.status='delivering' THEN 'delivering'
        WHEN o.status='completed' THEN 'delivered'
        WHEN o.status='cancelled' THEN 'cancelled'
      END
  );

UPDATE orders
SET delivery_progress = CASE
  WHEN status='completed' THEN 100
  WHEN status='delivering' THEN 85
  WHEN status='shipping' THEN 20
  WHEN status='cancelled' AND delivery_status='delivered' THEN 100
  WHEN status='cancelled' AND delivery_status='delivering' THEN 85
  WHEN status='cancelled' AND delivery_status='shipping'
       AND delivery_shipping_started_at IS NOT NULL AND delivery_estimated_at IS NOT NULL
    THEN GREATEST(20,LEAST(80,20 + GREATEST(0,LEAST(1,
      TIMESTAMPDIFF(SECOND,delivery_shipping_started_at,COALESCE(delivery_updated_at,CURRENT_TIMESTAMP))
      / GREATEST(3600,TIMESTAMPDIFF(SECOND,delivery_shipping_started_at,delivery_estimated_at))
    )) * 60))
  WHEN status='cancelled' AND delivery_status='shipping' THEN 20
  ELSE 0
END
WHERE delivery_progress=0;
