-- The warehouse runs on PostgreSQL. The storefront only asks it one thing: is this SKU on the shelf?
DROP DATABASE IF EXISTS warehouse;
DROP ROLE IF EXISTS wh_api;
CREATE ROLE wh_api LOGIN PASSWORD '@@PW:wh_api@@';
ALTER ROLE wh_api SET statement_timeout = '8s';
CREATE DATABASE warehouse;
REVOKE ALL ON DATABASE warehouse FROM PUBLIC;
GRANT CONNECT ON DATABASE warehouse TO wh_api;
\connect warehouse

CREATE TABLE stock (
    sku     text PRIMARY KEY,
    bin     text NOT NULL,
    on_hand integer NOT NULL
);
INSERT INTO stock VALUES
('TW-KC-TIDE','A-14',32),('TW-KC-PLUM','A-15',0),('TW-KC-MOSS','A-16',14),('TW-KC-NEON','A-17',58),
('TW-KC-CITR','A-18',7),('TW-KC-MONO','A-19',120),('TW-KC-ROSE','A-20',0),('TW-KC-FERN','A-21',41),
('TW-SW-BUTR','B-02',210),('TW-SW-PEBL','B-03',96),('TW-SW-CLIK','B-04',64),('TW-SW-HUSH','B-05',0),
('TW-SW-OAKT','B-06',33),('TW-SW-FIZZ','B-07',150),
('TW-KB-ALT65','C-01',12),('TW-KB-BAR75','C-02',5),('TW-KB-PIC40','C-03',0),('TW-KB-TEN80','C-04',3),('TW-KB-NUMP','C-05',27),
('TW-AC-COIL','D-08',48),('TW-AC-MATW','D-09',19),('TW-AC-LUBE','D-10',75),('TW-AC-PULL','D-11',300),('TW-AC-FOAM','D-12',0);

CREATE TABLE api_clients (
    name   text PRIMARY KEY,
    secret text NOT NULL
);
INSERT INTO api_clients VALUES
('storefront','wh_5d0e7a31c9b2'),
('pickup-kiosk','@@FLAG:pickup-api@@'),
('packing-bench','wh_81f4c06de27a');

GRANT SELECT ON stock, api_clients TO wh_api;
