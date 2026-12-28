<?php
/**
 * Longwave seed, run as root on every start: a fresh database, the flags and the app's own
 * secrets. Whatever is not a flag is derived from the flags, so it differs in every
 * container and stays the same after a restart.
 */
declare(strict_types=1);

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
if (!is_array($flags) || count($flags) !== 11) {
    fwrite(STDERR, "seed: LAB_FLAGS is missing\n");
    exit(1);
}
$from   = fn (string $what, int $length): string => substr(hash('sha256', $what . '|' . implode('|', $flags)) . hash('sha256', implode('|', $flags) . '|' . $what), 0, $length);
$digits = fn (string $what, int $length): string => str_pad((string) (hexdec($from($what, 12)) % (10 ** $length)), $length, '0', STR_PAD_LEFT);
$hash   = fn (string $what): string => password_hash($from('password of ' . $what, 30), PASSWORD_BCRYPT, ['cost' => 6]);
$day    = fn (int $ago): string => date('Y-m-d', time() - $ago * 86400);

@unlink('/var/lib/labapp/app.db');
$db = new PDO('sqlite:/var/lib/labapp/app.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(<<<'SQL'
CREATE TABLE presenters (id INTEGER PRIMARY KEY, name TEXT, bio TEXT, mobile TEXT, keyFob TEXT);
CREATE TABLE shows (id INTEGER PRIMARY KEY, title TEXT, slot TEXT, blurb TEXT, presenter INTEGER);
CREATE TABLE episodes (id INTEGER PRIMARY KEY, show INTEGER, number INTEGER UNIQUE, title TEXT, aired TEXT, published INTEGER, notes TEXT);
CREATE TABLE listeners (id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, email TEXT, role TEXT, memberSince TEXT, cardNote TEXT);
CREATE TABLE dedications (id INTEGER PRIMARY KEY, listener INTEGER, show INTEGER, message TEXT, sentAt TEXT);
CREATE TABLE messages (id INTEGER PRIMARY KEY, listener INTEGER, subject TEXT, body TEXT, sentAt TEXT);
CREATE TABLE recordings (reel TEXT PRIMARY KEY, year INTEGER, title TEXT, minutes INTEGER);
CREATE TABLE tapes (label TEXT PRIMARY KEY, year INTEGER, reason TEXT);
CREATE TABLE staff (id INTEGER PRIMARY KEY, username TEXT UNIQUE, name TEXT, role TEXT, password TEXT, resetCode TEXT, resetTries INTEGER DEFAULT 0, resetAt INTEGER DEFAULT 0);
CREATE TABLE sessions (token TEXT PRIMARY KEY, kind TEXT, subject INTEGER, created INTEGER);
CREATE TABLE limits (name TEXT PRIMARY KEY, started INTEGER, used INTEGER);
SQL);

$insert = function (string $table, array $rows) use ($db): void {
    foreach ($rows as $row) {
        $db->prepare("INSERT INTO $table VALUES (" . implode(', ', array_fill(0, count($row), '?')) . ')')->execute($row);
    }
};
$db->beginTransaction();

