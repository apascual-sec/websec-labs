<?php
/**
 * Sawhorse seed, run as root on every start, once MongoDB answers. It empties the twelve
 * databases, fills them again and writes down the flags and the app's own secrets. Whatever
 * is not a flag is derived from the flags, so it differs in every container and stays the
 * same after a restart.
 */
declare(strict_types=1);

use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Command;
use MongoDB\Driver\Manager;

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
if (!is_array($flags) || count($flags) !== 12) {
    fwrite(STDERR, "seed: LAB_FLAGS is missing\n");
    exit(1);
}
$from   = fn (string $room, string $what, int $length): string => substr(hash('sha256', $flags[$room] . '|' . $what) . hash('sha256', $what . '|' . $flags[$room]), 0, $length);
$digits = fn (string $room, string $what, int $length): string => str_pad((string) (hexdec($from($room, $what, 12)) % (10 ** $length)), $length, '0', STR_PAD_LEFT);
$day    = fn (int $ahead): string => date('Y-m-d', time() + $ahead * 86400);

// ---- wait for the database ------------------------------------------------------------------
$mongo = new Manager('mongodb://127.0.0.1:27017/?serverSelectionTimeoutMS=1000&connectTimeoutMS=1000');
for ($try = 1; ; $try++) {
    try {
        $mongo->executeCommand('admin', new Command(['ping' => 1]));
        break;
    } catch (Throwable $problem) {
        if ($try >= 90) {
            fwrite(STDERR, 'seed: MongoDB never answered: ' . $problem->getMessage() . "\n");
            exit(1);
        }
        usleep(500000);
    }
}

$fill = function (string $database, array $collections) use ($mongo): void {
    $mongo->executeCommand($database, new Command(['dropDatabase' => 1]));
    foreach ($collections as $collection => $documents) {
        $bulk = new BulkWrite(['ordered' => true]);
        foreach ($documents as $document) {
            $bulk->insert($document);
        }
        $mongo->executeBulkWrite($database . '.' . $collection, $bulk);
    }
};

// ---- the front desk: three volunteers -------------------------------------------------------
$fill('sh_desk', ['staff' => [
    ['username' => 'odile',   'name' => 'Odile Marsh',  'shift' => 'Tuesday',  'password' => $from('desk', 'odile', 20)],
    ['username' => 'kasimir', 'name' => 'Kasimir Lund', 'shift' => 'Thursday', 'password' => $from('desk', 'kasimir', 20)],
    ['username' => 'pru',     'name' => 'Pru Okafor',   'shift' => 'Saturday', 'password' => $from('desk', 'pru', 20)],
]]);

// ---- the catalogue: four shelves, and one more that no page links to ------------------------
$tool = fn (string $code, string $category, string $name, string $note, bool $out = false): array => compact('code', 'category', 'name', 'note', 'out');
$fill('sh_shelf', ['tools' => [
    $tool('T-001', 'hand-tools',  'Claw hammer',            'Hickory handle, re-wedged in the autumn.'),
    $tool('T-002', 'hand-tools',  'Tenon saw',              'Sharpened in November. Keep the guard on.', true),
    $tool('T-003', 'hand-tools',  'Spirit level, 600 mm',   'Checked against the long one: true.', true),
    $tool('T-004', 'hand-tools',  'Socket set, metric',     'The 10 mm is missing, as it always is.'),
    $tool('T-011', 'power-tools', 'Cordless drill',         'Two batteries. The charger lives in the case.', true),
    $tool('T-012', 'power-tools', 'Jigsaw',                 'Blades are in the lid. Bring your own for metal.'),
    $tool('T-014', 'power-tools', 'Belt sander',            'Loud. Ear defenders are on the hook next to it.', true),
    $tool('T-015', 'power-tools', 'Tile cutter',            'Wet cutter: empty the tray before you bring it back.', true),
    $tool('T-021', 'garden',      'Loppers',                'For branches up to three fingers thick.'),
    $tool('T-022', 'garden',      'Hedge trimmer',          'Corded. The extension reel is T-024.', true),
    $tool('T-023', 'garden',      'Wheelbarrow',            'New tyre in the spring.', true),
    $tool('T-031', 'ladders',     'Step ladder, 6 tread',   'Feet replaced. Do not stand on the top step.', true),
    $tool('T-032', 'ladders',     'Extension ladder, 4 m',  'Two people to carry it, one to foot it.'),
    $tool('T-033', 'ladders',     'Work platform',          'Folds flat. Mind your fingers on the hinges.'),
    $tool('B-001', 'back-room-' . $from('shelf', 'category', 6), 'Cash tin', 'Not for loan. Kept behind the desk. The label under the lid reads ' . $flags['shelf']),
]]);

