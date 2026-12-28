-- Visitor tracking. The site looks the visitor cookie up here on every page.
DROP DATABASE IF EXISTS shop_analytics;
CREATE DATABASE shop_analytics CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_analytics;

CREATE TABLE visitors (
    vid        CHAR(16) PRIMARY KEY,
    visits     INT  NOT NULL,
    first_seen DATE NOT NULL
);
INSERT INTO visitors VALUES
('4c1e9a0b7d25f3e8',14,'2026-10-02'),
('9f02b7c41ad86e53',3,'2026-11-19'),
('e7a43d1f08c6b925',41,'2026-06-30');

CREATE TABLE ad_partners (
    id              INT PRIMARY KEY,
    name            VARCHAR(40) NOT NULL,
    postback_secret VARCHAR(60) NOT NULL
);
INSERT INTO ad_partners VALUES
(1,'keebfeed','pb_6e1937c16adf4ef842e7'),
(2,'clickhaus','@@FLAG:visitor-cookie@@'),
(3,'adnexum','pb_f9b9a46f19b34fdcedaa');
