<?php
/**
 * The saleroom's line: one small WebSocket server for three lines.
 *
 *   /ws         the saleroom    anybody may open it; a bidder is known by the cookie of the handshake
 *   /ws/phone   telephone bids  for a desktop program, so web pages are turned away
 *   /ws/till    the cashier     staff cookie, our own origin and a ticket
 *
 * Messages are JSON objects with a "type". Run as:  php socketd.php 127.0.0.1:8449
 */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/wire.php';
require '/opt/websec/victim/queue.php';

$peers  = [];
$strike = [];                       // wrong PINs: address => [how many, locked until]
$knock  = 0;                        // when the clerk was last called to her desk
$beat   = time();
$home   = cfg('app_url');

function tell(Peer $peer, array $message): void
{
    $peer->out .= ws_frame((string) json_encode($message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

function words(array $message, string $name, int $max = 200): string
{
    return is_string($message[$name] ?? null) ? substr(trim($message[$name]), 0, $max) : '';
}

function number(array $message, string $name): int
{
    return is_scalar($message[$name] ?? null) ? (int) $message[$name] : 0;
}

/** Where the other end says it is. Behind the web server that is the first name on the forwarded list. */
function caller(Peer $peer): string
{
    $forwarded = trim(explode(',', $peer->header('X-Forwarded-For'))[0]);
    return $forwarded !== '' ? substr($forwarded, 0, 45) : (string) stream_socket_get_name($peer->stream, true);
}

// ---- who gets a line ------------------------------------------------------------------------
$gate = function (Peer $peer) use ($home): ?array {
    $peer->state['who']  = bidder_of($peer->cookies['pd_session'] ?? $peer->cookies['pd_session_compat'] ?? null);
    $peer->state['role'] = 'bidder';
    switch ($peer->path) {
        case '/ws':
            // the saleroom is a public room. Who is asking only matters for what they ask
            return null;
        case '/ws/phone':
            // the telephone bidders' program is not a web page: it sends no Origin, or the word null
            $from = $peer->header('Origin');
            return $from === '' || $from === 'null' || $from === $home ? null : [403, 'The telephone line is not for web pages.'];
        case '/ws/till':
            if ($peer->header('Origin') !== $home) {
                return [403, 'The till opens from Paddle only.'];
            }
            $staff = bidder_of($peer->cookies['pd_staff'] ?? null);
            if (!$staff || !$staff['staff']) {
                return [401, 'The till is for staff.'];
            }
            $peer->state['who'] = $staff;
            return null;
    }
    return [404, 'No line here.'];
};

// ---- the saleroom -----------------------------------------------------------------------------
const TYPES = [
    'hello'     => 'say who you are; the room answers with tonight\'s lots',
    'watch'     => 'lot: follow one lot',
    'bid'       => 'lot, amount: bid on a lot (bidders)',
    'search'    => 'q: search the catalogue',
    'ask'       => 'text: a question for the desk (bidders)',
    'invoice'   => 'number: one of your invoices (bidders)',
    'inbox'     => 'messages from the house (bidders)',
    'join'      => 'room: lot-<number>, or porters',
    'consignor' => 'lot: who is selling it (for the cataloguers)',
    'reserves'  => 'the reserve of every lot (for the auctioneer)',
    'unlock'    => 'paddle, pin: a telephone bidder\'s commission bids',
    'help'      => 'this list',
];

function saleroom(Peer $peer, array $message): void
{
    global $peers, $strike, $knock;
    $who  = $peer->state['who'];
    $type = words($message, 'type', 30);
    $need = function () use ($peer, $who): bool {
        if ($who === null) {
            tell($peer, ['type' => 'error', 'error' => 'Sign in first: this is for bidders.']);
        }
        return $who !== null;
    };
    switch ($type) {
        case 'hello':
            // the page says what it is: the bidders' page says "bidder", the rostrum's says "auctioneer"
            $peer->state['role'] = words($message, 'role', 20) ?: 'bidder';
            tell($peer, ['type' => 'welcome', 'you' => $who ? ['name' => $who['name'], 'paddle' => (int) $who['paddle']] : null,
                         'role' => $peer->state['role'], 'lots' => rows('SELECT id, title, estimate, price, leader FROM lots ORDER BY id')]);
            return;

        case 'watch':
            $lot = row('SELECT id, title, estimate, price, leader FROM lots WHERE id = ?', [number($message, 'lot')]);
            $peer->state['watch'] = $lot ? (int) $lot['id'] : 0;
            tell($peer, $lot ? ['type' => 'lot'] + $lot : ['type' => 'error', 'error' => 'No such lot.']);
            return;

        case 'bid':
            if (!$need()) {
                return;
            }
            $lot    = row('SELECT * FROM lots WHERE id = ?', [number($message, 'lot')]);
            $amount = number($message, 'amount');
            if (!$lot || $amount <= (int) $lot['price'] || $amount > 100000) {
                tell($peer, ['type' => 'error', 'error' => $lot ? 'The bid is with the room at £' . $lot['price'] . '. Bid more.' : 'No such lot.']);
                return;
            }
            q('UPDATE lots SET price = ?, leader = ? WHERE id = ?', [$amount, $who['paddle'], $lot['id']]);
            foreach ($peers as $other) {
                if ($other->open && $other->path === '/ws') {
                    tell($other, ['type' => 'price', 'lot' => (int) $lot['id'], 'price' => $amount, 'leader' => (int) $who['paddle']]);
                }
            }
            return;

        case 'search':
            try {
                tell($peer, ['type' => 'found', 'q' => words($message, 'q'), 'results' => catalogue_search(words($message, 'q'))]);
            } catch (PDOException) {
                tell($peer, ['type' => 'error', 'error' => 'The catalogue could not be read.']);
            }
            return;

        case 'ask':
            if (!$need()) {
                return;
            }
            $text = words($message, 'text', 2000);
            if ($text === '') {
                tell($peer, ['type' => 'error', 'error' => 'Ask something.']);
                return;
            }
            q('INSERT INTO desk (bidder, text, at, seen) VALUES (?, ?, ?, 0)', [$who['username'], $text, date('H:i')]);
            tell($peer, ['type' => 'asked', 'note' => 'The clerk has your question.']);
            return;

        case 'invoice':
            if (!$need()) {
                return;
            }
            $invoice = row('SELECT i.number, b.name AS bidder, i.lot, i.amount, i.note FROM invoices i JOIN bidders b ON b.id = i.bidder_id WHERE i.number = ?', [number($message, 'number')]);
            tell($peer, $invoice ? ['type' => 'invoice'] + $invoice : ['type' => 'error', 'error' => 'No such invoice.']);
            return;

        case 'inbox':
            if (!$need()) {
                return;
            }
            tell($peer, ['type' => 'inbox', 'messages' => rows('SELECT body, at FROM inbox WHERE bidder_id = ? ORDER BY id DESC LIMIT 20', [$who['id']])]);
            return;

        case 'join':
            $room = words($message, 'room', 30);
            if (!preg_match('/^(porters|lot-\d{1,3})$/', $room)) {
                tell($peer, ['type' => 'error', 'error' => 'No such room.']);
                return;
            }
            $peer->state['rooms'][$room] = true;
            tell($peer, ['type' => 'joined', 'room' => $room, 'recent' => rows('SELECT text, at FROM board WHERE room = ? ORDER BY id DESC LIMIT 10', [$room])]);
            return;

        case 'consignor':
            $seller = row('SELECT lot, name, note FROM consignors WHERE lot = ?', [number($message, 'lot')]);
            tell($peer, $seller ? ['type' => 'consignor'] + $seller : ['type' => 'error', 'error' => 'No consignor on file for that lot.']);
            return;

        case 'reserves':
            if ($peer->state['role'] !== 'auctioneer') {
                tell($peer, ['type' => 'error', 'error' => 'Reserves are for the auctioneer.']);
                return;
            }
            tell($peer, ['type' => 'reserves', 'reserves' => rows('SELECT lot, reserve FROM reserves ORDER BY lot'), 'buy_in_password' => app('flags', 'gavel')]);
            return;

        case 'unlock':
            $from = caller($peer);
            [$wrong, $until] = $strike[$from] ?? [0, 0];
            if ($until > time()) {
                tell($peer, ['type' => 'error', 'error' => 'Too many wrong PINs from ' . $from . '. That address is locked for ' . (int) ceil(($until - time()) / 60) . ' more minutes.']);
                return;
            }
            $line = row('SELECT paddle, pin, note FROM phone WHERE paddle = ?', [number($message, 'paddle')]);
            if ($line && hash_equals($line['pin'], words($message, 'pin', 8))) {
                unset($strike[$from]);
                tell($peer, ['type' => 'unlocked', 'paddle' => (int) $line['paddle'], 'commission' => $line['note']]);
                return;
            }
            $wrong++;
            $strike[$from] = [$wrong, $wrong >= 3 ? time() + 600 : 0];
            if (count($strike) > 20000) {
                $strike = array_slice($strike, -5000, null, true);
            }
            tell($peer, ['type' => 'error', 'error' => $line ? 'Wrong PIN. ' . max(0, 3 - $wrong) . ' tries left from ' . $from . '.' : 'No telephone bidder has that paddle.']);
            return;

        case 'help':
            tell($peer, ['type' => 'help', 'types' => TYPES]);
            return;
    }
    tell($peer, ['type' => 'error', 'error' => 'The room does not know that type. Ask for help.']);
}

// ---- the telephone line ---------------------------------------------------------------------------
function telephone(Peer $peer, array $message): void
{
    $who = $peer->state['who'];
    switch (words($message, 'type', 30)) {
        case 'hello':
            tell($peer, ['type' => 'welcome', 'line' => 'telephone bids', 'you' => $who ? ['name' => $who['name'], 'paddle' => (int) $who['paddle']] : null, 'types' => ['hello', 'line']]);
            return;
        case 'line':
            if ($who === null) {
                tell($peer, ['type' => 'error', 'error' => 'Sign in first: the line is for registered bidders.']);
                return;
            }
            $line = row('SELECT note FROM lines WHERE bidder_id = ?', [$who['id']]);
            tell($peer, ['type' => 'line', 'paddle' => (int) $who['paddle'], 'instructions' => $line['note'] ?? 'No telephone line is registered to this paddle. Ask the desk for one.']);
            return;
    }
    tell($peer, ['type' => 'error', 'error' => 'The line understands hello and line.']);
}

// ---- the till -------------------------------------------------------------------------------------
function till(Peer $peer, array $message): void
{
    switch (words($message, 'type', 30)) {
        case 'ticket':
            $ticket = row('SELECT ticket FROM tickets WHERE ticket = ? AND used = 0 AND created > ?', [words($message, 'ticket', 40), time() - 30]);
            if (!$ticket) {
                tell($peer, ['type' => 'error', 'error' => 'That ticket is wrong, used or older than thirty seconds.']);
                return;
            }
            q('UPDATE tickets SET used = 1 WHERE ticket = ?', [$ticket['ticket']]);
            $peer->state['till'] = true;
            tell($peer, ['type' => 'open']);
            return;
        case 'float':
            if (empty($peer->state['till'])) {
                tell($peer, ['type' => 'error', 'error' => 'Show a ticket first.']);
                return;
            }
            tell($peer, ['type' => 'float', 'float' => '£250 in the drawer', 'strong_room' => app('flags', 'strongroom')]);
            return;
    }
    tell($peer, ['type' => 'error', 'error' => 'The till understands ticket and float.']);
}

$hear = function (Peer $peer, string $text): void {
    $message = json_decode($text, true);
    if (!is_array($message)) {
        tell($peer, ['type' => 'error', 'error' => 'Messages are JSON objects with a "type".']);
        return;
    }
    match ($peer->path) {
        '/ws/phone' => telephone($peer, $message),
        '/ws/till'  => till($peer, $message),
        default     => saleroom($peer, $message),
    };
};

$tick = function () use (&$peers, &$knock, &$beat, $home): void {
    $now = time();
    // a question on the desk and nobody reading: the clerk comes over
    if ($now - $knock >= 10 && row('SELECT 1 FROM desk WHERE seen = 0')) {
        $knock = $now;
        $door  = $home . '/visit?as=nell&pass=' . hash_hmac('sha256', 'visit|nell', app('secrets', 'visit_key'));
        victim_enqueue('websockets/nell', [], [['goto', $door], ['goto', $home . '/desk'], ['wait', 5]]);
    }
    if ($now - $beat >= 20) {
        $beat = $now;
        // the room bids too, a little at a time, and the lines are kept awake
        $lot = row('SELECT id, price FROM lots WHERE price < ceiling ORDER BY RANDOM() LIMIT 1');
        if ($lot) {
            $price = (int) $lot['price'] + 10;
            q('UPDATE lots SET price = ?, leader = 0 WHERE id = ?', [$price, $lot['id']]);
        }
        foreach ($peers as $peer) {
            if (!$peer->open) {
                continue;
            }
            $peer->out .= ws_frame('', 9);
            if ($lot && $peer->path === '/ws') {
                tell($peer, ['type' => 'price', 'lot' => (int) $lot['id'], 'price' => $price, 'leader' => 0]);
            }
        }
        q('DELETE FROM tickets WHERE created < ?', [$now - 300]);
    }
};

echo "[socket] listening on {$argv[1]}\n";
ws_serve($argv[1] ?? '127.0.0.1:8449', $gate, $hear, function (Peer $peer): void {}, $tick, $peers);
