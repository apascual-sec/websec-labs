<?php
/**
 * Builds Gatefold from scratch: the members' database, the pressing plant's key table and a
 * fresh set of signing keys for every room. Run by the entrypoint on every start, as the web
 * user, with the flags of this container in LAB_FLAGS (JSON: challenge id => flag).
 */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';
require '/srv/app/lib/jwt.php';

$flags = json_decode((string) getenv('LAB_FLAGS'), true) ?: [];

@unlink(DB_FILE);
db()->exec(<<<SQL
CREATE TABLE members (id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL, joined TEXT NOT NULL DEFAULT '');
CREATE TABLE sessions (token TEXT PRIMARY KEY, member_id INTEGER NOT NULL, created INTEGER NOT NULL);
CREATE TABLE secrets (k TEXT PRIMARY KEY, v TEXT NOT NULL);
SQL);
foreach ($flags as $room => $flag) {
    q('INSERT INTO secrets (k, v) VALUES (?, ?)', [$room, $flag]);
}

$keys = KEYS;
foreach (['hs', 'archive', 'boxoffice', 'radio', 'tourbus', 'club'] as $folder) {
    @mkdir("$keys/$folder", 0750, true);
}
$random = fn(): string => bin2hex(random_bytes(24));
foreach (['listening', 'swap', 'mailing'] as $room) {
    file_put_contents("$keys/hs/$room.key", $random());
}
file_put_contents("$keys/hs/shop.key", 'sunshine');             // the first password that came to mind
file_put_contents("$keys/archive/2023-b.key", $random());
file_put_contents("$keys/archive/2024-a.key", $random());

@unlink('/var/lib/labapp/plant.db');
$plant = new PDO('sqlite:/var/lib/labapp/plant.db');
$plant->exec('CREATE TABLE signing_keys (kid TEXT PRIMARY KEY, secret TEXT NOT NULL)');
$plant->prepare('INSERT INTO signing_keys (kid, secret) VALUES (?, ?), (?, ?)')->execute(['plant-1', $random(), 'plant-2', $random()]);

foreach (['boxoffice', 'radio', 'tourbus', 'club'] as $owner) {
    $pair = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    if ($pair === false) {
        fwrite(STDERR, "[jwt] could not generate an RSA key: " . openssl_error_string() . "\n");
        exit(1);
    }
    openssl_pkey_export($pair, $private);
    file_put_contents("$keys/$owner/private.pem", $private);
    file_put_contents("$keys/$owner/public.pem", openssl_pkey_get_details($pair)['key']);
}
echo "[jwt] database and keys ready\n";
