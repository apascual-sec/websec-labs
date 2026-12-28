<?php
/**
 * Quorum seed, run as root on every start: fresh records for the members' site and for the
 * suggestion box, the flags and the site's own secrets. Whatever is not a flag is derived from
 * the flags, so it differs in every container and stays the same after a restart.
 */
declare(strict_types=1);

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
if (!is_array($flags) || count($flags) !== 10) {
    fwrite(STDERR, "seed: LAB_FLAGS is missing\n");
    exit(1);
}
$from = fn (string $what, int $length): string => substr(hash('sha256', $what . '|' . implode('|', $flags)) . hash('sha256', implode('|', $flags) . '|' . $what), 0, $length);

// ---- the members' site ----------------------------------------------------------------------
@unlink('/var/lib/labapp/app.db');
$db = new PDO('sqlite:/var/lib/labapp/app.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(<<<'SQL'
CREATE TABLE members (id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, name TEXT, role TEXT, flat TEXT);
CREATE TABLE sessions (token TEXT PRIMARY KEY, member_id INTEGER, created INTEGER);
CREATE TABLE grants (kind TEXT, member_id INTEGER, by_id INTEGER, at TEXT, UNIQUE (kind, member_id));
CREATE TABLE mail (id INTEGER PRIMARY KEY, recipient TEXT, subject TEXT, body TEXT, sent TEXT);
CREATE TABLE bulletin (address TEXT PRIMARY KEY);
CREATE TABLE claims (id INTEGER PRIMARY KEY, member_id INTEGER, what TEXT, amount INTEGER, state TEXT);
CREATE TABLE bookings (id INTEGER PRIMARY KEY, member_id INTEGER, day TEXT, state TEXT);
CREATE TABLE entries (id INTEGER PRIMARY KEY, owner_id INTEGER, name TEXT, detail TEXT);
CREATE TABLE shares (owner_id INTEGER, with_id INTEGER, UNIQUE (owner_id, with_id));
CREATE TABLE notices (id INTEGER PRIMARY KEY, member_id INTEGER, title TEXT, html TEXT);
SQL);
$db->beginTransaction();
$member = $db->prepare('INSERT INTO members (username, password, name, role, flat) VALUES (?, ?, ?, ?, ?)');
$ids    = [];
foreach ([
    ['hollis', 'Hollis Pike',      'caretaker', 'The lodge'],
    ['maren',  'Maren Voss',       'secretary', 'Flat 12'],
    ['odalys', 'Odalys Reyes',     'editor',    'Flat 31'],
    ['ingrid', 'Ingrid Sol',       'chair',     'Flat 7'],
    ['bartek', 'Bartek Zielinski', 'treasurer', 'Flat 58'],
    ['wren',   'Wren Adeyemi',     'bookings',  'Flat 44'],
    ['tamsin', 'Tamsin Clarke',    'vicechair', 'Flat 3'],
    ['ilya',   'Ilya Marchetti',   'president', 'Flat 1'],
    ['corin',  'Corin Hale',       'member',    'Flat 66'],
] as [$username, $name, $role, $flat]) {
    // nobody signs in as them with a password: the lab opens the door for the ones who follow links
    $member->execute([$username, password_hash($from('password of ' . $username, 30), PASSWORD_BCRYPT, ['cost' => 6]), $name, $role, $flat]);
    $ids[$username] = (int) $db->lastInsertId();
}
$entry = $db->prepare('INSERT INTO entries (owner_id, name, detail) VALUES (?, ?, ?)');
foreach ([
    ['Plumber',                'Okafor Heating, weekdays until six'],
    ['Man with a van',         'Dev, flat 19. Cash, and he likes biscuits'],
    ['Locksmith, out of hours', 'Dunmore & Son. Quote the block account: ' . $flags['routes']],
] as [$name, $detail]) {
    $entry->execute([$ids['corin'], $name, $detail]);
}
$notice = $db->prepare('INSERT INTO notices (member_id, title, html) VALUES (?, ?, ?)');
$notice->execute([$ids['hollis'], 'Bins are on Thursdays now', '<p>The council has moved us to <b>Thursday</b> mornings. Bags out by seven, please, and not on the grass.</p>']);
$notice->execute([$ids['maren'], 'Annual meeting: 3 February', '<table><tr><th>When</th><td>Tuesday 3 February, half past seven</td></tr><tr><th>Where</th><td>The hall. Tea from seven.</td></tr></table>']);
$list = $db->prepare('INSERT INTO bulletin (address) VALUES (?)');
foreach (['flat12@quorum.test', 'flat31@quorum.test', 'the.lodge@quorum.test'] as $address) {
    $list->execute([$address]);
}
$db->commit();
unset($db, $member, $entry, $notice, $list);

// ---- the suggestion box, a site of its own ----------------------------------------------------
@unlink('/var/lib/labapp/box.db');
$box = new PDO('sqlite:/var/lib/labapp/box.db');
$box->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$box->exec(<<<'SQL'
CREATE TABLE sessions (token TEXT PRIMARY KEY, name TEXT);
CREATE TABLE slips (id INTEGER PRIMARY KEY, name TEXT, message TEXT, at TEXT);
SQL);
$slip = $box->prepare('INSERT INTO slips (name, message, at) VALUES (?, ?, ?)');
$slip->execute(['jory', 'Could the stair lights stay on a little longer? I do not make it to the third floor before they go out.', '2026-11-02 19:40']);
$slip->execute(['jory', 'For the committee only: half the street knows the code of the side gate. It is ' . $flags['script'] . ' and it should be changed.', '2026-11-20 08:15']);
unset($box, $slip);

foreach (['app.db', 'box.db'] as $file) {
    chown('/var/lib/labapp/' . $file, 'www-data');
    chgrp('/var/lib/labapp/' . $file, 'www-data');
}

$settings = [
    'flags'   => $flags,
    'urls'    => ['app' => (string) getenv('APP_URL'), 'box' => (string) getenv('BOX_URL'), 'exploit' => (string) getenv('EXPLOIT_URL')],
    'secrets' => ['form_key' => $from('forms', 40), 'visit_key' => $from('visits', 40)],
];
file_put_contents('/etc/websec/app.php', "<?php\nreturn " . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);
echo "seed: Quorum is ready\n";
