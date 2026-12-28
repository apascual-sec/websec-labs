<?php
/**
 * Paddle front controller: the pages. Everything that moves (bids, searches as you type,
 * questions to the desk, the till) goes through the socket, in app/bin/socketd.php.
 */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');
$route  = "$method $path";

if ($route === 'GET /') {
    $lots = rows('SELECT * FROM lots ORDER BY id');
    page('Tonight', function () use ($lots) { ?>
<section class="hero">
  <p class="eyebrow">Thursday sale · country house contents</p>
  <h1>Bid from the sofa.</h1>
  <p class="lead">Fenwick &amp; Daughters have sold the contents of other people's houses since 1921. Paddle is their saleroom on a screen: the price moves as it moves in the room.</p>
  <p><a class="button" href="/saleroom">Enter the saleroom</a> <a class="button quiet" href="/join">Register to bid</a></p>
</section>
<section class="card">
  <h2>Tonight's lots</h2>
  <table>
    <thead><tr><th>Lot</th><th>Description</th><th>Estimate</th><th>Now</th></tr></thead>
    <tbody>
      <?php foreach ($lots as $lot): ?>
      <tr><td><?= (int) $lot['id'] ?></td><td><?= h($lot['title']) ?></td><td><?= h($lot['estimate']) ?></td><td>£<?= (int) $lot['price'] ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php });
}

if ($route === 'GET /about') {
    page('How it works', function () { ?>
<section class="card">
  <p class="eyebrow">For bidders, and for the curious</p>
  <h1>How Paddle works</h1>
  <p class="lead">A sale happens in real time, so most of Paddle is not pages. It is one open line between your browser and the saleroom.</p>
  <h2>The line</h2>
  <p>The saleroom page opens a WebSocket to <code>/ws</code> and the two sides send each other small JSON messages: you watch a lot, you bid, the price comes back. The search box of the saleroom and the questions to the desk travel the same way.</p>
  <h2>Who you are</h2>
  <p>Your paddle is your session: the line knows it from the cookie your browser sends when it opens. Dealers put a "bid live" button on their own sites that opens the saleroom in a frame, so that cookie travels with requests from other sites.</p>
  <h2>Behind the desk</h2>
  <p>The clerk reads what bidders ask the desk, the porters have a board of their own and the cashier has the till. Staff sign in like anybody and get a second cookie that stays at home.</p>
  <h2>Telephone bidders</h2>
  <p>People who bid by telephone use a small desktop program, not a browser, on a line of its own: <code>/ws/phone</code>. A program on a desk has no web origin to speak of.</p>
</section>
<?php });
}

if ($path === '/join' && in_array($method, ['GET', 'POST'], true)) {
    $problem = '';
    if ($method === 'POST') {
        $username = strtolower(param($_POST, 'username', 30));
        $password = param($_POST, 'password', 200);
        if (!preg_match('/^[a-z][a-z0-9_]{2,19}$/', $username) || strlen($password) < 8) {
            $problem = 'A username is 3 to 20 small letters, digits or underscores, starting with a letter. A password has at least 8 characters.';
        } elseif (row('SELECT id FROM bidders WHERE username = ?', [$username])) {
            $problem = 'That username is taken.';
        } else {
            $paddle = (int) (row('SELECT MAX(paddle) AS top FROM bidders')['top'] ?? 100) + 1;
            q('INSERT INTO bidders (username, password, name, paddle, staff) VALUES (?, ?, ?, ?, 0)', [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), ucfirst($username), $paddle]);
            $id     = (int) db()->lastInsertId();
            $number = (int) (row('SELECT MAX(number) AS top FROM invoices')['top'] ?? 2200) + 1;
            q('INSERT INTO invoices (number, bidder_id, lot, amount, note) VALUES (?, ?, ?, ?, ?)', [$number, $id, 'Registration', 0, 'Welcome. Nothing to pay until you buy.']);
            q('INSERT INTO inbox (bidder_id, body, at) VALUES (?, ?, ?)', [$id, 'Welcome to Paddle. Your paddle number is ' . $paddle . '. Viewing is from ten on the day of the sale.', date('Y-m-d H:i')]);
            sign_in(row('SELECT * FROM bidders WHERE id = ?', [$id]));
            go('/saleroom');
        }
    }
    page('Register to bid', function () use ($problem) { ?>
<section class="card narrow">
  <p class="eyebrow">New bidders</p>
  <h1>Register to bid</h1>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/join" class="stack">
    <label>Username <input name="username" pattern="[a-z][a-z0-9_]{2,19}" autocomplete="off" required></label>
    <label>Password <input name="password" type="password" minlength="8" required></label>
    <button>Give me a paddle</button>
  </form>
</section>
<?php }, $problem ? 400 : 200);
}