// ---- the ledger: who has what, and one loan with a code nobody would type -------------------
$loan = fn (string $tool, string $item, string $member, string $due, string $note = ''): array => compact('tool', 'item', 'member', 'due', 'note');
$fill('sh_ledger', ['loans' => [
    $loan('T-014', 'Belt sander',          'Priya N.',  $day(6),  'Second belt is in the case.'),
    $loan('T-031', 'Step ladder, 6 tread', 'Gethin R.', $day(2)),
    $loan('T-011', 'Cordless drill',       'Sal D.',    $day(4),  'Charger not returned last time: remind.'),
    $loan('T-022', 'Hedge trimmer',        'Moira K.',  $day(5)),
    $loan('T-003', 'Spirit level, 600 mm', 'Anselm T.', $day(1)),
    $loan('T-015', 'Tile cutter',          'Priya N.',  $day(6),  'Kitchen floor. May need a second week.'),
    $loan('T-023', 'Wheelbarrow',          'Jo F.',     $day(3)),
    $loan('T-002', 'Tenon saw',            'Bex C.',    $day(7)),
    $loan('S-' . $from('ledger', 'code', 6), 'Spare key to the till', 'The treasurer', $day(30), 'Signed out by the committee. Written on the fob: ' . $flags['ledger']),
]]);

// ---- the key cabinet: five hooks, the keyholder's last --------------------------------------
$hook = fn (int $joined, string $member, string $name, array $hook) => ['member' => $member, 'name' => $name, 'pin' => $digits('keys', $member, 4), 'joined' => $joined, 'hook' => $hook];
$fill('sh_keys', ['members' => [
    $hook(1, 'probationer', 'Trial member (first month)', []),
    $hook(2, 'bex',         'Bex Calloway',               []),
    $hook(3, 'ines',        'Ines Okoro',                 ['Bike store']),
    $hook(4, 'tobias',      'Tobias Wren',                ['Timber rack padlock']),
    $hook(5, 'marguerite',  'Marguerite Sole, keyholder', ['Front door', 'Roller shutter', 'Tag on the ring: ' . $flags['keys']]),
]]);

// ---- the workshop door ----------------------------------------------------------------------
$fill('sh_workshop', ['members' => [
    ['member' => 'hollis', 'name' => 'Hollis Brandt', 'code' => $digits('workshop', 'hollis', 6)],
    ['member' => 'ines',   'name' => 'Ines Okoro',    'code' => $digits('workshop', 'ines', 6)],
    ['member' => 'sal',    'name' => 'Sal Deverell',  'code' => $digits('workshop', 'sal', 6)],
]]);

// ---- the treasurer --------------------------------------------------------------------------
$fill('sh_treasurer', ['staff' => [
    ['username' => 'wren', 'name' => 'Wren Abara', 'office' => 'treasurer', 'email' => 'treasurer@sawhorse.test',
     'password_hash' => password_hash($from('treasurer', 'passphrase', 30), PASSWORD_BCRYPT, ['cost' => 6])],
]]);

// ---- the returns kiosk ----------------------------------------------------------------------
$fill('sh_kiosk', ['cards' => [
    ['card' => 'SH-0007', 'pin' => $digits('kiosk', '0007', 4), 'name' => 'the caretaker', 'locker' => 1, 'inside' => 'the master key, and a luggage tag that reads ' . $flags['kiosk']],
    ['card' => 'SH-0031', 'pin' => $digits('kiosk', '0031', 4), 'name' => 'Dana Whitcombe', 'locker' => 4, 'inside' => 'nothing yet.'],
    ['card' => 'SH-0058', 'pin' => $digits('kiosk', '0058', 4), 'name' => 'Gethin Rhys',    'locker' => 6, 'inside' => 'one step ladder, due back Thursday.'],
]]);

// ---- the membership cards start empty: members join by themselves ---------------------------
$fill('sh_card', ['members' => [
    ['username' => 'lotte', 'password_hash' => password_hash($from('card', 'lotte', 30), PASSWORD_BCRYPT, ['cost' => 6]),
     'name' => 'Lotte Varga', 'phone' => '07700 900457', 'role' => 'committee', 'joined' => '2019-03-02'],
]]);

