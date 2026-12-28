<?php
/**
 * Gantry seed, run as root on every start: a fresh database, the flags and the server's own
 * secrets. Whatever is not a flag is derived from the flags, so it differs in every container
 * and stays the same after a restart.
 */
declare(strict_types=1);

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
if (!is_array($flags) || count($flags) !== 11) {
    fwrite(STDERR, "seed: LAB_FLAGS is missing\n");
    exit(1);
}
$from = fn (string $what, int $length): string => substr(hash('sha256', $what . '|' . implode('|', $flags)) . hash('sha256', implode('|', $flags) . '|' . $what), 0, $length);
$hash = fn (string $what): string => password_hash($from('password of ' . $what, 30), PASSWORD_BCRYPT, ['cost' => 6]);

@unlink('/var/lib/labapp/app.db');
$db = new PDO('sqlite:/var/lib/labapp/app.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(<<<'SQL'
CREATE TABLE accounts (id INTEGER PRIMARY KEY, portal TEXT, username TEXT, password TEXT, note TEXT, token TEXT, token_at INTEGER DEFAULT 0, UNIQUE (portal, username));
CREATE TABLE mail (id INTEGER PRIMARY KEY, portal TEXT, recipient TEXT, subject TEXT, html TEXT, sent TEXT);
CREATE TABLE tenants (name TEXT PRIMARY KEY, title TEXT, notes TEXT);
SQL);
$db->beginTransaction();
$account = $db->prepare('INSERT INTO accounts (portal, username, password, note) VALUES (?, ?, ?, ?)');
foreach ([
    ['panel',   'marta',  "Marta runs the bakery's site and three domains.\nTransfer code for quince-bakery.test, in case she ever leaves us: " . $flags['reset']],
    ['panel',   'emil',   'Two domains, both parked.'],
    ['billing', 'ansel',  "Ansel pays for the cinema.\nDirect debit mandate reference: " . $flags['forwarded']],
    ['billing', 'gerda',  'Paid up until March.'],
    ['desk',    'petra',  "Petra answers the tickets on weekdays.\nMaster password of the ticket archive: " . $flags['override']],
    ['webmail', 'orla',   "Orla is the parish clerk.\nPassphrase of the council's shared calendar: " . $flags['port']],
    ['webmail', 'iver',   'Mailbox is 2 % full.'],
    ['staff',   'ops',    "Ottilie's notes.\nCombination of the cage around the rack: " . $flags['intranet']],
    ['staff',   'kasper', 'Remember to renew the parish council before Friday.'],
] as [$portal, $username, $note]) {
    $account->execute([$portal, $username, $hash($portal . ' ' . $username), $note]);
}
$tenant = $db->prepare('INSERT INTO tenants (name, title, notes) VALUES (?, ?, ?)');
foreach ([
    ['quince',         'Quince Bakery',       "Orders close at four. The recipe for the Thursday loaf is not for the website.\nCode for the shop's card machine: " . $flags['tenant']],
    ['cinema',         'The Electric Cinema', 'Programme changes on Fridays.'],
    ['parish-council', 'Parish Council',      'Minutes go up within a week of each meeting.'],
] as $row) {
    $tenant->execute($row);
}
$db->commit();
chown('/var/lib/labapp/app.db', 'www-data');
chgrp('/var/lib/labapp/app.db', 'www-data');

// the parking register is a file of its own, kept by the registrar's software
@unlink('/var/lib/labapp/parking.db');
$parking = new PDO('sqlite:/var/lib/labapp/parking.db');
$parking->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$parking->exec(<<<'SQL'
CREATE TABLE parked (domain TEXT PRIMARY KEY, notice TEXT);
CREATE TABLE transfers (domain TEXT PRIMARY KEY, holder TEXT, auth_code TEXT);
SQL);
$parked = $parking->prepare('INSERT INTO parked VALUES (?, ?)');
foreach ([
    ['elderflower.test',     'Elderflower Cordials will open here in the spring.'],
    ['millroad-garage.test', 'Mill Road Garage: MOTs and servicing. Website coming soon.'],
    ['thursday-loaf.test',   'This domain is registered and parked with Gantry.'],
] as $entry) {
    $parked->execute($entry);
}
$transfer = $parking->prepare('INSERT INTO transfers VALUES (?, ?, ?)');
foreach ([
    ['elderflower.test',     'I. Sorrel',  'EF-' . strtoupper($from('elderflower', 10))],
    ['millroad-garage.test', 'B. Tanner',  $flags['parked']],
    ['thursday-loaf.test',   'M. Quince',  'TL-' . strtoupper($from('thursday', 10))],
] as $entry) {
    $transfer->execute($entry);
}
unset($parking, $parked, $transfer);
chown('/var/lib/labapp/parking.db', 'www-data');
chgrp('/var/lib/labapp/parking.db', 'www-data');
chmod('/var/lib/labapp/parking.db', 0440);

$settings = [
    'flags'   => $flags,
    'urls'    => ['app' => (string) getenv('APP_URL'), 'edge' => (string) getenv('EDGE_URL')],
    'secrets' => ['cookie_key' => $from('passes', 40), 'internal_key' => 'gk_' . $from('internal key', 28)],
];
file_put_contents('/etc/websec/app.php', "<?php\nreturn " . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);
echo "seed: Gantry is ready\n";
