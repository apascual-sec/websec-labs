-- Page views, for the "Shop pulse" page.
DROP DATABASE IF EXISTS shop_traffic;
CREATE DATABASE shop_traffic CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_traffic;

CREATE TABLE pageviews (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    path    VARCHAR(190) NOT NULL,
    agent   VARCHAR(600) NOT NULL,
    seen_at DATETIME     NOT NULL
);
INSERT INTO pageviews (path, agent, seen_at) VALUES
('/shop?cat=keycaps','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/19.1 Safari/605.1.15', NOW() - INTERVAL 26 MINUTE),
('/product?id=8','Mozilla/5.0 (X11; Linux x86_64; rv:141.0) Gecko/20100101 Firefox/141.0', NOW() - INTERVAL 19 MINUTE),
('/product?id=16','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NOW() - INTERVAL 15 MINUTE),
('/search?q=tactile','Mozilla/5.0 (iPhone; CPU iPhone OS 19_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/19.2 Mobile/15E148 Safari/604.1', NOW() - INTERVAL 11 MINUTE),
('/product?id=12','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', NOW() - INTERVAL 8 MINUTE),
('/shop?cat=keyboards&sort=price','Mozilla/5.0 (Linux; Android 16; Pixel 10) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', NOW() - INTERVAL 5 MINUTE),
('/product?id=4','Mozilla/5.0 (X11; Linux x86_64; rv:141.0) Gecko/20100101 Firefox/141.0', NOW() - INTERVAL 2 MINUTE);

CREATE TABLE dashboards (
    id          INT PRIMARY KEY,
    name        VARCHAR(60) NOT NULL,
    share_token VARCHAR(60) NOT NULL
);
INSERT INTO dashboards VALUES
(1,'Weekly traffic, board pack','@@FLAG:shop-pulse@@'),
(2,'Campaign: winter drop','dsh_2f9c81aa07');
