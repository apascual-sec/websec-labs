-- Customer accounts.
DROP DATABASE IF EXISTS shop_accounts;
CREATE DATABASE shop_accounts CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_accounts;

CREATE TABLE customers (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(190) NOT NULL UNIQUE,
    email      VARCHAR(190) NOT NULL,
    password   VARCHAR(255) NOT NULL,
    heard_from VARCHAR(40)  NOT NULL DEFAULT 'other',
    tier       VARCHAR(20)  NOT NULL DEFAULT 'standard',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO customers (username, email, password, heard_from, tier, created_at) VALUES
('maya','maya@fernhill.test','$2y$10$PyrHZW9n1BuhSeonivVXCe83FXyQIhvQutzD7tsduPWr04UcwKdPq','friend','standard','2026-08-14 19:22:10'),
('tomasz','tomasz.w@kielce.test','$2y$10$bC.uBGua4Mzr.e.KbdCI4uKWPoXHynEVwFip648Gas7uekMNHg9AS','search','standard','2026-09-03 08:41:55'),
('hollis','hollis@longgate.test','$2y$10$pb2sNbq9t2s/Fv4/mLTGtugJWqVCeS7X6uz4T7ISEBfNGhZdQLEtm','social','standard','2026-10-27 22:05:31'),
('ines.v','ines@thockwell.test','$2y$10$YNLko4u4SJS68661HiCkw.t2GM.QISxmhr2oPLNM5QDrqoT5RilKu','other','insider','2026-02-01 10:00:00');

CREATE TABLE insider_drops (
    id          INT PRIMARY KEY,
    title       VARCHAR(80) NOT NULL,
    unlock_code VARCHAR(60) NOT NULL,
    opens_on    DATE        NOT NULL
);
INSERT INTO insider_drops VALUES
(1,'Fernhouse, round two','@@FLAG:signup@@','2027-01-09'),
(2,'Tenor TKL in cobalt','TENOR-COBALT-44','2027-02-14');
