<?php
/**
 * Paddle seed, run as root on every start: fresh records, the catalogue, the flags and the
 * house's own secrets. Whatever is not a flag is derived from the flags, so it differs in
 * every container and stays the same after a restart.
 */
declare(strict_types=1);

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
if (!is_array($flags) || count($flags) !== 10) {
    fwrite(STDERR, "seed: LAB_FLAGS is missing\n");
    exit(1);
}
$from = fn (string $what, int $length): string => substr(hash('sha256', $what . '|' . implode('|', $flags)) . hash('sha256', implode('|', $flags) . '|' . $what), 0, $length);

@unlink('/var/lib/labapp/app.db');
$db = new PDO('sqlite:/var/lib/labapp/app.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(<<<'SQL'
CREATE TABLE bidders (id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, name TEXT, paddle INTEGER, staff INTEGER DEFAULT 0);
CREATE TABLE sessions (token TEXT PRIMARY KEY, bidder_id INTEGER, created INTEGER);
CREATE TABLE lots (id INTEGER PRIMARY KEY, title TEXT, estimate TEXT, price INTEGER, leader INTEGER DEFAULT 0, ceiling INTEGER);
CREATE TABLE invoices (number INTEGER PRIMARY KEY, bidder_id INTEGER, lot TEXT, amount INTEGER, note TEXT);
CREATE TABLE inbox (id INTEGER PRIMARY KEY, bidder_id INTEGER, body TEXT, at TEXT);
CREATE TABLE desk (id INTEGER PRIMARY KEY, bidder TEXT, text TEXT, at TEXT, seen INTEGER DEFAULT 0);
CREATE TABLE board (id INTEGER PRIMARY KEY, room TEXT, text TEXT, at TEXT);
CREATE TABLE consignors (lot INTEGER PRIMARY KEY, name TEXT, note TEXT);
CREATE TABLE reserves (lot INTEGER PRIMARY KEY, reserve INTEGER);
CREATE TABLE phone (paddle INTEGER PRIMARY KEY, pin TEXT, note TEXT);
CREATE TABLE lines (bidder_id INTEGER PRIMARY KEY, note TEXT);
CREATE TABLE tickets (ticket TEXT PRIMARY KEY, used INTEGER DEFAULT 0, created INTEGER);
SQL);
$db->beginTransaction();

$bidder = $db->prepare('INSERT INTO bidders (username, password, name, paddle, staff) VALUES (?, ?, ?, ?, ?)');
$ids    = [];
foreach ([
    ['nell',         'Nell Fenwick',        100, 1],     // the clerk
    ['ottoline',     'Ottoline Brack',       17, 0],
    ['leopold',      'Leopold Vane',         23, 0],
    ['ashdown',      'Major Ashdown',        41, 0],
    ['merriweather', 'Prue Merriweather',    58, 0],
    ['quill',        'Dr. Ambrose Quill',    64, 0],
] as [$username, $name, $paddle, $staff]) {
    // nobody signs in as them with a password: the lab opens the door for the ones it needs
    $bidder->execute([$username, password_hash($from('password of ' . $username, 30), PASSWORD_BCRYPT, ['cost' => 6]), $name, $paddle, $staff]);
    $ids[$username] = (int) $db->lastInsertId();
}

$lot = $db->prepare('INSERT INTO lots (id, title, estimate, price, ceiling) VALUES (?, ?, ?, ?, ?)');
$all = [
    [1, 'A George III mahogany longcase clock, the dial signed Jn. Harlow',   '£800 to £1,200', 520, 900,  'Mrs. Calloway, The Old Rectory', 700],
    [2, 'A pair of cut-glass decanters with silver collars',                  '£120 to £180',    80, 150,  'Estate of the late Col. Rudge',   90],
    [3, 'A Persian rug, worn, 2.1 by 1.4 metres',                             '£200 to £300',   140, 260,  'Mr. T. Okonkwo',                 180],
    [4, 'Six Windsor chairs and a carver, elm and ash',                       '£300 to £500',   210, 420,  'Estate of the late Col. Rudge',  250],
    [5, 'A brass ship\'s barometer by Negretti',                              '£150 to £250',   100, 230,  'Mrs. Calloway, The Old Rectory', 140],
    [6, 'A box of county maps, mostly Speed, some foxing',                    '£400 to £600',   260, 480,  'Miss E. Lindqvist',              350],
    [7, 'A Regency rosewood writing slope with a secret drawer',              '£250 to £350',   170, 330,  'A gentleman',                    220],
    [8, 'A taxidermy pike in a bow-fronted case, dated 1911',                 '£80 to £120',     50, 110,  'Mr. T. Okonkwo',                  60],
];
$consignor = $db->prepare('INSERT INTO consignors (lot, name, note) VALUES (?, ?, ?)');
$reserve   = $db->prepare('INSERT INTO reserves (lot, reserve) VALUES (?, ?)');
foreach ($all as [$id, $title, $estimate, $price, $ceiling, $seller, $floor]) {
    $lot->execute([$id, $title, $estimate, $price, $ceiling]);
    $consignor->execute([$id, $seller, $id === 7
        ? 'Sells under "a gentleman". Real name on file with the partners. The key of the secret drawer is in an envelope marked ' . $flags['backstage']
        : 'Paid by cheque after the sale, less fifteen per cent.']);
    $reserve->execute([$id, $floor]);
}

