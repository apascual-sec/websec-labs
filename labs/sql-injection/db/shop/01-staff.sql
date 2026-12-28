-- Back office accounts and the notice board.
DROP DATABASE IF EXISTS shop_staff;
CREATE DATABASE shop_staff CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_staff;

CREATE TABLE staff (
    id       INT PRIMARY KEY,
    username VARCHAR(40) NOT NULL UNIQUE,
    name     VARCHAR(80) NOT NULL,
    role     VARCHAR(20) NOT NULL,
    password CHAR(32)    NOT NULL
);
INSERT INTO staff VALUES
(1,'jonas.k','Jonas Keller','packer','6e1937c16adf4ef842e75a65669d4a0c'),
(2,'mireia','Mireia Sants','support','f9b9a46f19b34fdcedaae68852b43a60'),
(3,'dee.w','Dee Whitlock','packer','52867675cca001d41f0fa52e47cdd1cc'),
(4,'r.okafor','Rafael Okafor','manager','7141f58a57e1b8ce34ca294aab8e0c63');

CREATE TABLE notices (
    id       INT PRIMARY KEY,
    audience VARCHAR(20)  NOT NULL,
    title    VARCHAR(80)  NOT NULL,
    body     VARCHAR(255) NOT NULL
);
INSERT INTO notices VALUES
(1,'everyone','Courier cut-off','Last pick-up before the holidays is Thursday at 16:00. Anything packed later ships in January.'),
(2,'manager','Till float','Safe code for this week''s till float: @@FLAG:staff-signin@@'),
(3,'everyone','Packing tape','Paper tape only on keycap sets. The plastic one lifts the print on the boxes.');
