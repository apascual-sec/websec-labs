-- Order history, for "My orders".
DROP DATABASE IF EXISTS shop_orders;
CREATE DATABASE shop_orders CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_orders;

CREATE TABLE orders (
    ref       VARCHAR(20)  PRIMARY KEY,
    customer  VARCHAR(190) NOT NULL,
    total     VARCHAR(20)  NOT NULL,
    status    VARCHAR(40)  NOT NULL,
    placed_on VARCHAR(20)  NOT NULL
);
INSERT INTO orders VALUES
('TW-10482','maya','123.00','Out for delivery','2026-12-23'),
('TW-10311','maya','34.00','Delivered','2026-11-02'),
('TW-10479','tomasz','259.00','In transit','2026-12-22'),
('TW-10466','hollis','98.00','Delivered','2026-12-17'),
('TW-10390','hollis','149.00','Returned','2026-12-01');

CREATE TABLE gift_cards (
    code      VARCHAR(60)  PRIMARY KEY,
    balance   DECIMAL(8,2) NOT NULL,
    issued_to VARCHAR(80)  NOT NULL
);
INSERT INTO gift_cards VALUES
('GC-7Q2M-XK41',25.00,'maya'),
('GC-P0LD-93RV',50.00,'newsletter raffle'),
('@@FLAG:my-orders@@',500.00,'unassigned, kept for the trade show');