$invoice = $db->prepare('INSERT INTO invoices (number, bidder_id, lot, amount, note) VALUES (?, ?, ?, ?, ?)');
foreach ([
    [2201, 'ottoline',     'Lot 14, May sale',  310, 'Collected.'],
    [2202, 'quill',        'Lot 3, May sale',    95, 'Collected.'],
    [2203, 'leopold',      'Lot 22, May sale',  640, 'To be shipped.'],
    [2204, 'ashdown',      'Lot 9, June sale',  180, 'Collected.'],
    [2205, 'quill',        'Lot 31, June sale',  45, 'Collected.'],
    [2206, 'merriweather', 'Lot 2, June sale', 1250, 'Held in the strong room until paid. Collection word for the porter: ' . $flags['ledger']],
    [2207, 'ottoline',     'Lot 40, June sale',  70, 'Collected.'],
    [2208, 'ashdown',      'Lot 5, July sale',  420, 'Paid by cheque.'],
] as [$number, $who, $what, $amount, $note]) {
    $invoice->execute([$number, $ids[$who], $what, $amount, $note]);
}

$message = $db->prepare('INSERT INTO inbox (bidder_id, body, at) VALUES (?, ?, ?)');
$message->execute([$ids['ottoline'], 'Thank you for your custom in June. Your purchases are ready for collection.', '2026-06-20 10:02']);
$message->execute([$ids['ottoline'], 'As you asked, we have opened a storage locker in your name while you are abroad. Locker 12, and the word for the porter is ' . $flags['hijack'], '2026-11-03 16:40']);
$message->execute([$ids['leopold'], 'Your telephone line for Thursday is confirmed.', '2026-12-01 09:15']);

$board = $db->prepare('INSERT INTO board (room, text, at) VALUES (?, ?, ?)');
foreach ([
    ['porters', 'Lot 1 needs two of us and the sack truck.', '17:05'],
    ['porters', 'Loading bay shutter: the keypad code changed again. It is ' . $flags['doorman'], '17:20'],
    ['porters', 'Tea is on. Mind the pike.', '18:10'],
    ['lot-1',   'Viewing closed. The weights are in the drawer under the hood.', '16:30'],
] as $entry) {
    $board->execute($entry);
}

// a telephone bidder leaves bids with the house and unlocks them with four digits
$db->prepare('INSERT INTO phone (paddle, pin, note) VALUES (?, ?, ?)')
   ->execute([41, sprintf('%04d', hexdec($from('pin', 7)) % 10000), 'Major Ashdown will go to £900 on lot 1 and £300 on lot 7. If he cannot be reached, his agent gives the word ' . $flags['pin']]);
$db->prepare('INSERT INTO lines (bidder_id, note) VALUES (?, ?)')
   ->execute([$ids['leopold'], 'Call Mr. Vane on lots 1, 5 and 6. Never above the estimate. If the line drops, he confirms his bids with the phrase ' . $flags['origin']]);
$db->commit();
unset($db, $bidder, $lot, $consignor, $reserve, $invoice, $message, $board);

// ---- the catalogue: a file of its own, written by the cataloguers ---------------------------
@unlink('/var/lib/labapp/catalogue.db');
$catalogue = new PDO('sqlite:/var/lib/labapp/catalogue.db');
$catalogue->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$catalogue->exec(<<<'SQL'
CREATE TABLE lots (lot INTEGER PRIMARY KEY, title TEXT, estimate TEXT);
CREATE TABLE sellers (lot INTEGER PRIMARY KEY, name TEXT, bank_reference TEXT);
SQL);
$entry  = $catalogue->prepare('INSERT INTO lots VALUES (?, ?, ?)');
$seller = $catalogue->prepare('INSERT INTO sellers VALUES (?, ?, ?)');
foreach ($all as [$id, $title, $estimate, , , $name]) {
    $entry->execute([$id, $title, $estimate]);
    $seller->execute([$id, $name, $id === 6 ? $flags['catalogue'] : 'FD-' . strtoupper($from('bank ' . $id, 8))]);
}
foreach ([[9, 'A Victorian mantel clock under a glass dome', '£60 to £90'], [10, 'Three Georgian wine glasses, one chipped', '£40 to £60'], [11, 'A silver-plated toast rack and a mustard pot', '£20 to £30'], [12, 'A carriage clock, lacking its key', '£70 to £100']] as $more) {
    $entry->execute($more);
}
unset($catalogue, $entry, $seller);

foreach (['app.db', 'catalogue.db'] as $file) {
    chown('/var/lib/labapp/' . $file, 'www-data');
    chgrp('/var/lib/labapp/' . $file, 'www-data');
}
chmod('/var/lib/labapp/catalogue.db', 0440);

$settings = [
    'flags'   => $flags,
    'urls'    => ['app' => (string) getenv('APP_URL'), 'exploit' => (string) getenv('EXPLOIT_URL')],
    'secrets' => ['visit_key' => $from('visits', 40)],
];
file_put_contents('/etc/websec/app.php', "<?php\nreturn " . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);
echo "seed: Paddle is ready\n";
