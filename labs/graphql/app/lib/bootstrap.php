<?php
/**
 * Longwave: shared plumbing. The database, who is signed in, output helpers and the page
 * frame. Queries are prepared and output is encoded everywhere: the bugs of this lab are in
 * what the three GraphQL APIs let a client ask for.
 */
declare(strict_types=1);

const DB_FILE = '/var/lib/labapp/app.db';

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

/** What the start-up script wrote for the app: the flags and a few secrets of its own. */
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
        $db = new PDO('sqlite:' . DB_FILE);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA busy_timeout = 5000');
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

function h(null|string|int|float $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

// ---- ids ------------------------------------------------------------------------------------
// Every object has a global id, the way Relay does it: the name of its type, a colon and its
// number, in base64. "Show:3" is U2hvdzoz.

function gid(string $type, int|string $number): string
{
    return base64_encode($type . ':' . $number);
}

/** [type, number] of a global id, or null when it is not one. */
function from_gid(string $id): ?array
{
    $plain = base64_decode($id, true);
    if ($plain === false || !preg_match('/^([A-Za-z]{1,20}):(\d{1,9})$/', $plain, $found)) {
        return null;
    }
    return [$found[1], (int) $found[2]];
}

// ---- sessions -------------------------------------------------------------------------------
// One table for both kinds of account. Listeners carry theirs in the cookie lw_session, staff
// in lw_studio. Either can be sent as "Authorization: Bearer <token>" instead.

function session_open(string $kind, int $subject): string
{
    $token = bin2hex(random_bytes(20));
    q('INSERT INTO sessions (token, kind, subject, created) VALUES (?, ?, ?, ?)', [$token, $kind, $subject, time()]);
    setcookie($kind === 'staff' ? 'lw_studio' : 'lw_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    return $token;
}

function session_token(string $kind): string
{
    $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/^Bearer\s+([0-9a-f]{40})$/i', $header, $found)) {
        return strtolower($found[1]);
    }
    $cookie = $_COOKIE[$kind === 'staff' ? 'lw_studio' : 'lw_session'] ?? '';
    return is_string($cookie) && preg_match('/^[0-9a-f]{40}$/', $cookie) ? $cookie : '';
}

/** The listener or the member of staff this request is signed in as. */
function session_subject(string $kind): ?array
{
    static $found = [];
    if (!array_key_exists($kind, $found)) {
        $token   = session_token($kind);
        $session = $token === '' ? null : row('SELECT subject FROM sessions WHERE token = ? AND kind = ? AND created > ?', [$token, $kind, time() - 14400]);
        $table   = $kind === 'staff' ? 'staff' : 'listeners';
        $found[$kind] = $session ? row("SELECT * FROM $table WHERE id = ?", [$session['subject']]) : null;
    }
    return $found[$kind];
}

function session_close(string $kind): void
{
    $token = session_token($kind);
    if ($token !== '') {
        q('DELETE FROM sessions WHERE token = ?', [$token]);
    }
    setcookie($kind === 'staff' ? 'lw_studio' : 'lw_session', '', ['path' => '/', 'expires' => 1]);
}

/** The address that signs a listener in for one visit. Only the lab's own visitors know it. */
function visit_url(string $username): string
{
    return cfg('app_url') . '/club/visit?who=' . $username . '&pass=' . hash_hmac('sha256', $username, app('secrets', 'visit_key'));
}

// ---- rate limits ----------------------------------------------------------------------------

/** Counts one more use of $key. Returns 0 when it is allowed, or the seconds left to wait. */
function limit_hit(string $key, int $most, int $window): int
{
    $db = db();
    $db->exec('BEGIN IMMEDIATE');
    $now   = time();
    $entry = row('SELECT started, used FROM limits WHERE name = ?', [$key]);
    if (!$entry || $entry['started'] <= $now - $window) {
        q('REPLACE INTO limits (name, started, used) VALUES (?, ?, 1)', [$key, $now]);
        $db->exec('COMMIT');
        return 0;
    }
    if ($entry['used'] >= $most) {
        $db->exec('COMMIT');
        return max(1, $entry['started'] + $window - $now);
    }
    q('UPDATE limits SET used = used + 1 WHERE name = ?', [$key]);
    $db->exec('COMMIT');
    return 0;
}

// ---- the page frame -------------------------------------------------------------------------
const NAV = [
    '/'           => 'On air',
    '/presenters' => 'Presenters',
    '/club'       => 'Listeners\' club',
    '/archive'    => 'Archive',
    '/studio'     => 'Studio',
    '/console'    => 'API console',
];

/** Prints a whole page: the frame around whatever $body prints. $view tells app.js what to draw. */
function page(string $title, string $view, callable $body, int $status = 200): never
{
    http_response_code($status);
    $path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Longwave 104.2</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
<script src="/assets/app.js" defer></script>
</head>
<body data-view="<?= h($view) ?>">
<header class="top">
  <a class="brand" href="/"><svg viewBox="0 0 64 40" aria-hidden="true"><path d="M2 20c5-16 9-16 14 0s9 16 14 0 9-16 14 0 9 16 14 0" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg><span>Longwave</span><b>104.2</b></a>
  <nav aria-label="Sections">
    <?php foreach (NAV as $href => $label): ?>
    <a href="<?= $href ?>"<?= ($href === '/' ? $path === '/' : str_starts_with($path, $href)) ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<div class="dial" aria-hidden="true"><i></i></div>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Longwave 104.2 FM · community radio from the old lifeboat station · run by volunteers since 1998</span>
  <span><a href="/about">About the API</a></span>
</footer>
</body>
</html>
<?php
    exit;
}

function not_found(): never
{
    page('Not found', 'none', function () { ?>
<section class="panel narrow">
  <p class="eyebrow">404</p>
  <h1>Dead air</h1>
  <p>There is nothing on this frequency. <a href="/">Back to what is on air</a>.</p>
</section>
<?php }, 404);
}
