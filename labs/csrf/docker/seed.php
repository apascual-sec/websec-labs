<?php
/**
 * Builds Tenner's database from scratch. Run by the entrypoint on every start, as the web user,
 * with the flags of this container in LAB_FLAGS (JSON: challenge id => flag).
 */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';

$flags = json_decode((string) getenv('LAB_FLAGS'), true) ?: [];
$flag  = fn(string $id): string => (string) ($flags[$id] ?? 'FLAG{csrf_unset}');

@unlink(DB_FILE);
db()->exec(<<<SQL
CREATE TABLE members (
    id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL, display TEXT NOT NULL,
    email TEXT NOT NULL DEFAULT '', note TEXT NOT NULL DEFAULT '', reference TEXT NOT NULL DEFAULT '',
    memo TEXT NOT NULL DEFAULT '', iban TEXT NOT NULL DEFAULT '', webhook TEXT NOT NULL DEFAULT '',
    role TEXT NOT NULL DEFAULT 'member', challenge TEXT NOT NULL DEFAULT '', joined TEXT NOT NULL DEFAULT '');
CREATE TABLE sessions (token TEXT PRIMARY KEY, member_id INTEGER NOT NULL, created INTEGER NOT NULL);
CREATE TABLE tickets (ticket TEXT PRIMARY KEY, member_id INTEGER NOT NULL, created INTEGER NOT NULL);
CREATE TABLE csrf (token TEXT PRIMARY KEY, session TEXT NOT NULL);
CREATE TABLE contacts (owner_id INTEGER NOT NULL, contact_id INTEGER NOT NULL, PRIMARY KEY (owner_id, contact_id));
CREATE TABLE houses (id INTEGER PRIMARY KEY, name TEXT NOT NULL, owner_id INTEGER NOT NULL, keysafe TEXT NOT NULL, deposit TEXT NOT NULL);
CREATE TABLE house_members (house_id INTEGER NOT NULL, member_id INTEGER NOT NULL, keeper INTEGER NOT NULL DEFAULT 0, PRIMARY KEY (house_id, member_id));
CREATE TABLE join_requests (id INTEGER PRIMARY KEY, house_id INTEGER NOT NULL, member_id INTEGER NOT NULL, status TEXT NOT NULL);
CREATE TABLE bills (id INTEGER PRIMARY KEY, house_id INTEGER NOT NULL, label TEXT NOT NULL, cents INTEGER NOT NULL);
CREATE TABLE payments (id INTEGER PRIMARY KEY, from_id INTEGER NOT NULL, to_id INTEGER NOT NULL, cents INTEGER NOT NULL, memo TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE inbox (id INTEGER PRIMARY KEY, to_id INTEGER NOT NULL, from_id INTEGER NOT NULL, subject TEXT NOT NULL, body TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE secrets (k TEXT PRIMARY KEY, v TEXT NOT NULL);
SQL);

$nobody = password_hash(bin2hex(random_bytes(12)), PASSWORD_BCRYPT, ['cost' => 4]);
$ids    = [];
$member = function (string $username, string $display, string $challenge, array $extra = []) use ($nobody, &$ids): void {
    $data = $extra + ['note' => 'Bins go out on Tuesday.', 'reference' => 'TN-' . random_int(100000, 999999),
                      'memo' => 'my share', 'role' => 'member', 'joined' => '2021'];
    q('INSERT INTO members (username, password, display, email, note, reference, memo, role, challenge, joined)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
      [$username, $nobody, $display, $username . '@tenner.test', $data['note'], $data['reference'], $data['memo'],
       $data['role'], $challenge, $data['joined']]);
    $ids[$username] = (int) db()->lastInsertId();
};

// The people the challenges are about. `challenge` names the one feature each can be reached through.
$member('noor',   'Noor Haddad',     'password',   ['note' => $flag('password'), 'joined' => '2016']);
$member('ravi',   'Ravi Menon',      'contact',    ['reference' => $flag('contact')]);
$member('imogen', 'Imogen Clarke',   'webhook',    ['note' => $flag('webhook')]);
$member('greta',  'Greta Lindholm',  'house-join');
$member('bruno',  'Bruno Oliveira',  'owner');
$member('dara',   'Dara Okafor',     'settle',     ['memo' => $flag('settle')]);
$member('lena',   'Lena Fischer',    'statement',  ['reference' => $flag('statement')]);
$member('tomas',  'Tomas Varga',     'json',       ['reference' => $flag('json')]);
$member('felix',  'Felix Aubry',     'login');
$member('signe',  'Signe Holm',      'token-leak', ['note' => $flag('token-leak')]);
$member('odile',  'Odile Marchand',  'staff',      ['role' => 'staff']);
// Housemates who never click on anything.
foreach (['ottoline' => 'Ottoline Reyes', 'kofi' => 'Kofi Mensah', 'marta' => 'Marta Soler', 'jonas' => 'Jonas Weber', 'pim' => 'Pim de Groot'] as $username => $display) {
    $member($username, $display, 'npc');
}

q('INSERT INTO secrets (k, v) VALUES (?, ?), (?, ?)', ['operator_key', $flag('staff'), 'felix_iban', $flag('login')]);

$house = function (string $name, string $owner, string $keysafe, string $deposit, array $people, array $bills) use ($ids): void {
    q('INSERT INTO houses (name, owner_id, keysafe, deposit) VALUES (?, ?, ?, ?)', [$name, $ids[$owner], $keysafe, $deposit]);
    $id = (int) db()->lastInsertId();
    foreach ($people as $person) {
        q('INSERT INTO house_members (house_id, member_id, keeper) VALUES (?, ?, ?)', [$id, $ids[$person], $person === $owner ? 1 : 0]);
    }
    foreach ($bills as $label => $cents) {
        q('INSERT INTO bills (house_id, label, cents) VALUES (?, ?, ?)', [$id, $label, $cents]);
    }
};
$house('12 Marlowe Road', 'greta', $flag('house-join'), 'DEP-48213', ['greta', 'kofi', 'marta', 'noor'],
       ['Rent' => 184000, 'Electricity' => 9640, 'Broadband' => 3800, 'Big shop' => 12175]);
$house('4b Canal Street', 'bruno', '4417', $flag('owner'), ['bruno', 'jonas', 'lena'],
       ['Rent' => 132000, 'Gas' => 7410, 'Water' => 2890, 'Window cleaner' => 1500]);
$house('Flat 9, Hartley Court', 'ottoline', '0926', 'DEP-77102', ['ottoline', 'pim', 'ravi', 'dara'],
       ['Rent' => 156000, 'Electricity' => 8125, 'Broadband' => 3200]);

echo '[seed] ', (int) db()->query('SELECT COUNT(*) FROM members')->fetchColumn(), " members, 3 houses\n";