if ($path === '/signin' && in_array($method, ['GET', 'POST'], true)) {
    $problem = '';
    if ($method === 'POST') {
        $found = row('SELECT * FROM bidders WHERE username = ?', [strtolower(param($_POST, 'username', 30))]);
        if ($found && password_verify(param($_POST, 'password', 200), $found['password'])) {
            sign_in($found);
            go('/saleroom');
        }
        $problem = 'That username and password do not match.';
    }
    page('Sign in', function () use ($problem) { ?>
<section class="card narrow">
  <p class="eyebrow">Bidders and staff</p>
  <h1>Sign in</h1>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/signin" class="stack">
    <label>Username <input name="username" autocomplete="off" required></label>
    <label>Password <input name="password" type="password" required></label>
    <button>Sign in</button>
  </form>
  <p class="small">No paddle yet? <a href="/join">Register to bid</a>.</p>
</section>
<?php }, $problem ? 401 : 200);
}

if ($route === 'GET /signout') {
    sign_out();
    go('/');
}

if ($route === 'GET /saleroom') {
    bidder();
    page('Saleroom', function () { ?>
<section class="room">
  <div class="card lot">
    <p class="eyebrow">Now selling · <span id="state">connecting…</span></p>
    <h1 id="lot-title">…</h1>
    <p class="price">£<span id="lot-price">0</span> <small id="lot-leader"></small></p>
    <form id="bid" class="row">
      <label>Your bid, in pounds <input name="amount" type="number" min="1" required></label>
      <button>Bid</button>
    </form>
    <p class="small">Lot <select id="lot-pick"></select> · estimate <span id="lot-estimate"></span></p>
  </div>
  <div class="card">
    <h2>Find a lot</h2>
    <input id="search" placeholder="clock, decanter, rug…" autocomplete="off">
    <ul id="found" class="found"></ul>
  </div>
  <div class="card">
    <h2>Ask the desk</h2>
    <form id="ask" class="row">
      <label>Your question <input name="text" maxlength="300" required></label>
      <button>Send</button>
    </form>
    <p class="small">Nell, the clerk, reads every question as it arrives.</p>
  </div>
  <div class="card feed">
    <h2>The room</h2>
    <ul id="feed"></ul>
  </div>
</section>
<?php }, 200, ['saleroom.js']);
}

if ($route === 'GET /account') {
    $who = bidder();
    $own = rows('SELECT number FROM invoices WHERE bidder_id = ? ORDER BY number', [$who['id']]);
    page('My paddle', function () use ($who, $own) { ?>
<section class="card">
  <p class="eyebrow">Paddle <?= (int) $who['paddle'] ?></p>
  <h1><?= h($who['name']) ?></h1>
  <h2>Invoices</h2>
  <ul id="invoices" data-numbers="<?= h(implode(',', array_column($own, 'number'))) ?>"><li class="dim">Fetching…</li></ul>
  <h2>Messages from the house</h2>
  <ul id="inbox"><li class="dim">Fetching…</li></ul>
</section>
<?php }, 200, ['account.js']);
}

