-- Thockwell Trade: the reseller portal. One database, and an account that can also write
-- files, because the price-list export is produced by the database server itself.
DROP DATABASE IF EXISTS trade;
CREATE DATABASE trade CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE trade;

CREATE TABLE categories (
    id   INT PRIMARY KEY,
    name VARCHAR(40) NOT NULL
);
INSERT INTO categories VALUES (1,'Keycaps'),(2,'Switches'),(3,'Keyboards'),(4,'Accessories');

CREATE TABLE trade_prices (
    sku         VARCHAR(20)  PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL,
    moq         INT          NOT NULL,
    unit_price  DECIMAL(8,2) NOT NULL,
    category_id INT          NOT NULL
);
INSERT INTO trade_prices VALUES
('TW-KC-TIDE','Tidewater',10,58.00,1),('TW-KC-PLUM','Plum Sake',10,61.00,1),('TW-KC-MOSS','Moss & Bone',10,58.00,1),
('TW-KC-NEON','Arcade Night',10,64.50,1),('TW-KC-CITR','Citrus Peel',10,51.50,1),('TW-KC-MONO','Typeset',20,43.00,1),
('TW-KC-ROSE','Rosewater',10,54.50,1),('TW-KC-FERN','Fernhouse',10,60.00,1),
('TW-SW-BUTR','Butter linear, 70 pcs',25,21.00,2),('TW-SW-PEBL','Pebble tactile, 70 pcs',25,23.50,2),
('TW-SW-CLIK','Cricket clicky, 70 pcs',25,19.50,2),('TW-SW-HUSH','Hush silent linear, 70 pcs',25,27.00,2),
('TW-SW-OAKT','Oak heavy tactile, 70 pcs',25,25.50,2),('TW-SW-FIZZ','Fizz speed linear, 70 pcs',25,22.00,2),
('TW-KB-ALT65','Alto 65 barebones kit',5,104.00,3),('TW-KB-BAR75','Baritone 75 gasket kit',5,132.00,3),
('TW-KB-PIC40','Piccolo 40 ortholinear',5,83.00,3),('TW-KB-TEN80','Tenor TKL aluminium',3,181.00,3),
('TW-KB-NUMP','Tally numpad',10,48.00,3),
('TW-AC-COIL','Coiled aviator cable',20,17.50,4),('TW-AC-MATW','Topography desk mat',20,21.00,4),
('TW-AC-LUBE','Switch lube kit',30,10.50,4),('TW-AC-PULL','Keycap and switch puller',50,4.80,4),
('TW-AC-FOAM','Case foam kit, 65%',30,8.20,4);

CREATE TABLE resellers (
    id       INT PRIMARY KEY,
    email    VARCHAR(120) NOT NULL UNIQUE,
    company  VARCHAR(80)  NOT NULL,
    password VARCHAR(255) NOT NULL
);
INSERT INTO resellers VALUES
(1,'buying@keebhaven.test','Keeb Haven','$2y$10$6fq0fX0OTiIIBSvaPla/ZugmycfTLJo8DdGyV8lSQiQ7qm1eyK5BW'),
(2,'orders@typewell.test','Typewell Studio','$2y$10$PyrHZW9n1BuhSeonivVXCe83FXyQIhvQutzD7tsduPWr04UcwKdPq');

CREATE OR REPLACE USER 'trade_app'@'localhost' IDENTIFIED BY '@@PW:trade_app@@' WITH MAX_STATEMENT_TIME 10;
GRANT SELECT ON trade.* TO 'trade_app'@'localhost';
GRANT FILE ON *.* TO 'trade_app'@'localhost';
FLUSH PRIVILEGES;
