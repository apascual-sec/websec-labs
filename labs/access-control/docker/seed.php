<?php
/**
 * Builds Callsheet's database from scratch. Run by the entrypoint on every start, as the web
 * user, with the flags of this container in LAB_FLAGS (JSON: challenge id => flag).
 */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';

$flags = json_decode((string) getenv('LAB_FLAGS'), true) ?: [];
$flag  = fn(string $id): string => (string) ($flags[$id] ?? 'FLAG{bac_unset}');

@unlink(DB_FILE);
db()->exec(<<<SQL
CREATE TABLE members (
    id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL, name TEXT NOT NULL,
    phone TEXT NOT NULL DEFAULT '', bio TEXT NOT NULL DEFAULT '', role TEXT NOT NULL DEFAULT 'volunteer',
    clearance INTEGER NOT NULL DEFAULT 1, door_code TEXT NOT NULL DEFAULT '', joined TEXT NOT NULL DEFAULT '');
CREATE TABLE sessions (token TEXT PRIMARY KEY, member_id INTEGER NOT NULL, created INTEGER NOT NULL);
CREATE TABLE shifts (id INTEGER PRIMARY KEY, member_id INTEGER NOT NULL, day TEXT NOT NULL, slot TEXT NOT NULL, task TEXT NOT NULL);
CREATE TABLE secrets (k TEXT PRIMARY KEY, v TEXT NOT NULL);
SQL);

$nobody = password_hash(bin2hex(random_bytes(12)), PASSWORD_BCRYPT, ['cost' => 4]);
$company = [
    // username, name, role, clearance, joined
    ['mbeaumont',  'Margaux Beaumont',  'director',  4, '2009'],
    ['tosei',      'Tobias Osei',       'manager',   4, '2014'],
    ['ilindgren',  'Ingrid Lindgren',   'manager',   4, '2018'],
    ['pnakamura',  'Priya Nakamura',    'finance',   2, '2016'],
    ['hvoss',      'Henrik Voss',       'caretaker', 4, '2003'],
    ['dkowalczyk', 'Dmitri Kowalczyk',  'crew',      3, '2019'],
    ['smarlowe',   'Saskia Marlowe',    'crew',      3, '2020'],
    ['jfontaine',  'Jules Fontaine',    'crew',      2, '2022'],
    ['baalto',     'Benedikt Aalto',    'crew',      2, '2023'],
    ['nabara',     'Nia Abara',         'crew',      2, '2024'],
    ['rtindall',   'Rufus Tindall',     'volunteer', 1, '2025'],
    ['esharp',     'Elodie Sharp',      'volunteer', 1, '2025'],
    ['kdoyle',     'Kwame Doyle',       'volunteer', 1, '2026'],
    ['awhitcombe', 'Agnes Whitcombe',   'volunteer', 1, '2026'],
];
$days  = ['Thursday', 'Friday', 'Saturday', 'Sunday'];
$slots = ['Matinee', 'Evening'];
$tasks = ['Front of house: tear tickets', 'Sell programmes in the foyer', 'Prompt corner', 'Fly floor', 'Dresser, stage left', 'Follow spot', 'Bar', 'Get-out'];
mt_srand(31337);
foreach ($company as [$username, $name, $role, $clearance, $joined]) {
    q('INSERT INTO members (username, password, name, phone, role, clearance, door_code, joined) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
      [$username, $nobody, $name, '07700 9' . mt_rand(10000, 99999), $role, $clearance,
       $role === 'caretaker' ? $flag('oldapi') : ($role === 'volunteer' ? '' : (string) mt_rand(1000, 9999)), $joined]);
    $id = (int) db()->lastInsertId();
    for ($n = 0; $n < 2; $n++) {
        q('INSERT INTO shifts (member_id, day, slot, task) VALUES (?, ?, ?, ?)',
          [$id, $days[mt_rand(0, 3)], $slots[mt_rand(0, 1)], $tasks[mt_rand(0, count($tasks) - 1)]]);
    }
}
foreach (['panel', 'cookie', 'clearance', 'redirect', 'verb', 'network', 'rewrite', 'promote', 'office'] as $name) {
    q('INSERT INTO secrets (k, v) VALUES (?, ?)', [$name, $flag($name)]);
}
echo '[access-control] database ready: ', count($company), " members\n";
