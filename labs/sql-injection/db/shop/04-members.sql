-- The handle directory the sign-up form checks while you type.
DROP DATABASE IF EXISTS shop_members;
CREATE DATABASE shop_members CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_members;

CREATE TABLE members (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(190) NOT NULL UNIQUE,
    email    VARCHAR(190) NULL,
    api_key  VARCHAR(60)  NULL
);
INSERT INTO members (username, email, api_key) VALUES
('admin','admin@thockwell.test','@@FLAG:handle-check@@'),
('maya','maya@fernhill.test','tk_7aa0fe5700fd5a10a05a8464'),
('tomasz','tomasz.w@kielce.test',NULL),
('hollis','hollis@longgate.test',NULL),
('ines.v','ines@thockwell.test','tk_023e6105859252fd53f0840f');
