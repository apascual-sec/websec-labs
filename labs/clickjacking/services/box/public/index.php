<?php
/**
 * The suggestion box: a separate little site, with its own accounts, run by two residents.
 * You write a slip, press the button, and the box thanks you by name.
 */
declare(strict_types=1);

$settings = require '/etc/websec/app.php';
$db       = new PDO('sqlite:/var/lib/labapp/box.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec('PRAGMA busy_timeout = 4000');

$h      = fn (?string $text): string => htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$method = $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$text   = fn (array $from, string $name, int $max): string => is_string($from[$name] ?? null) ? substr(trim($from[$name]), 0, $max) : '';

// ---- who is this? ---------------------------------------------------------------------------
$cookie = $_COOKIE['qb_session'] ?? $_COOKIE['qb_session_compat'] ?? '';
$who    = null;
if (is_string($cookie) && preg_match('/^[0-9a-f]{32}$/', $cookie)) {
    $find = $db->prepare('SELECT name FROM sessions WHERE token = ?');
    $find->execute([$cookie]);
    $who = $find->fetchColumn() ?: null;
}
$enter = function (string $name) use ($db): void {
    $token = bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO sessions (token, name) VALUES (?, ?)')->execute([$token, $name]);
    // the box is shown inside the association's website too, so its cookie travels in frames
    setcookie('qb_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'None', 'secure' => true]);
    setcookie('qb_session_compat', $token, ['path' => '/', 'httponly' => true]);
};

$frame = function (string $title, callable $body, int $status = 200) use ($h, &$who): never {
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $h($title) ?> · Suggestion box</title>
<link rel="stylesheet" href="/box.css">
</head>
<body>
<header><a href="/">Suggestion box</a><span><?= $who ? 'Writing as <b>' . $h($who) . '</b> · <a href="/mine">my slips</a>' : 'Nobody in particular · <a href="/enter">pick a name</a>' ?></span></header>
<main>
<?php $body(); ?>
</main>
<footer>Larkspur Court · a box with a slot, since 2019</footer>
</body>
</html>
<?php
    exit;
};

if ($path === '/visit') {
    // how the resident who follows links gets in
    $name = $text($_GET, 'as', 30);
    if (!hash_equals(hash_hmac('sha256', 'box|' . $name, $settings['secrets']['visit_key']), $text($_GET, 'pass', 80))) {
        http_response_code(403);
        exit('no');
    }
    $enter($name);
    header('Content-Type: text/plain; charset=utf-8');
    exit("in\n");
}

if ($path === '/enter') {
    $problem = '';
    if ($method === 'POST') {
        $name = strtolower($text($_POST, 'name', 30));
        $used = $db->prepare('SELECT 1 FROM slips WHERE name = ? UNION SELECT 1 FROM sessions WHERE name = ?');
        $used->execute([$name, $name]);
        if (!preg_match('/^[a-z][a-z0-9_]{2,19}$/', $name)) {
            $problem = 'A name is 3 to 20 small letters, digits or underscores.';
        } elseif ($used->fetchColumn()) {
            $problem = 'Somebody already writes under that name.';
        } else {
            $enter($name);
            header('Location: /mine', true, 303);
            exit;
        }
    }
    $frame('Pick a name', function () use ($h, $problem) { ?>
<section>
  <h1>Pick a name</h1>
  <p>No password: the box remembers this browser. Your slips are yours to read, and the committee's.</p>
  <?php if ($problem): ?><p class="problem"><?= $h($problem) ?></p><?php endif; ?>
  <form method="post" action="/enter">
    <label>Name <input name="name" pattern="[a-z][a-z0-9_]{2,19}" autocomplete="off" required></label>
    <button>Use this name</button>
  </form>
</section>
<?php }, $problem ? 400 : 200);
}

if ($path === '/slip' && $method === 'POST') {
    // slips are kept for whoever is writing; an unsigned slip is read and thrown away
    if ($who !== null && $text($_POST, 'message', 600) !== '') {
        $db->prepare('INSERT INTO slips (name, message, at) VALUES (?, ?, ?)')->execute([$who, $text($_POST, 'message', 600), date('Y-m-d H:i')]);
    }
    http_response_code(204);
    exit;
}

if ($path === '/mine') {
    if ($who === null) {
        header('Location: /enter', true, 303);
        exit;
    }
    $find = $db->prepare('SELECT message, at FROM slips WHERE name = ? ORDER BY id DESC LIMIT 30');
    $find->execute([$who]);
    $slips = $find->fetchAll();
    $frame('My slips', function () use ($h, $slips, $who) { ?>
<section>
  <h1>Slips of <?= $h($who) ?></h1>
  <?php if (!$slips): ?><p>You have not put anything in the box.</p><?php endif; ?>
  <?php foreach ($slips as $slip): ?>
  <article class="slip"><p><?= nl2br($h($slip['message'])) ?></p><small><?= $h($slip['at']) ?></small></article>
  <?php endforeach; ?>
</section>
<?php });
}

if ($path === '/') {
    $name    = $text($_GET, 'name', 300);
    $message = $text($_GET, 'message', 600);
    $frame('Write a slip', function () use ($h, $name, $message) { ?>
<section>
  <h1>Write a slip</h1>
  <p>Say what would make Larkspur Court better. The committee reads every slip on the first Monday of the month.</p>
  <form id="slip">
    <label>Your name <input name="name" value="<?= $h($name) ?>" autocomplete="off"></label>
    <label>Your suggestion <textarea name="message" rows="4"><?= $h($message) ?></textarea></label>
    <button type="button" id="post">Post it</button>
  </form>
  <div id="thanks" hidden></div>
</section>
<script>
document.getElementById('post').addEventListener('click', function () {
  var slip = document.getElementById('slip');
  var thanks = document.getElementById('thanks');
  fetch('/slip', { method: 'POST', body: new URLSearchParams(new FormData(slip)), credentials: 'same-origin' });
  // a personal touch
  thanks.innerHTML = 'Thank you, ' + slip.elements.name.value + '. Your slip is in the box.';
  thanks.hidden = false;
});
</script>
<?php });
}

$frame('Not found', function () { ?>
<section><h1>Not in the box</h1><p>There is the box, and there are your slips.</p></section>
<?php }, 404);
