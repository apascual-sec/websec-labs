<?php
/**
 * Builds Staplebound's database from scratch. Run by the entrypoint on every start, as the web
 * user, with the flags of this container in LAB_FLAGS (JSON: challenge id => flag).
 */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';

$flags = json_decode((string) getenv('LAB_FLAGS'), true) ?: [];
$flag  = fn(string $id): string => (string) ($flags[$id] ?? 'FLAG{xss_unset}');

@unlink(DB_FILE);
db()->exec(<<<SQL
CREATE TABLE members (
    id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL,
    display TEXT NOT NULL, bio TEXT NOT NULL DEFAULT '', city TEXT NOT NULL DEFAULT '',
    website TEXT NOT NULL DEFAULT '', code TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'member',
    verified INTEGER NOT NULL DEFAULT 0, maker_request INTEGER NOT NULL DEFAULT 0, joined TEXT NOT NULL);
CREATE TABLE sessions (token TEXT PRIMARY KEY, member_id INTEGER NOT NULL, door TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE zines (
    id INTEGER PRIMARY KEY, member_id INTEGER NOT NULL, title TEXT NOT NULL, tagline TEXT NOT NULL,
    description TEXT NOT NULL, tags TEXT NOT NULL, pages INTEGER NOT NULL, year INTEGER NOT NULL,
    cover TEXT NOT NULL DEFAULT '', status TEXT NOT NULL DEFAULT 'listed', created INTEGER NOT NULL);
CREATE TABLE letters (id INTEGER PRIMARY KEY, zine_id INTEGER NOT NULL, member_id INTEGER NOT NULL, body TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE notices (id INTEGER PRIMARY KEY, member_id INTEGER NOT NULL, body TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE tickets (id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL, body TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE meets (id INTEGER PRIMARY KEY, city TEXT NOT NULL, venue TEXT NOT NULL, day TEXT NOT NULL, note TEXT NOT NULL);
CREATE TABLE secrets (k TEXT PRIMARY KEY, v TEXT NOT NULL);
SQL);

$nobody = password_hash(bin2hex(random_bytes(12)), PASSWORD_BCRYPT, ['cost' => 4]);
$member = function (string $username, string $display, string $city, string $bio, string $code,
                    string $role = 'member', string $joined = '2024-03-02', string $website = '') use ($nobody): int {
    q('INSERT INTO members (username, password, display, bio, city, website, code, role, verified, joined)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)', [$username, $nobody, $display, $bio, $city, $website, $code, $role, $joined]);
    return (int) db()->lastInsertId();
};
$plain = fn(): string => 'SB-' . random_int(1000, 9999) . '-' . strtoupper(bin2hex(random_bytes(1)));

// Makers
$oona    = $member('oona', 'Oona Varga', 'Whitby', 'Tide tables, seaweed and a long-arm stapler. I answer every letter.', $flag('letters'), 'maker', '2021-05-14', 'https://lowtide.example');
$hollis  = $member('hollis', 'Hollis Abara', 'Leeds', 'Night buses and the people asleep on them.', $plain(), 'maker', '2021-09-30');
$sunniva = $member('sunniva', 'Sunniva Dahl', 'Malmö', 'I fix radios and write down how.', $plain(), 'maker', '2022-01-08');
$wren    = $member('wren', 'Wren Okonjo', 'Ghent', 'Allotment holder. Mostly beans.', $plain(), 'maker', '2022-06-21');
$kasimir = $member('kasimir', 'Kasimir Lund', 'Kraków', 'Maps of places that are not there.', $plain(), 'maker', '2023-02-11');

// Volunteers and other members. Each keeps a collection code on the account page.
$member('ines',  'Ines Carvalho', 'Porto',   'Volunteer. I look after search.',               $flag('search'));
$member('teo',   'Teo Marchetti', 'Bologna', 'Volunteer. The shelf and its tags are mine.',   $flag('shelf'));
$member('mika',  'Mika Soininen', 'Tampere', 'Volunteer. I print the fair badges.',           $flag('badge'));
$member('juno',  'Juno Adeyemi',  'Bilbao',  'Volunteer. I keep the meets calendar.',         $flag('meets'));
$member('pax',   'Pax Lindqvist', 'Uppsala', 'Volunteer. I check covers and uploads.',        $flag('cover'));
$member('bram',  'Bram de Wit',   'Utrecht', 'Volunteer. I say hello to new members.',        $flag('website'));
$member('edith', 'Edith Navarro', 'Sevilla', 'I choose what goes on the front page.',         $flag('description'));
$member('agnes', 'Agnes Holm',    'Aarhus',  'Keeper of the board.',                          $flag('board'));
$member('otis',  'Otis Byrne',    'Cork',    'Reader. I click on things.',                    $flag('widget'));
$member('sam',   'Sam Whitlock',  'Hull',    'Volunteer. I pick up whatever nobody else does.', $plain());
$member('dot',   'Dot Ferreira',  'Lisboa',  'Back room.', $plain(), 'staff');
$member('root',  'The Stapler',   '',        'Console.',   $plain(), 'admin');

q('INSERT INTO secrets (k, v) VALUES (?, ?), (?, ?)', ['locker_master', $flag('support'), 'console_key', $flag('console')]);

$zine = function (int $maker, string $title, string $tagline, string $tags, int $pages, int $year, string $description): void {
    static $age = 0;
    $age += 86400 * 9;
    q('INSERT INTO zines (member_id, title, tagline, description, tags, pages, year, status, created) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
      [$maker, $title, $tagline, $description, $tags, $pages, $year, 'listed', time() - 86400 * 120 + $age]);
};
$zine($oona, 'Low Tide #4', 'What the sea leaves on the north shore in February.', 'nature,food', 28, 2025,
      '<p>Fourth issue. Dulse, pepper dulse and the one limpet recipe worth the effort. Printed in two colours on a machine older than me.</p><p><em>Swap for:</em> anything about bread.</p>');
$zine($oona, 'Low Tide #3', 'Autumn: wrack, storms and a borrowed boat.', 'nature', 24, 2024,
      '<p>The storm issue. Includes a fold-out tide table for a harbour that has since been rebuilt.</p>');
$zine($hollis, 'Bus Routes I Have Loved', 'Eleven night buses, ranked by how well you can sleep on them.', 'travel,photo', 36, 2024,
      '<p>Photographs taken through the top-deck front window between 1 and 5 in the morning. The N62 wins. It was never close.</p>');
$zine($hollis, 'Lost Property', 'Things left on the last bus home.', 'photo,poetry', 20, 2023,
      '<p>One glove. A birthday cake, uneaten. Forty items and a short poem for each.</p>');
$zine($sunniva, 'Soft Hardware', 'Opening things that say do not open.', 'diy', 40, 2025,
      '<p>Repair notes for six radios, two toasters and a keyboard that only played in D minor. Circuit drawings by hand.</p>');
$zine($sunniva, 'Small Machines', 'Motors you can build from a drinks can.', 'diy,comics', 16, 2023,
      '<p>A comic, mostly. The motor on page 9 really does work.</p>');
$zine($wren, 'The Allotment Year', 'Twelve months on plot 31B.', 'nature,food', 52, 2024,
      '<p>What I planted, what the pigeons ate and what was left. With a calendar you can cut out.</p>');
$zine($wren, 'Night Shift Recipes', 'Dinner at four in the morning.', 'food', 24, 2025,
      '<p>Collected from a hospital, a bakery and a sorting office. Everything here can be cooked in one pan and eaten standing up.</p>');
$zine($kasimir, 'Wrong Maps', 'Street plans of towns that were never built.', 'travel,comics', 32, 2025,
      '<p>Each map is drawn to scale. None of them will get you anywhere.</p>');
$zine($kasimir, 'Margins', 'What people write in library books.', 'poetry,photo', 28, 2022,
      '<p>Pencil notes, shopping lists and one marriage proposal, all found between the pages.</p>');

q('INSERT INTO letters (zine_id, member_id, body, created) VALUES (1, ?, ?, ?), (1, ?, ?, ?), (3, ?, ?, ?)',
  [$wren, 'The limpet recipe worked. I did not expect that.', time() - 86400 * 6,
   $kasimir, 'Do you post to Poland? I have maps.', time() - 86400 * 2,
   $sunniva, 'The N62 deserved it.', time() - 86400 * 11]);

q('INSERT INTO notices (member_id, body, created) VALUES (?, ?, ?), (?, ?, ?), (?, ?, ?)',
  [$sunniva, 'Looking for a long-arm stapler to borrow in Malmö. Will pay in solder.', time() - 86400 * 4,
   $hollis, '<b>Leeds meet moved</b> to the room above the bike shop. Same time.', time() - 86400 * 3,
   $wren, 'Free to a good home: 200 sheets of A3, slightly yellow.', time() - 86400]);

q("INSERT INTO meets (city, venue, day, note) VALUES
   ('Leeds', 'Above Crank & Co., Mabgate', '2027-01-16', 'Bring a table if you have one.'),
   ('Porto', 'Livraria Sem Fim, Rua do Almada', '2027-01-23', 'Riso demo at four.'),
   ('Ghent', 'De Stapel, Dok Noord', '2027-02-06', 'Swap only, no sales.'),
   ('Bilbao', 'Sala Tinta, Bilbao la Vieja', '2027-02-13', 'Workshop: one-sheet zines.'),
   ('Malmö', 'Verkstaden, Norra Grängesbergsgatan', '2027-02-27', 'Repair corner by Sunniva.'),
   ('Kraków', 'Pracownia Papier, Kazimierz', '2027-03-13', 'First meet here. Come early.'),
   ('Leeds', 'Hyde Park Book Club', '2027-03-20', 'Evening meet, 6 to 9.')");

echo "[seed] ", (int) db()->query('SELECT COUNT(*) FROM members')->fetchColumn(), " members, ",
     (int) db()->query('SELECT COUNT(*) FROM zines')->fetchColumn(), " zines\n";
