-- Parcels, for the order tracker.
DROP DATABASE IF EXISTS shop_shipping;
CREATE DATABASE shop_shipping CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_shipping;

CREATE TABLE shipments (
    ref     VARCHAR(20) PRIMARY KEY,
    status  VARCHAR(40) NOT NULL,
    carrier VARCHAR(40) NOT NULL,
    eta     VARCHAR(40) NOT NULL
);
INSERT INTO shipments VALUES
('TW-10482','Out for delivery','SwiftParcel','Today, before 18:00'),
('TW-10479','In transit','SwiftParcel','Tuesday 29 December'),
('TW-10466','Delivered','NordPost','Delivered on 22 December'),
('TW-10451','Label created','NordPost','Waiting for pick-up'),
('TW-10390','Returned to sender','SwiftParcel','Refund issued');

CREATE TABLE carrier_portals (
    carrier  VARCHAR(40) PRIMARY KEY,
    username VARCHAR(40) NOT NULL,
    password VARCHAR(60) NOT NULL
);
INSERT INTO carrier_portals VALUES
('NordPost','thockwell-ops','np-Vault-8841'),
('SwiftParcel','thockwell-ops','@@FLAG:order-tracker@@');
