<?php
/**
 * Paddle: live bidding for a small auction house. What the web pages and the socket share:
 * settings, the database, who is signed in, and the page frame.
 */
declare(strict_types=1);

const APP_DB = '/var/lib/labapp/app.db';
const CATALOGUE_DB = '/var/lib/labapp/catalogue.db';

function cfg(string $key): string
{
    static $lab = null;
    $lab ??= require '/etc/websec/lab.php';
    return (string) ($lab[$key] ?? '');
}

function app(string $group, string $name): string
{
    static $settings = null;
    $settings ??= require '/etc/websec/app.php';
    return (string) ($settings[$group][$name] ?? '');
}

function db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . APP_DB);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA busy_timeout = 4000');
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

function param(array $from, string $name, int $max = 300): string
{
    $value = $from[$name] ?? '';
    return is_string($value) ? substr(trim($value), 0, $max) : '';
}

function go(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

/**
 * The catalogue is a file of its own, opened for reading. The search of the web page and the
 * search of the saleroom both end here, with the words as they came.
 */
function catalogue_search(string $words): array
{
    $catalogue = new PDO('sqlite:' . CATALOGUE_DB, null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    return $catalogue->query("SELECT lot, title, estimate FROM lots WHERE title LIKE '%$words%' ORDER BY lot LIMIT 20")->fetchAll(PDO::FETCH_NUM);
}

// ---- who is signed in -----------------------------------------------------------------------
// One session, two cookies:
//   pd_session  bidders. SameSite=None: the "bid live" button that dealers put on their own
//               sites opens the saleroom in a frame, and it has to come out signed in.
//   pd_staff    the people behind the desk. SameSite=Lax, and only given to staff.
// Browsers accept Secure cookies from a loopback address over plain HTTP. For the few that do
// not, pd_session_compat carries the same value without SameSite=None.
function sign_in(array $bidder): void
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, bidder_id, created) VALUES (?, ?, ?)', [$token, $bidder['id'], time()]);
    setcookie('pd_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'None', 'secure' => true]);
    setcookie('pd_session_compat', $token, ['path' => '/', 'httponly' => true]);
    if ($bidder['staff']) {
        setcookie('pd_staff', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    }
}

function sign_out(): void
{
    $token = $_COOKIE['pd_session'] ?? $_COOKIE['pd_session_compat'] ?? '';
    if (is_string($token) && $token !== '') {
        q('DELETE FROM sessions WHERE token = ?', [$token]);
    }
    foreach (['pd_session', 'pd_session_compat', 'pd_staff'] as $name) {
        setcookie($name, '', ['path' => '/', 'expires' => 1]);
    }
}

/** The bidder a session token belongs to. The socket uses this too, with the cookies of its handshake. */
function bidder_of(mixed $token): ?array
{
    if (!is_string($token) || !preg_match('/^[0-9a-f]{32}$/', $token)) {
        return null;
    }
    return row('SELECT b.* FROM sessions s JOIN bidders b ON b.id = s.bidder_id WHERE s.token = ? AND s.created > ?', [$token, time() - 14400]);
}

function me(): ?array
{
    static $seen = false, $who = null;
    if (!$seen) {
        $seen = true;
        $who  = bidder_of($_COOKIE['pd_session'] ?? $_COOKIE['pd_session_compat'] ?? null);
    }
    return $who;
}

function bidder(): array
{
    return me() ?? go('/signin');
}

/** The staff pages want the staff cookie, which only travels on requests made from this site. */
function staff(): array
{
    $who = bidder_of($_COOKIE['pd_staff'] ?? null);
    return $who && $who['staff'] ? $who : go('/signin');
}

// ---- the page frame -------------------------------------------------------------------------
function page(string $title, callable $body, int $status = 200, array $scripts = []): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    $who  = me();
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $nav  = ['/' => 'Tonight', '/saleroom' => 'Saleroom', '/catalogue' => 'Catalogue', '/account' => 'My paddle', '/about' => 'How it works'];
    if ($who && $who['staff']) {
        $nav += ['/desk' => 'Desk', '/till' => 'Till', '/porters' => 'Porters'];
    }
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Paddle</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="brand" href="/"><svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="15" r="12" fill="currentColor"/><rect x="17.5" y="24" width="5" height="14" rx="2" fill="currentColor"/></svg><span>Paddle</span></a>
  <nav>
    <?php foreach ($nav as $href => $label): ?>
    <a href="<?= $href ?>"<?= ($href === '/' ? $path === '/' : str_starts_with($path, $href)) ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <span class="who"><?php if ($who): ?>Paddle <b><?= (int) $who['paddle'] ?></b> · <?= h($who['username']) ?> · <a href="/signout">Sign out</a><?php else: ?><a href="/signin">Sign in</a> · <a href="/join">Register to bid</a><?php endif; ?></span>
</header>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Fenwick &amp; Daughters, auctioneers · sales on Thursdays at seven · Paddle is their saleroom on a screen</span>
</footer>
<?php foreach ($scripts as $script): ?>
<script src="/assets/<?= h($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
    exit;
}

function refuse(int $status, string $title, string $message): never
{
    page($title, function () use ($status, $title, $message) { ?>
<section class="card narrow">
  <p class="eyebrow"><?= $status ?></p>
  <h1><?= h($title) ?></h1>
  <p><?= h($message) ?></p>
</section>
<?php }, $status);
}
