-- The catalogue every page of the shop reads. Nothing here is injectable: the pages that use
-- it go through prepared statements. The other databases copy what they need from this one.
DROP DATABASE IF EXISTS shop_core;
CREATE DATABASE shop_core CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE shop_core;

CREATE TABLE products (
    id          INT PRIMARY KEY,
    sku         VARCHAR(20)  NOT NULL UNIQUE,
    name        VARCHAR(80)  NOT NULL,
    category    VARCHAR(20)  NOT NULL,
    price       DECIMAL(8,2) NOT NULL,
    tagline     VARCHAR(140) NOT NULL,
    description TEXT         NOT NULL,
    c1          CHAR(7)      NOT NULL,
    c2          CHAR(7)      NOT NULL,
    c3          CHAR(7)      NOT NULL,
    created_at  DATE         NOT NULL
);

INSERT INTO products VALUES
( 1,'TW-KC-TIDE','Tidewater','keycaps',89.00,'Deep navy alphas with sea-glass modifiers.','Cherry-profile PBT set, 142 keys. Dye-sublimated legends that will not shine or fade, with enough extras to cover 40% boards up to full size.','#1F3A5F','#8FD3C8','#F2E3C6','2026-03-14'),
( 2,'TW-KC-PLUM','Plum Sake','keycaps',94.00,'Plum, blush and a splash of cream.','Doubleshot ABS, 1.5 mm walls, 151 keys. A warm set that looks best on silver and white cases.','#5B2A4E','#F4B8C5','#FFF3E0','2026-05-02'),
( 3,'TW-KC-MOSS','Moss & Bone','keycaps',89.00,'Olive alphas, bone modifiers, rust accents.','Cherry-profile PBT, 139 keys. Muted and a little military; pairs well with brass weights.','#59683A','#EDE6D3','#B5532E','2026-01-20'),
( 4,'TW-KC-NEON','Arcade Night','keycaps',99.00,'Black caps, magenta and cyan legends.','Doubleshot ABS with translucent legends for RGB boards, 155 keys including a full novelty row.','#16161D','#FF3EA5','#39D5FF','2026-08-09'),
( 5,'TW-KC-CITR','Citrus Peel','keycaps',79.00,'Orange, lemon and white. Loud on purpose.','PBT dye-sub in MT3-style sculpted profile, 126 keys. Tall, scooped and very comfortable.','#FF8A1F','#FFD84D','#FFFFFF','2026-06-18'),
( 6,'TW-KC-MONO','Typeset','keycaps',69.00,'White on black, black on white. Nothing else.','Cherry-profile PBT, 132 keys. Centred legends set in a geometric sans. The one that goes with everything.','#F5F5F2','#1B1B1F','#9A9AA3','2025-11-30'),
( 7,'TW-KC-ROSE','Rosewater','keycaps',84.00,'Soft pink alphas on warm grey.','PBT dye-sub, 140 keys. Includes pink and grey spacebars from 6u to 7u.','#F7A8B8','#FFFFFF','#8E8A93','2026-04-11'),
( 8,'TW-KC-FERN','Fernhouse','keycaps',92.00,'Greenhouse green with terracotta pots.','Cherry-profile doubleshot ABS, 148 keys, with six botanical novelties.','#2F7D4F','#F3EBD8','#D2693C','2026-09-01'),
( 9,'TW-SW-BUTR','Butter linear, 70 pcs','switches',34.00,'Smooth, 55 g, long pole. Thock included.','Factory-lubed linear with a POM stem and nylon housing. 3.5 mm travel, bottoms out at 62 g.','#FFD84D','#F6F2E6','#2B2B33','2026-02-08'),
(10,'TW-SW-PEBL','Pebble tactile, 70 pcs','switches',38.00,'A rounded bump right at the top.','Medium tactile, 63 g, with a polycarbonate top for brighter LEDs. No pre-travel.','#4FB6A6','#EDEFF1','#2B2B33','2026-03-27'),
(11,'TW-SW-CLIK','Cricket clicky, 70 pcs','switches',32.00,'Click bar, not click jacket. Crisp.','Clicky switch with a bar mechanism: a clean click on the way down and on the way up. 60 g.','#3F7BFF','#F2F5FF','#2B2B33','2025-12-12'),
(12,'TW-SW-HUSH','Hush silent linear, 70 pcs','switches',44.00,'For the open-plan office and the 2 a.m. session.','Dampened stem rails on a 48 g linear. About as loud as a membrane board, and much nicer.','#B9A5FF','#F4F1FF','#2B2B33','2026-07-04'),
(13,'TW-SW-OAKT','Oak heavy tactile, 70 pcs','switches',41.00,'78 g and a bump you have to mean.','Heavy tactile for people who rest their fingers on the keys. Long spring, no wobble.','#8B5E3C','#EFE6DA','#2B2B33','2026-05-21'),
(14,'TW-SW-FIZZ','Fizz speed linear, 70 pcs','switches',36.00,'1.1 mm actuation. Blink and you typed it.','Short-travel linear, 45 g, aimed at games. Comes lubed; films not needed.','#FF8FB1','#FFF1F5','#2B2B33','2026-08-23'),
(15,'TW-KB-ALT65','Alto 65 barebones kit','keyboards',149.00,'65%, hot-swap, gasket mount. Start here.','Polycarbonate case, FR4 plate, south-facing hot-swap PCB with QMK and VIA. Add your own switches and caps.','#EDE6D3','#59683A','#B5532E','2026-02-25'),
(16,'TW-KB-BAR75','Baritone 75 gasket kit','keyboards',189.00,'75% with a knob and a proper function row.','CNC aluminium case, PC plate, poron gaskets, rotary encoder. Wired USB-C, 1000 Hz.','#1F3A5F','#8FD3C8','#F2E3C6','2026-06-06'),
(17,'TW-KB-PIC40','Piccolo 40 ortholinear','keyboards',119.00,'Forty-seven keys in a grid. You will adapt.','Ortholinear 40% with a 2u spacebar option. Low-profile aluminium case, hot-swap PCB.','#F7A8B8','#FFFFFF','#8E8A93','2025-10-19'),
(18,'TW-KB-TEN80','Tenor TKL aluminium','keyboards',259.00,'Tenkeyless, 2.1 kg, top mount.','Anodised aluminium case with a brass weight. Solder or hot-swap PCB, WKL and WK plates in the box.','#16161D','#FF3EA5','#39D5FF','2026-09-15'),
(19,'TW-KB-NUMP','Tally numpad','keyboards',69.00,'The numpad your 65% left behind.','21-key hot-swap numpad with layers for macros. Matches the Alto and Baritone cases.','#FF8A1F','#FFD84D','#FFFFFF','2026-04-29'),
(20,'TW-AC-COIL','Coiled aviator cable','accessories',29.00,'USB-C, 1.5 m, detachable connector.','Double-sleeved paracord coil with a five-pin aviator connector. Pick the colour that matches your set.','#FF3EA5','#16161D','#39D5FF','2026-01-09'),
(21,'TW-AC-MATW','Topography desk mat, 900 x 400','accessories',35.00,'Contour lines for your whole desk.','Stitched edge, 4 mm natural rubber base, machine washable. Big enough for a TKL and a mouse.','#2F7D4F','#F3EBD8','#D2693C','2026-03-03'),
(22,'TW-AC-LUBE','Switch lube kit','accessories',18.00,'Everything for a lazy Sunday of lubing.','5 ml of thin lubricant, a fine brush, a stem holder and a switch opener for MX-style housings.','#B9A5FF','#F4F1FF','#2B2B33','2025-12-01'),
(23,'TW-AC-PULL','Keycap and switch puller','accessories',9.00,'Two tools in one handle.','Wire keycap puller on one end, steel switch puller on the other. It lives in your desk drawer.','#3F7BFF','#F2F5FF','#2B2B33','2025-09-22'),
(24,'TW-AC-FOAM','Case foam kit, 65%','accessories',14.00,'Fills the hollow, kills the ping.','Pre-cut PE and poron sheets for 65% cases: switch pad, plate foam and case foam.','#8B5E3C','#EFE6DA','#2B2B33','2026-07-17');
