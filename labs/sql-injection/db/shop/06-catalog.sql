-- The category listing (the page with the "Sort by" menu) and the store settings.
DROP DATABASE IF EXISTS shop_catalog;
CREATE DATABASE shop_catalog CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_catalog;

CREATE TABLE products AS SELECT id, name, price, tagline, category, created_at FROM shop_core.products;

CREATE TABLE settings (
    k VARCHAR(60)  PRIMARY KEY,
    v VARCHAR(120) NOT NULL
);
INSERT INTO settings VALUES
('mail.from','hello@thockwell.test'),
('payments.webhook_secret','@@FLAG:sort@@'),
('store.currency','EUR'),
('store.free_shipping_over','120');