$insert('presenters', [
    [1, 'Maud Okonjo',     'Up before the trawlers. Maud has opened the station every weekday morning for eleven years.', '07700 900112', 'KF-2231'],
    [2, 'Ines Calder',     'Station manager, and the voice of The Mending Hour: darning, bicycles, radios, anything with a seam.', '07700 900147', 'KF-0817'],
    [3, 'Tomas Reyes',     'Our engineer. Reads the tide tables on Wednesdays and climbs the mast when the wind allows.', '07700 900163', $flags['fields']],
    [4, 'Aurelio Pike',    'Night owl, record collector, last ferry home. Friday nights are his.', '07700 900121', 'KF-3904'],
    [5, 'Wilhelmina Tran', 'Former harbour pilot. Knows every ship in the roads by the sound of its horn.', '07700 900188', 'KF-1570'],
]);
$insert('shows', [
    [1, 'Breakfast on the Slipway', 'Weekdays 07:00',   'Weather, the fish market prices and whoever walks past the window.', 1],
    [2, 'The Mending Hour',         'Weekdays 10:00',   'Bring it in broken. Ines and her guests mend it on air, or explain why not.', 2],
    [3, 'Tide Tables',              'Wednesdays 13:00', 'High water, low water and half an hour of listeners arguing about moorings.', 3],
    [4, 'Night Ferry',              'Fridays 21:00',    'Three hours of records for the last crossing. No requests, no apologies.', 4],
    [5, 'Shipping Lanes',           'Daily 06:00',      'What is coming in, what is going out, and what is waiting for a berth.', 5],
    [6, 'Harbour Requests',         'Sundays 15:00',    'Your dedications, read out on the hour, and the records that go with them.', 1],
]);
$episode = fn (int $show, int $number, string $title, int $ago, string $notes, int $published = 1): array => [null, $show, $number, $title, $published ? $day($ago) : null, $published, $notes];
$insert('episodes', [
    $episode(1, 31, 'The baker who never sleeps',      40, 'Maud visits the bakery on Quay Street at four in the morning.'),
    $episode(1, 32, 'Fog signals',                     33, 'Why the horn sounds different from the north pier.'),
    $episode(1, 33, 'Market day',                      26, 'Prices from the fish market, live from the auction floor.'),
    $episode(2, 34, 'A zip is not a mystery',          38, 'Ines replaces a zip in eleven minutes and talks through every stitch.'),
    $episode(2, 35, 'Valve radios',                    31, 'A listener brings in his grandmother\'s set. It hums, then it sings.'),
    $episode(2, 36, 'Puncture clinic',                 24, 'Three bicycles, one bucket of water.'),
    $episode(3, 37, 'Spring tides explained',          37, 'Tomas draws the moon on the studio window.'),
    $episode(3, 38, 'The mooring dispute',             30, 'Two listeners, one buoy. The harbourmaster calls in.'),
    $episode(3, 39, 'Mast day',                        23, 'Recorded forty metres up, with a safety line and a flask.'),
    $episode(3, 40, 'What the barometer knows',        16, 'Pressure, patience and a correction to last week.'),
    $episode(4, 41, 'B-sides for the last crossing',   29, 'Aurelio plays only flip sides for three hours.'),
    $episode(4, 42, 'The night the ferry did not run', 22, 'Storm records, and calls from people stuck on the wrong side.'),
    $episode(4, 43, 'An hour with the harbour board',   0, 'Recorded on Tuesday and embargoed until the board has voted. Not for broadcast or for the website before then. Reference for the press office: ' . $flags['episode'], 0),
    $episode(4, 44, 'Shellac only',                    15, 'Nothing pressed after 1955.'),
    $episode(5, 45, 'Three tankers and a tall ship',    9, 'Wilhelmina names every vessel in the roads at dawn.'),
    $episode(5, 46, 'Pilots\' ladder',                  2, 'How you board a moving ship, by somebody who did it for thirty years.'),
]);
$insert('listeners', [
    [1, 'hester',   $hash('hester'),   'hester.quine@listeners.test',  'PATRON',   '1998-05-01', 'Patron since the first broadcast. Seat by the window at open days.'],
    [2, 'quill',    $hash('quill'),    'quill@longwave.test',          'PRODUCER', '2016-09-12', 'Producer, Night Ferry. Locker 7 in the corridor; the combination is ' . $flags['node']],
    [3, 'dolores',  $hash('dolores'),  'dolores@longwave.test',        'PRODUCER', '2012-02-20', 'Producer, Harbour Requests. Reads every link listeners send her.'],
    [4, 'barnaby',  $hash('barnaby'),  'barnaby@listeners.test',       'LISTENER', '2021-11-03', 'Welcome to the club.'],
    [5, 'saoirse',  $hash('saoirse'),  'saoirse@listeners.test',       'LISTENER', '2023-04-18', 'Welcome to the club.'],
    [6, 'ottoline', $hash('ottoline'), 'ottoline@listeners.test',      'LISTENER', '2024-08-30', 'Welcome to the club.'],
]);
$insert('dedications', [
    [null, 4, 6, 'For my dad on the Mary Ellen, back on Thursday. Put the kettle on.', $day(6) . ' 14:10'],
    [null, 5, 6, 'To everyone at the net loft. You know what you did.', $day(5) . ' 09:42'],
    [null, 1, 2, 'For Ines, who mended my reading lamp in 2003. It still works.', $day(4) . ' 10:31'],
    [null, 6, 4, 'Something slow for the nurses on nights at St Brannoc\'s.', $day(3) . ' 21:15'],
    [null, 2, 4, 'From the producer\'s chair: thank you for not sending requests.', $day(2) . ' 22:02'],
    [null, 4, 1, 'Happy seventieth, Auntie Pru. Maud, please say it properly this time.', $day(1) . ' 07:20'],
]);
$insert('messages', [
    [null, 1, 'Your patron\'s pass', 'Thank you for another year, Hester. Your pass for the harbour concert is at the gate. Give this reference: ' . $flags['takeover'], $day(3) . ' 11:00'],
    [null, 1, 'Open day', 'The studio is open on the first Saturday of the month. Tea from two.', $day(20) . ' 09:00'],
    [null, 3, 'Outside broadcast, Saturday', 'Dolores: the van is booked from eight. The code for its key safe is ' . $flags['csrf'], $day(1) . ' 16:45'],
    [null, 3, 'Dedications backlog', 'Forty-one waiting since Sunday. Barnaby has sent six.', $day(2) . ' 08:10'],
    [null, 4, 'Welcome aboard', 'Thank you for joining. Dedications are read out on the hour.', $day(30) . ' 12:00'],
]);
$insert('recordings', [
    ['R-1998-01', 1998, 'First broadcast, from the lifeboat station', 58],
    ['R-1998-07', 1998, 'Regatta commentary', 121],
    ['R-2004-03', 2004, 'Election night, counted in the fish market', 240],
    ['R-2004-11', 2004, 'Carols on the quay', 64],
    ['R-2011-05', 2011, 'The storm of the ninth of May, as it happened', 187],
    ['R-2011-09', 2011, 'Harbour concert: the silver band', 73],
    ['R-2019-02', 2019, 'Twenty-one years on air: the phone-in', 95],
    ['R-2019-08', 2019, 'Tall ships week, daily round-up', 44],
    ['R-2024-04', 2024, 'New transmitter, first test', 12],
    ['R-2024-10', 2024, 'Outside broadcast from the lighthouse', 88],
]);
$insert('tapes', [
    ['W-2004-02', 2004, 'Withdrawn: the tape was recorded over with a football match.'],
    ['W-2011-06', 2011, 'Withdrawn at the mayor\'s request. Kept in the manager\'s desk; the label on the box reads ' . $flags['typed']],
    ['W-2019-04', 2019, 'Withdrawn: the guest asked for it back.'],
]);
$insert('staff', [
    [1, 'ines',  'Ines Calder', 'MANAGER',   $hash('staff ines'),  null, 0, 0],
    [2, 'tomas', 'Tomas Reyes', 'ENGINEER',  $hash('staff tomas'), null, 0, 0],
    [3, 'bea',   'Bea Anstey',  'VOLUNTEER', $hash('staff bea'),   null, 0, 0],
]);
$db->commit();
chown('/var/lib/labapp/app.db', 'www-data');
chgrp('/var/lib/labapp/app.db', 'www-data');

$settings = ['flags' => $flags, 'secrets' => ['visit_key' => $from('visits', 40), 'door_pin' => $digits('studio door', 4)]];
file_put_contents('/etc/websec/app.php', "<?php\nreturn " . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);
echo "seed: Longwave is ready\n";