if ($route === 'GET /catalogue') {
    $words   = param($_GET, 'q', 80);
    $blocked = (bool) preg_match('/[\'";\\\\]|--|\/\*|\b(union|select|from|where|or|and)\b/i', $words);
    $found   = [];
    if ($blocked) {
        // the web page has had a filter in front of it since somebody tried a quote in 2019
        http_response_code(403);
    } elseif ($words !== '') {
        try {
            $found = catalogue_search($words);
        } catch (PDOException) {
            http_response_code(500);
        }
    }
    page('Catalogue', function () use ($words, $blocked, $found) { ?>
<section class="card">
  <p class="eyebrow">Catalogue</p>
  <h1>Search the catalogue</h1>
  <form method="get" action="/catalogue" class="row">
    <label>Words <input name="q" value="<?= h($words) ?>" maxlength="80"></label>
    <button>Search</button>
  </form>
  <?php if ($blocked): ?><p class="problem">That search was stopped by the filter.</p><?php endif; ?>
  <?php if ($words !== '' && !$blocked): ?>
  <table>
    <thead><tr><th>Lot</th><th>Description</th><th>Estimate</th></tr></thead>
    <tbody>
      <?php foreach ($found as [$lot, $title, $estimate]): ?><tr><td><?= h((string) $lot) ?></td><td><?= h((string) $title) ?></td><td><?= h((string) $estimate) ?></td></tr><?php endforeach; ?>
      <?php if (!$found): ?><tr><td colspan="3" class="dim">Nothing in this sale.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <?php endif; ?>
  <p class="small">In the saleroom the same search answers as you type.</p>
</section>
<?php }, http_response_code() ?: 200);
}

// ---- behind the desk --------------------------------------------------------------------------
if ($route === 'GET /porters') {
    staff();
    page('Porters', function () { ?>
<section class="card">
  <p class="eyebrow">Porters' board</p>
  <h1>Who carries what</h1>
  <ul id="board"><li class="dim">Joining…</li></ul>
</section>
<?php }, 200, ['porters.js']);
}

if ($route === 'GET /desk') {
    staff();
    page('Desk', function () { ?>
<section class="card">
  <p class="eyebrow">The clerk's desk</p>
  <h1>Questions from bidders</h1>
  <p class="notes">Key cabinet behind the desk. Tonight's code: <span id="cabinet"><?= h(app('flags', 'desk')) ?></span></p>
  <ul id="questions" class="questions"><li class="dim">Reading…</li></ul>
  <p class="small">Cash and cheques go to the <a href="/till">till</a>. The strong room is the cashier's business.</p>
</section>
<?php }, 200, ['desk.js']);
}

if ($route === 'GET /desk/messages') {
    staff();
    // the clerk reads each question once
    $fresh = rows('SELECT id, bidder, text, at FROM desk WHERE seen = 0 ORDER BY id LIMIT 30');
    q('UPDATE desk SET seen = 1 WHERE seen = 0');
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    exit(json_encode($fresh));
}

if ($route === 'GET /till') {
    staff();
    page('Till', function () { ?>
<section class="card narrow">
  <p class="eyebrow">The cashier's till</p>
  <h1>Till</h1>
  <p class="lead">Float and strong room. The till has a line of its own and opens it with a ticket.</p>
  <p class="notes" id="float">Opening the till…</p>
</section>
<?php }, 200, ['till.js']);
}

if ($route === 'GET /till/ticket') {
    staff();
    $ticket = bin2hex(random_bytes(12));
    q('INSERT INTO tickets (ticket, created) VALUES (?, ?)', [$ticket, time()]);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    exit(json_encode(['ticket' => $ticket, 'good_for' => 30]));
}

if ($route === 'GET /visit') {
    // how the people who follow links, and the clerk, get in: nobody knows their passwords
    $found = row('SELECT * FROM bidders WHERE username = ?', [param($_GET, 'as', 30)]);
    if (!$found || !hash_equals(hash_hmac('sha256', 'visit|' . $found['username'], app('secrets', 'visit_key')), param($_GET, 'pass', 80))) {
        refuse(403, 'Not this way', 'This door is for the house.');
    }
    sign_in($found);
    header('Content-Type: text/plain; charset=utf-8');
    exit("in\n");
}

refuse(404, 'Not found', 'There is no such page on Paddle.');
