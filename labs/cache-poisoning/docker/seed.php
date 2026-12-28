<?php
/**
 * Late Edition seed, run as root on every start: fresh records for the paper and for the
 * Reader, the flags and the site's own secrets. Whatever is not a flag is derived from the
 * flags, so it differs in every container and stays the same after a restart.
 */
declare(strict_types=1);

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
if (!is_array($flags) || count($flags) !== 12) {
    fwrite(STDERR, "seed: LAB_FLAGS is missing\n");
    exit(1);
}
$from = fn (string $what, int $length): string => substr(hash('sha256', $what . '|' . implode('|', $flags)) . hash('sha256', implode('|', $flags) . '|' . $what), 0, $length);

// ---- the paper ------------------------------------------------------------------------------
@unlink('/var/lib/labapp/edition.db');
$db = new PDO('sqlite:/var/lib/labapp/edition.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(<<<'SQL'
CREATE TABLE readers (id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, name TEXT, town TEXT, delivery_code TEXT, card_number TEXT, staff INTEGER DEFAULT 0);
CREATE TABLE sessions (token TEXT PRIMARY KEY, reader_id INTEGER, created INTEGER);
CREATE TABLE letters (id INTEGER PRIMARY KEY, name TEXT, town TEXT, body TEXT, picture TEXT DEFAULT '', created INTEGER);
CREATE TABLE checks (id INTEGER PRIMARY KEY, at INTEGER, code INTEGER);
CREATE TABLE incidents (id INTEGER PRIMARY KEY, opened INTEGER, code INTEGER, closed INTEGER DEFAULT 0);
SQL);
$db->beginTransaction();
$reader = $db->prepare('INSERT INTO readers (username, password, name, town, delivery_code, card_number, staff) VALUES (?, ?, ?, ?, ?, ?, ?)');
$ids    = [];
// [name to sign in with, name, town, what their delivery code is, what their card number is, staff]
foreach ([
    ['ines',      'Inés Varela',     'Tidewick',  null,              $flags['host'],     0],
    ['marta',     'Marta Seoane',    'Tidewick',  $flags['account'], null,               0],
    ['jonas',     'Jonás Brandt',    'Ormsby',    null,              $flags['cookie'],   0],
    ['olalla',    'Olalla Pardo',    'Tidewick',  null,              $flags['campaign'], 0],
    ['bruno',     'Bruno Castel',    'Ossendale', null,              $flags['redirect'], 0],
    ['pilar',     'Pilar Ochoa',     'Ossendale', null,              $flags['vary'],     0],
    ['xoan',      'Xoán Riobó',      'Tidewick',  null,              $flags['cloak'],    0],
    ['anxo',      'Anxo Lema',       'Mill Lane', null,              $flags['notfound'], 0],
    ['rosalia',   'Rosalía Quiroga', 'Tidewick',  null,              null,               1],
    ['nightdesk', 'The night desk',  'Tidewick',  null,              null,               1],
] as [$username, $name, $town, $delivery, $card, $staff]) {
    // nobody signs in as them with a password: the lab opens the door for the ones it sends
    $reader->execute([$username, password_hash($from('password of ' . $username, 30), PASSWORD_BCRYPT, ['cost' => 6]), $name, $town,
        $delivery ?? 'DC-' . $from('delivery of ' . $username, 10), $card ?? 'LE-' . (100000 + hexdec($from('card of ' . $username, 5)) % 900000), $staff]);
    $ids[$username] = (int) $db->lastInsertId();
}
$night = $from('the night desk session', 40);
$db->prepare('INSERT INTO sessions (token, reader_id, created) VALUES (?, ?, ?)')->execute([$night, $ids['nightdesk'], time()]);
$letter = $db->prepare('INSERT INTO letters (name, town, body, created) VALUES (?, ?, ?, ?)');
foreach ([
    ['D. Okafor', 'Quay Street', 'The extractor at the chip shop now points at the sea, and the sea has not complained. Number fourteen thanks the council.'],
    ['Mrs A. Pell', 'Ossendale', 'If the last bus carried the same two people every night, those two people would like it known that they are now walking.'],
    ['The coxswain', 'Tidewick', 'To whoever has the raffle drum: no questions will be asked. Leave it at the station door.'],
] as [$name, $town, $body]) {
    $letter->execute([$name, $town, $body, time()]);
}
$db->commit();

// ---- the Reader -----------------------------------------------------------------------------
@unlink('/var/lib/labapp/reader.db');
$reader = new PDO('sqlite:/var/lib/labapp/reader.db');
$reader->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$reader->exec('CREATE TABLE passes (token TEXT PRIMARY KEY, number TEXT, name TEXT, letterbox TEXT, created INTEGER)');
$carme = $from('the pass of carme', 40);
$reader->prepare('INSERT INTO passes (token, number, name, letterbox, created) VALUES (?, ?, ?, ?, ?)')
    ->execute([$carme, 'RP-' . (10000 + hexdec($from('number of carme', 4)) % 90000), 'Carme Louro', $flags['reader'], time() - 86400 * 400]);

foreach (['/var/lib/labapp/edition.db', '/var/lib/labapp/reader.db'] as $file) {
    chown($file, 'www-data');
    chgrp($file, 'www-data');
    chmod($file, 0600);
}

// ---- what the pages, the exploit server's visitors and the night desk need to know --------------
$settings = [
    'urls'    => ['app' => getenv('APP_URL'), 'reader' => getenv('READER_URL'), 'exploit' => getenv('EXPLOIT_URL')],
    'secrets' => ['visit_key' => $from('the key of the door', 40), 'carme_pass' => $carme, 'night_session' => $night],
    'flags'   => ['proofs' => $flags['proofs'], 'outage' => $flags['outage'], 'static' => $flags['static']],
];
file_put_contents('/etc/websec/app.php', '<?php return ' . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);
