<?php
/**
 * Builds the hotel's accounts from scratch. Run by the entrypoint on every start, as the web
 * user, with the flags of this container in LAB_FLAGS (JSON: challenge id => flag).
 */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';

$flags = json_decode((string) getenv('LAB_FLAGS'), true) ?: [];

@unlink(DB_FILE);
db()->exec(<<<SQL
CREATE TABLE accounts (door TEXT NOT NULL, username TEXT NOT NULL, password TEXT NOT NULL, data TEXT NOT NULL DEFAULT '', PRIMARY KEY (door, username));
CREATE TABLE sessions (token TEXT PRIMARY KEY, door TEXT NOT NULL, username TEXT NOT NULL, stage TEXT NOT NULL, code TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE secrets (k TEXT PRIMARY KEY, v TEXT NOT NULL);
CREATE TABLE strikes (door TEXT NOT NULL, who TEXT NOT NULL, count INTEGER NOT NULL, until INTEGER NOT NULL, PRIMARY KEY (door, who));
CREATE TABLE resets (token TEXT PRIMARY KEY, door TEXT NOT NULL, username TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE mail (id INTEGER PRIMARY KEY, door TEXT NOT NULL, rcpt TEXT NOT NULL, subject TEXT NOT NULL, body TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE tickets (id TEXT PRIMARY KEY, username TEXT NOT NULL, passed INTEGER NOT NULL, created INTEGER NOT NULL);
SQL);
foreach ($flags as $door => $flag) {
    q('INSERT INTO secrets (k, v) VALUES (?, ?)', [$door, $flag]);
}

$strong = fn(): string => bin2hex(random_bytes(12));
$add    = function (string $door, string $username, string $password, string $data = '', int $cost = 5): void {
    q('INSERT INTO accounts (door, username, password, data) VALUES (?, ?, ?, ?)', [$door, $username, password_hash($password, PASSWORD_BCRYPT, ['cost' => $cost]), $data]);
};

$add('wifi', 'installer', 'halyard-setup');                       // the factory account, never changed

$add('rota', 'gideon', 'thunder');                                // in every list of common passwords
foreach (['ines', 'cormac', 'petra', 'hamish'] as $name) {
    $add('rota', $name, $strong());
}

// Housekeeping hashes its passwords properly (cost 10), which takes a moment to check.
$add('housekeeping', 'marisol', 'ginger', '', 10);
foreach (['delphine', 'ines'] as $name) {
    $add('housekeeping', $name, $strong(), '', 10);
}

$add('cellar', 'sommelier', 'matrix');
$add('frontdesk', 'porter', 'midnight-oil');
$add('safe', 'duty-manager', 'anchor-chain');

foreach (['commodore' => '1998-06-01', 'stroke' => '2011-04-09', 'bowman' => '2015-09-21', 'cox' => '2019-01-13', 'ferrylass' => '2022-07-30'] as $name => $since) {
    $add('lounge', $name, $strong(), $since);
}

$add('bookings', 'reservations', $strong());
$add('payroll', 'bursar', $strong());
$add('office', 'leonora.vance', $strong(), (string) json_encode(['question' => 'ship', 'answer' => $strong()]));

echo "[authentication] accounts ready\n";
