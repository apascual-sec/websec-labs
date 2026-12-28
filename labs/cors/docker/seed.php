<?php
/**
 * Builds Pigeonpost's database from scratch. Run by the entrypoint on every start, as the web
 * user, with the flags of this container in LAB_FLAGS (JSON: challenge id => flag).
 */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';

$flags = json_decode((string) getenv('LAB_FLAGS'), true) ?: [];
$flag  = fn(string $id): string => (string) ($flags[$id] ?? 'FLAG{cors_unset}');

@unlink(DB_FILE);
db()->exec(<<<SQL
CREATE TABLE members (
    id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL, display TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'customer', challenge TEXT NOT NULL DEFAULT '', plan TEXT NOT NULL DEFAULT 'Sparrow (free)',
    card TEXT NOT NULL DEFAULT '0000', sent INTEGER NOT NULL DEFAULT 0, api_key TEXT NOT NULL, sending_key TEXT NOT NULL,
    invoice_token TEXT NOT NULL, domain_key TEXT NOT NULL, export_key TEXT NOT NULL);
CREATE TABLE sessions (token TEXT PRIMARY KEY, member_id INTEGER NOT NULL, created INTEGER NOT NULL);
CREATE TABLE tickets (ticket TEXT PRIMARY KEY, member_id INTEGER NOT NULL, created INTEGER NOT NULL);
CREATE TABLE csrf (token TEXT PRIMARY KEY, session TEXT NOT NULL);
CREATE TABLE teams (id INTEGER PRIMARY KEY, name TEXT NOT NULL, signing_secret TEXT NOT NULL);
CREATE TABLE memberships (team_id INTEGER NOT NULL, member_id INTEGER NOT NULL, role TEXT NOT NULL, PRIMARY KEY (team_id, member_id));
CREATE TABLE secrets (k TEXT PRIMARY KEY, v TEXT NOT NULL);
SQL);

$nobody = password_hash(bin2hex(random_bytes(12)), PASSWORD_BCRYPT, ['cost' => 4]);
$key    = fn(string $prefix): string => $prefix . '_' . bin2hex(random_bytes(8));

/** A customer and the team they own. $secrets overrides the generated keys. */
$customer = function (string $username, string $display, string $challenge, string $plan, array $secrets = [],
                      string $role = 'customer', ?string $signing = null) use ($nobody, $key): void {
    $own = $secrets + ['api_key' => $key('pp_live'), 'sending_key' => $key('pp_send'), 'invoice_token' => $key('inv'),
                       'domain_key' => $key('dk'), 'export_key' => $key('exp')];
    q('INSERT INTO members (username, password, display, role, challenge, plan, card, sent, api_key, sending_key, invoice_token, domain_key, export_key)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
      [$username, $nobody, $display, $role, $challenge, $plan, (string) random_int(1000, 9999), random_int(2000, 90000),
       $own['api_key'], $own['sending_key'], $own['invoice_token'], $own['domain_key'], $own['export_key']]);
    $id = (int) db()->lastInsertId();
    q('INSERT INTO teams (name, signing_secret) VALUES (?, ?)', [$display, $signing ?? $key('whsec')]);
    q("INSERT INTO memberships (team_id, member_id, role) VALUES (?, ?, 'owner')", [(int) db()->lastInsertId(), $id]);
};

// The customers the challenges are about. `challenge` names the one endpoint each can be reached through.
$customer('maya',  'Maya at Fennel & Rye',   'reflect', 'Kestrel',  ['api_key' => $flag('reflect')]);
$customer('otto',  'Otto at Bikeshed Parts', 'jsonp',   'Kestrel',  ['sending_key' => $flag('jsonp')]);
$customer('jules', 'Jules at Paper Lantern', 'null',    'Falcon',   ['invoice_token' => $flag('null')]);
$customer('priya', 'Priya at Tidepool Labs', 'prefix',  'Falcon',   ['domain_key' => $flag('prefix')]);
$customer('hugo',  'Hugo, delivery operator', 'internal', 'Staff',  [], 'operator');
$customer('bea',   'Kestrel Books',          'team',    'Falcon',   [], 'customer', $flag('team'));
$customer('ilse',  'Ilse at Northlight',     'export',  'Kestrel',  ['export_key' => $flag('export')]);
$customer('wim',   'Wim, Pigeonpost admin',  'status',  'Staff',    [], 'admin');

q('INSERT INTO secrets (k, v) VALUES (?, ?), (?, ?)', ['master_key', $flag('status'), 'relay_password', $flag('internal')]);

echo '[seed] ', (int) db()->query('SELECT COUNT(*) FROM members')->fetchColumn(), " customers\n";
