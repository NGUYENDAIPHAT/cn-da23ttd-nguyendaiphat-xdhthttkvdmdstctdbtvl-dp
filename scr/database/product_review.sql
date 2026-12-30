-- Run once after database/database.sql to enable admin review for seller products.
-- Existing products remain approved so current listings are not hidden.
ALTER TABLE products
    ADD COLUMN review_status ENUM('pending', 'approved', 'rejected')
        NOT NULL DEFAULT 'approved' AFTER seller_visibility,
    ADD COLUMN review_rejection_reason TEXT NULL AFTER review_status;
