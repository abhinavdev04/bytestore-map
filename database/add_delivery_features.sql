-- Run once on an existing database to add the delivery person and saved map point features
ALTER TABLE employee ADD COLUMN IF NOT EXISTS role VARCHAR(20) NOT NULL DEFAULT 'staff';
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS delivery_person_id INT NULL,
    ADD COLUMN IF NOT EXISTS delivery_date DATE NULL,
    ADD COLUMN IF NOT EXISTS delivery_response VARCHAR(20) NULL;
ALTER TABLE customer_address
    ADD COLUMN IF NOT EXISTS delivery_lat DECIMAL(10,7) NULL,
    ADD COLUMN IF NOT EXISTS delivery_lng DECIMAL(10,7) NULL;
