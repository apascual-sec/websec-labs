<?php
/**
 * Fieldbook and Aviary ID seed, run as root on every start: two fresh databases, the key
 * Aviary ID signs with, the flags and the secrets of both sides. Whatever is not a flag is
 * derived from the flags, so it differs in every container and stays the same after a restart.
 */
declare(strict_types=1);

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
if (!is_array($flags) || count($flags) !== 10) {
    fwrite(STDERR, "seed: LAB_FLAGS is missing\n");
    exit(1);
}
$app  = (string) getenv('APP_URL');
$idp  = (string) getenv('IDP_URL');
$from = fn (string $what, int $length): string => substr(hash('sha256', $what . '|' . implode('|', $flags)) . hash('sha256', implode('|', $flags) . '|' . $what), 0, $length);
$hash = fn (string $what): string => password_hash($from('password of ' . $what, 30), PASSWORD_BCRYPT, ['cost' => 6]);
$sub  = fn (string $who): string => 'av-' . $from('sub of ' . $who, 16);
$day  = fn (int $ago): string => date('Y-m-d', time() - $ago * 86400);

$open = function (string $file, string $schema): PDO {
    @unlink($file);
    $db = new PDO('sqlite:' . $file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec($schema);
    $db->beginTransaction();
    return $db;
};
$insert = function (PDO $db, string $table, array $rows): void {
    foreach ($rows as $row) {
        $db->prepare("INSERT INTO $table VALUES (" . implode(', ', array_fill(0, count($row), '?')) . ')')->execute($row);
    }
};

// ---- Aviary ID -------------------------------------------------------------------------------
$secrets = [];
foreach (['fieldbook-kiosk', 'fieldbook-web', 'fieldbook-club', 'fieldbook-connect', 'fieldbook-partners'] as $client) {
    $secrets[$client] = $from('secret of ' . $client, 32);
}

$db = $open('/var/lib/labidp/idp.db', <<<'SQL'
CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT UNIQUE, name TEXT, password TEXT, verified INTEGER, sub TEXT UNIQUE);
CREATE TABLE clients (id TEXT PRIMARY KEY, secret TEXT, name TEXT, redirect TEXT, compare TEXT, types TEXT, grants TEXT, scopes TEXT, firstparty INTEGER, bind INTEGER);
CREATE TABLE codes (code TEXT PRIMARY KEY, client TEXT, user INTEGER, scope TEXT, redirect TEXT, nonce TEXT, created INTEGER, used INTEGER);
CREATE TABLE tokens (token TEXT PRIMARY KEY, kind TEXT, client TEXT, user INTEGER, scope TEXT, created INTEGER);
CREATE TABLE sessions (token TEXT PRIMARY KEY, user INTEGER, created INTEGER);
CREATE TABLE sightings (id INTEGER PRIMARY KEY, user INTEGER, species TEXT, place TEXT, day TEXT, private INTEGER, note TEXT);
CREATE TABLE albums (id INTEGER PRIMARY KEY, user INTEGER, title TEXT, photos INTEGER, private INTEGER, caption TEXT);
CREATE TABLE records (id INTEGER PRIMARY KEY, species TEXT, county TEXT, year INTEGER, status TEXT, location TEXT);
CREATE TABLE wardens (id INTEGER PRIMARY KEY, day TEXT, reserve TEXT, entry TEXT);
SQL);

$insert($db, 'users', [
    [1, 'mirela@aviary.test',     'Mirela Kovač',  $hash('mirela'),  1, $sub('mirela')],
    [2, 'bram@aviary.test',       'Bram Dekker',   $hash('bram'),    1, $sub('bram')],
    [3, 'ilse@aviary.test',       'Ilse Brandt',   $hash('ilse'),    1, $sub('ilse')],
    [4, 'sunniva@aviary.test',    'Sunniva Holt',  $hash('sunniva'), 1, $sub('sunniva')],
    [5, 'curator@fieldbook.test', 'Odalys Verne',  $hash('curator'), 1, $sub('curator')],
    [6, 'records@fieldbook.test', 'Amara Osei',    $hash('records'), 1, $sub('records')],
]);

// id, secret, name, redirect, compare, types, grants, scopes, firstparty, bind
$insert($db, 'clients', [
    ['fieldbook-kiosk',    $secrets['fieldbook-kiosk'],    'Fieldbook Kiosk',    '',                         'exact',  '',         'client_credentials',               'bird:today records:read',  1, 1],
    ['fieldbook-lite',     null,                           'Fieldbook Lite',     $app . '/lite',             'any',    'token',    '',                                 'sightings:read',           1, 1],
    ['fieldbook-mobile',   null,                           'Fieldbook Pocket',   $app . '/m',                'exact',  'token',    '',                                 'openid email profile',     1, 1],
    ['fieldbook-web',      $secrets['fieldbook-web'],      'Fieldbook Notebook', $app,                       'prefix', 'code',     'authorization_code',               'openid email profile',     1, 0],
    ['fieldbook-club',     $secrets['fieldbook-club'],     'Fieldbook Club',     $app . '/club/callback',    'exact',  'code',     'authorization_code',               'openid email profile',     1, 1],
    ['fieldbook-sync',     null,                           'Fieldbook Sync',     $app . '/sync/code',        'exact',  'code',     'authorization_code refresh_token', 'openid sightings:read',    1, 1],
    ['fieldbook-connect',  $secrets['fieldbook-connect'],  'Fieldbook Connect',  $app . '/connect/callback ' . $app . '/connect/signin/callback', 'exact', 'code', 'authorization_code', 'openid', 1, 1],
    ['fieldbook-gallery',  null,                           'Fieldbook Gallery',  $app . '/',                 'prefix', 'token',    '',                                 'albums:read',              1, 1],
    ['fieldbook-partners', $secrets['fieldbook-partners'], 'Fieldbook Partners', $app . '/partners/callback', 'exact', 'code',     'authorization_code',               'openid email',             1, 1],
    ['fieldbook-console',  null,                           'Wardens\' console',  $app . '/console',          'exact',  'id_token', '',                                 'openid',                   1, 1],
]);

