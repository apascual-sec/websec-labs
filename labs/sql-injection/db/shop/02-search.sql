-- What the product search reads.
DROP DATABASE IF EXISTS shop_search;
CREATE DATABASE shop_search CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_search;

CREATE TABLE products AS SELECT id, name, price, tagline FROM shop_core.products;

CREATE TABLE promo_codes (
    id          INT PRIMARY KEY,
    code        VARCHAR(60)  NOT NULL,
    percent_off INT          NOT NULL,
    note        VARCHAR(120) NOT NULL
);
INSERT INTO promo_codes VALUES
(1,'WELCOME10',10,'newsletter sign-up'),
(2,'THOCK15',15,'spring sale, expired'),
(3,'@@FLAG:search@@',100,'staff purchases only, do not share');