// ---- the stock list: every record has a padlock code that the search never shows ------------
$item = fn (string $code, string $name, string $shelf, int $qty, string $supplier, string $padlock, bool $listed = true): array => compact('code', 'name', 'shelf', 'qty', 'supplier', 'padlock', 'listed');
$lock = fn (string $code): string => $digits('stock', $code, 4);
$fill('sh_stock', ['stock' => [
    $item('S-101', 'Cordless drill, 18 V',   'A1', 3, 'Bought 2024',      $lock('S-101')),
    $item('S-102', 'Hammer drill, corded',   'A1', 1, 'Donated',          $lock('S-102')),
    $item('S-103', 'Drill bit set, masonry', 'A2', 4, 'Bought 2025',      $lock('S-103')),
    $item('S-104', 'Orbital sander',         'A3', 2, 'Donated',          $lock('S-104')),
    $item('S-105', 'Mitre saw',              'B1', 1, 'Grant, 2023',      $lock('S-105')),
    $item('S-106', 'Workbench, folding',     'B2', 2, 'Bought 2022',      $lock('S-106')),
    $item('S-107', 'Pressure washer',        'C1', 1, 'Donated',          $lock('S-107')),
    $item('S-108', 'Sack truck',             'C2', 2, 'Donated',          $lock('S-108')),
    $item('S-109', 'Dust extractor',         'C3', 1, 'Grant, 2023',      $lock('S-109')),
    $item('S-110', 'Paint sprayer',          'D1', 1, 'Bought 2025',      $lock('S-110'), false),
    $item('S-111', 'Floor sander',           'D2', 1, 'On loan to us',    $lock('S-111'), false),
    $item('S-112', 'Lockable site box',      'D4', 1, 'Donated',          $flags['stock']),
]]);

// ---- reports: a year of loans, and three collections next door ------------------------------
$loans = [];
$kinds = [['T-011', 'power-tools'], ['T-014', 'power-tools'], ['T-031', 'ladders'], ['T-022', 'garden'], ['T-003', 'hand-tools'], ['T-015', 'power-tools'], ['T-023', 'garden'], ['T-002', 'hand-tools'], ['T-032', 'ladders']];
for ($n = 0; $n < 36; $n++) {
    [$code, $category] = $kinds[($n * 5 + 2) % count($kinds)];
    $loans[] = ['tool' => $code, 'category' => $category, 'month' => sprintf('%d-%02d', (int) date('Y') - 1, $n % 12 + 1), 'days' => 3 + ($n * 7) % 13, 'member' => sprintf('M-%04d', 11 + ($n * 3) % 17)];
}
$fill('sh_reports', [
    'loans'   => $loans,
    'tools'   => array_map(fn (array $kind): array => ['code' => $kind[0], 'category' => $kind[1]], $kinds),
    'members' => [['number' => 'M-0011', 'name' => 'Priya Nair'], ['number' => 'M-0014', 'name' => 'Gethin Rhys'], ['number' => 'M-0017', 'name' => 'Sal Deverell']],
    'safe'    => [
        ['shelf' => 'top',    'item' => 'Petty cash tin',     'combination' => $flags['reports']],
        ['shelf' => 'bottom', 'item' => 'Spare padlock keys', 'combination' => 'none: ask the caretaker'],
    ],
]);

// ---- the newsletter: the members' book ------------------------------------------------------
$fill('sh_newsletter', ['members' => [
    ['number' => 'M-0001', 'name' => 'Rowan Achterberg', 'door_code' => $flags['newsletter']],
    ['number' => 'M-0002', 'name' => 'Wren Abara',       'door_code' => $digits('newsletter', '0002', 6)],
    ['number' => 'M-0003', 'name' => 'Lotte Varga',      'door_code' => $digits('newsletter', '0003', 6)],
    ['number' => 'M-0011', 'name' => 'Priya Nair',       'door_code' => $digits('newsletter', '0011', 6)],
    ['number' => 'M-0014', 'name' => 'Gethin Rhys',      'door_code' => $digits('newsletter', '0014', 6)],
    ['number' => 'M-0017', 'name' => 'Sal Deverell',     'door_code' => $digits('newsletter', '0017', 6)],
]]);

// ---- the committee: three officers, each with a password and three spare words --------------
$words   = ['chisel', 'mallet', 'rasp', 'auger', 'bevel', 'dowel', 'gimlet', 'plane', 'awl'];
$officer = function (int $seat, string $username, string $name, string $office) use ($from, $words): array {
    $spare = [];
    for ($n = 0; $n < 3; $n++) {
        $spare[] = $words[($seat - 1) * 3 + $n] . '-' . $from('committee', $username . $n, 8);
    }
    return ['username' => $username, 'name' => $name, 'office' => $office, 'seat' => $seat,
            'password' => $from('committee', $username, 18), 'spare_words' => $spare];
};
$fill('sh_committee', ['officers' => [
    $officer(1, 'rowan', 'Rowan Achterberg', 'chair'),
    $officer(2, 'wren',  'Wren Abara',       'treasurer'),
    $officer(3, 'lotte', 'Lotte Varga',      'secretary'),
]]);

// ---- what the app needs to know -------------------------------------------------------------
$settings = ['flags' => $flags, 'secrets' => ['cookie_key' => hash('sha256', 'passes|' . implode('|', $flags))]];
if (!is_dir('/etc/websec')) {
    mkdir('/etc/websec', 0755, true);
}
file_put_contents('/etc/websec/app.php', "<?php\nreturn " . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);
echo "seed: twelve databases filled\n";