$insert($db, 'sightings', [
    [null, 1, 'Bittern',        'Gull Marsh, north reedbed', $day(3),  1, 'Booming male, and almost certainly a nest. Do not publish. Marker left at the site reads ' . $flags['anywhere']],
    [null, 1, 'Marsh harrier',  'Gull Marsh',                $day(9),  0, 'Food pass over the east bank.'],
    [null, 1, 'Reed bunting',   'Mill pond',                 $day(15), 0, 'Three singing males.'],
    [null, 2, 'Nuthatch',       'Hanger Wood',               $day(2),  0, 'Calling from the big beech by the gate.'],
    [null, 2, 'Tawny owl',      'Hanger Wood',               $day(11), 1, 'Roost. Keep quiet about this one.'],
    [null, 3, 'Kingfisher',     'Canal, lock 4',             $day(5),  0, 'Perched on the lock gate for ten minutes.'],
    [null, 4, 'Avocet',         'Gull Marsh, scrape',        $day(1),  0, 'Fourteen, feeding.'],
]);
$insert($db, 'albums', [
    [null, 3, 'Canal in winter',     24, 0, 'Frost on the towpath, and one very patient heron.'],
    [null, 3, 'Hide 2, before dawn', 9,  1, 'Private. Taken from inside the closed hide; the spare key is behind the board marked ' . $flags['redirect']],
    [null, 1, 'Reedbeds',            31, 0, 'Mostly reeds.'],
    [null, 2, 'Hanger Wood',         12, 0, 'Beech, bluebells, one blurred woodpecker.'],
]);
$insert($db, 'records', [
    [null, 'Hoopoe',         'Westshire', (int) date('Y'),     'accepted',     'Mill pond car park'],
    [null, 'Honey buzzard',  'Westshire', (int) date('Y'),     'confidential', 'Breeding pair. Location withheld from the public list: ' . $flags['secret']],
    [null, 'Wryneck',        'Westshire', (int) date('Y') - 1, 'accepted',     'Allotments, plot 14'],
    [null, 'Bee-eater',      'Eastmoor',  (int) date('Y') - 1, 'pending',      'Quarry road'],
]);
$insert($db, 'wardens', [
    [null, $day(1), 'Gull Marsh',  'Sluice opened two boards. Water level on the scrape is right for the avocets.'],
    [null, $day(4), 'Gull Marsh',  'Hide 2 closed until the harrier chicks fledge. Code for the chain on the track gate: ' . $flags['scope']],
    [null, $day(8), 'Hanger Wood', 'Fallen beech across the bridleway. Tree surgeon booked.'],
]);
$db->commit();

$pair = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
openssl_pkey_export($pair, $private);
file_put_contents('/var/lib/labidp/signing.pem', $private);

// ---- Fieldbook -------------------------------------------------------------------------------
$db = $open('/var/lib/labapp/app.db', <<<'SQL'
CREATE TABLE notebooks (area TEXT, who TEXT, name TEXT, body TEXT, PRIMARY KEY (area, who));
CREATE TABLE accounts (id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, note TEXT, aviary_sub TEXT);
CREATE TABLE staff (sub TEXT PRIMARY KEY, name TEXT);
SQL);
$insert($db, 'notebooks', [
    ['m',        'curator@fieldbook.test',   'The reference notebook',     "Odalys's working copy, the one every Pocket starts from.\nUnlock phrase for the editors' build: " . $flags['email']],
    ['web',      $sub('bram'),               'Bram\'s field notes',        "Hanger Wood, most mornings.\nThe owl roost stays out of the public notes. Its entry is filed under " . $flags['prefix']],
    ['club',     'treasurer@fieldbook.test', 'Treasurer\'s page',          "Subscriptions are in. The float is counted.\nReference for the club's bank deposits: " . $flags['unverified']],
    ['partners', 'records@fieldbook.test',   'County records desk',        "Submissions from the societies arrive here.\nThis quarter's key for the shared records folder: " . $flags['issuer']],
]);
$insert($db, 'accounts', [
    [1, 'ragnar', $hash('account ragnar'), "Ragnar's notebook. Hide 3 is his, mostly.\nThe number of his locker at the reserve hut, and its code: " . $flags['state'], null],
    [2, 'hedda',  $hash('account hedda'),  'Nothing in your notebook yet.', null],
]);
$insert($db, 'staff', [[$sub('sunniva'), 'Sunniva Holt']]);
$db->commit();

foreach (['/var/lib/labidp/idp.db', '/var/lib/labidp/signing.pem', '/var/lib/labapp/app.db'] as $file) {
    chown($file, 'www-data');
    chgrp($file, 'www-data');
    chmod($file, 0600);
}

$settings = [
    'flags'   => $flags,
    'urls'    => ['app' => $app, 'idp' => $idp],
    'clients' => $secrets,
    'secrets' => ['cookie_key' => $from('passes', 40), 'visit_key' => $from('visits', 40)],
];
file_put_contents('/etc/websec/app.php', "<?php\nreturn " . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);
echo "seed: Fieldbook and Aviary ID are ready\n";
