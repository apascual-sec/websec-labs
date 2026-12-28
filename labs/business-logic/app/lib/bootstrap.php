<?php
/**
 * Saturday Market: shared plumbing. Database, the session, wallets, baskets, orders and the
 * page frame. Queries are prepared and output is encoded everywhere. The bugs of this lab are
 * in the rules of each stall: what it lets you send, in which order, and how often.
 */
declare(strict_types=1);

const DB_FILE = '/var/lib/labapp/app.db';
const START   = 1000;                       // every customer starts each stall with 10.00 tokens

function db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . DB_FILE);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA busy_timeout = 8000');
    }
    return $db;
}

function q(string $sql, array $args = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement;
}

function row(string $sql, array $args = []): ?array
{
    return q($sql, $args)->fetch() ?: null;
}

function rows(string $sql, array $args = []): array
{
    return q($sql, $args)->fetchAll();
}

function h(null|string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(string $name, int $max = 200, ?array $from = null): string
{
    $value = ($from ?? $_POST)[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function tokens(int $cents): string
{
    return ($cents < 0 ? '-' : '') . number_format(abs($cents) / 100, 2);
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

// ---- the session --------------------------------------------------------------------------
function sign_in(int $user): void
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, user_id, created) VALUES (?, ?, ?)', [$token, $user, time()]);
    setcookie('sm_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function me(): ?array
{
    static $me = false;
    if ($me === false) {
        $token = $_COOKIE['sm_session'] ?? '';
        $me    = is_string($token) && preg_match('/^[0-9a-f]{32}$/', $token)
            ? row('SELECT u.* FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.token = ? AND s.created > ?', [$token, time() - 14400])
            : null;
    }
    return $me;
}

function need(): array
{
    return me() ?? redirect('/login');
}

// ---- the market ---------------------------------------------------------------------------
// stall => [name of the stall, what it sells, colour of the awning, [sku => [name, cents]], the special]
const STALLS = [
    'price'    => ['The Bee\'s Knees', 'Honey, straight from the hive', '#e0a100',
                   ['clover' => ['Clover honey, small jar', 450], 'comb' => ['Honeycomb', 700], 'heather' => ['Heather honey, the big jar', 4500]], 'heather'],
    'quantity' => ['Roots & Shoots', 'Fruit and veg, sold by the piece', '#3c8d40',
                   ['carrot' => ['Bunch of carrots', 120], 'leek' => ['Leek', 90], 'apple' => ['Bag of apples', 250], 'truffle' => ['Black truffle', 6000]], 'truffle'],
    'coupon'   => ['Curd Nerds', 'Cheese, cut to order', '#d98324',
                   ['cheddar' => ['Farmhouse cheddar', 600], 'brie' => ['Ripe brie', 550], 'stilton' => ['A whole wheel of Stilton', 4800]], 'stilton'],
    'rounding' => ['Loose Leaf', 'Tea by the gram, and a little saffron', '#7a5c3e',
                   ['saffron' => ['Saffron, one-gram tin', 1100]], 'saffron'],
    'giftcard' => ['Rise & Shine', 'Bread, buns and gift cards', '#c2553a',
                   ['loaf' => ['Sourdough loaf', 450], 'bun' => ['Cinnamon bun', 250], 'card' => ['Gift card, worth 10.00', 1000], 'cake' => ['Three-tier wedding cake', 3000]], 'cake'],
    'workflow' => ['Net Gains', 'Fish, landed this morning', '#2f7f93',
                   ['mackerel' => ['Mackerel, each', 300], 'crab' => ['Dressed crab', 800], 'lobster' => ['Lobster', 5500]], 'lobster'],
    'callback' => ['Prime Cuts', 'The butcher. Cards only, through MarketPay', '#a3323a',
                   ['sausages' => ['Six sausages', 500], 'chops' => ['Lamb chops', 900], 'rib' => ['Rib of beef', 5200]], 'rib'],
    'voucher'  => ['Second Crack', 'Coffee, roasted behind the van', '#5d4037',
                   ['flatwhite' => ['Flat white', 320], 'beans' => ['House beans, 250 g', 850], 'geisha' => ['Geisha beans, the good tin', 1900]], 'geisha'],
    'basket'   => ['Stem & Petal', 'Flowers, wrapped while you wait', '#b8478f',
                   ['tulips' => ['Bunch of tulips', 600], 'posy' => ['Posy', 400], 'arch' => ['Wedding arch', 8000]], 'arch'],
    'loyalty'  => ['Cork & Barrel', 'Wine, with a stamp card', '#6d2f52',
                   ['red' => ['House red', 1000], 'white' => ['House white', 900], 'magnum' => ['Magnum of champagne', 1600]], 'magnum'],
];

function stall(string $slug): array
{
    return STALLS[$slug] ?? not_found();
}

function item(string $stall, string $sku): ?array
{
    return STALLS[$stall][3][$sku] ?? null;
}

function wallet(int $user, string $stall): int
{
    return (int) (row('SELECT cents FROM wallets WHERE user_id = ? AND stall = ?', [$user, $stall])['cents'] ?? 0);
}

function credit(int $user, string $stall, int $cents): void
{
    q('UPDATE wallets SET cents = cents + ? WHERE user_id = ? AND stall = ?', [$cents, $user, $stall]);
}

/** Takes the money if it is there, in one statement, so that a wallet never goes below zero. */
function charge(int $user, string $stall, int $cents): bool
{
    return q('UPDATE wallets SET cents = cents - ? WHERE user_id = ? AND stall = ? AND cents >= ?', [$cents, $user, $stall, $cents])->rowCount() === 1;
}

function note(int $user, string $stall, string $key): string
{
    return (string) (row('SELECT v FROM notes WHERE user_id = ? AND stall = ? AND k = ?', [$user, $stall, $key])['v'] ?? '');
}

function jot(int $user, string $stall, string $key, string|int $value): void
{
    q('INSERT INTO notes (user_id, stall, k, v) VALUES (?, ?, ?, ?) ON CONFLICT (user_id, stall, k) DO UPDATE SET v = excluded.v', [$user, $stall, $key, (string) $value]);
}

/** The basket of a customer at a stall: [[sku, name, qty, cents], ...] and its total. */
function basket(int $user, string $stall): array
{
    $lines = [];
    $total = 0;
    foreach (rows('SELECT sku, qty FROM baskets WHERE user_id = ? AND stall = ? ORDER BY sku', [$user, $stall]) as $line) {
        $item = item($stall, $line['sku']);
        if ($item !== null) {
            $lines[] = ['sku' => $line['sku'], 'name' => $item[0], 'qty' => (int) $line['qty'], 'cents' => $item[1]];
            $total  += (int) $line['qty'] * $item[1];
        }
    }
    return [$lines, $total];
}

function empty_basket(int $user, string $stall): void
{
    q('DELETE FROM baskets WHERE user_id = ? AND stall = ?', [$user, $stall]);
}

function place_order(int $user, string $stall, array $lines, int $total, string $status, string $extra = ''): int
{
    q('INSERT INTO orders (user_id, stall, lines, total, status, extra, created) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$user, $stall, json_encode($lines), $total, $status, $extra, time()]);
    return (int) db()->lastInsertId();
}

function order_of(int $user, string $stall, string $id): array
{
    return row('SELECT * FROM orders WHERE id = ? AND user_id = ? AND stall = ?', [(int) $id, $user, $stall]) ?? refuse('That is not one of your orders at this stall.', 404);
}

// ---- the page frame -----------------------------------------------------------------------
function page(string $title, callable $body, int $status = 200): never
{
    http_response_code($status);
    $me = me();
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Saturday Market</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="name" href="/">Saturday Market</a>
  <nav>
    <?php if ($me): ?>
    <a href="/">Stalls</a><a href="/orders">My orders</a>
    <form method="post" action="/logout"><span><?= h($me['username']) ?></span><button class="link">Sign out</button></form>
    <?php else: ?>
    <a href="/login">Sign in</a><a class="cta" href="/join">Get a market card</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Saturday Market · Corn Exchange Square · eight till two, rain or shine</span>
  <span>Prices in market tokens</span>
</footer>
</body>
</html>
<?php
    exit;
}

function refuse(string $message, int $status = 400, string $back = '/'): never
{
    page('Sorry', function () use ($message, $back) { ?>
<section class="board narrow">
  <p class="chalk big">Sorry, love.</p>
  <p><?= h($message) ?></p>
  <p><a class="button" href="<?= h($back) ?>">Back</a></p>
</section>
<?php }, $status);
}

function not_found(): never
{
    refuse('There is no stall there.', 404);
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES), "\n";
    exit;
}
