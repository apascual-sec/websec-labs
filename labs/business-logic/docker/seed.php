<?php
/**
 * Builds the market's database from scratch. Run by the entrypoint on every start, as the web
 * user, with the flags of this container in LAB_FLAGS (JSON: challenge id => flag).
 */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';

$flags = json_decode((string) getenv('LAB_FLAGS'), true) ?: [];

@unlink(DB_FILE);
db()->exec(<<<SQL
CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL);
CREATE TABLE sessions (token TEXT PRIMARY KEY, user_id INTEGER NOT NULL, created INTEGER NOT NULL);
CREATE TABLE wallets (user_id INTEGER NOT NULL, stall TEXT NOT NULL, cents INTEGER NOT NULL, PRIMARY KEY (user_id, stall));
CREATE TABLE baskets (user_id INTEGER NOT NULL, stall TEXT NOT NULL, sku TEXT NOT NULL, qty INTEGER NOT NULL, PRIMARY KEY (user_id, stall, sku));
CREATE TABLE notes (user_id INTEGER NOT NULL, stall TEXT NOT NULL, k TEXT NOT NULL, v TEXT NOT NULL, PRIMARY KEY (user_id, stall, k));
CREATE TABLE orders (id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL, stall TEXT NOT NULL, lines TEXT NOT NULL, total INTEGER NOT NULL, status TEXT NOT NULL, extra TEXT NOT NULL DEFAULT '', created INTEGER NOT NULL);
CREATE TABLE giftcards (code TEXT PRIMARY KEY, cents INTEGER NOT NULL, used INTEGER NOT NULL, owner INTEGER NOT NULL);
CREATE TABLE secrets (k TEXT PRIMARY KEY, v TEXT NOT NULL);
INSERT INTO orders (id, user_id, stall, lines, total, status, created) VALUES (4100, 0, 'price', '[]', 0, 'paid', 0);
SQL);
foreach ($flags as $stall => $flag) {
    q('INSERT INTO secrets (k, v) VALUES (?, ?)', [$stall, $flag]);
}
echo "[business-logic] market ready\n";
