<?php
/**
 * Gatefold: shared plumbing. Database, the club session, output helpers and the page frame.
 * Queries are prepared and output is encoded (one query in the pressing plant aside). The bugs
 * of this lab are in how each room checks the signed pass it is shown.
 */
declare(strict_types=1);

const DB_FILE = '/var/lib/labapp/app.db';

function db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . DB_FILE);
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

function input(string $name, int $max = 200, ?array $from = null): string
{
    $value = ($from ?? $_POST)[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

/** What each room keeps behind its staff door. */
function secret(string $room): string
{
    return (string) (row('SELECT v FROM secrets WHERE k = ?', [$room])['v'] ?? '');
}

// ---- the club session (an ordinary random cookie: the passes are what this lab is about) ----
function sign_in(array $member): void
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, member_id, created) VALUES (?, ?, ?)', [$token, $member['id'], time()]);
    setcookie('gf_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function sign_out(): void
{
    $token = $_COOKIE['gf_session'] ?? '';
    if (is_string($token) && $token !== '') {
        q('DELETE FROM sessions WHERE token = ?', [$token]);
    }
    foreach (array_keys($_COOKIE) as $name) {
        if (str_starts_with((string) $name, 'gf_')) {
            setcookie((string) $name, '', ['path' => '/', 'expires' => 1]);
        }
    }
}

function me(): ?array
{
    static $me = false;
    if ($me === false) {
        $token = $_COOKIE['gf_session'] ?? '';
        $me    = is_string($token) && preg_match('/^[0-9a-f]{32}$/', $token)
            ? row('SELECT m.* FROM sessions s JOIN members m ON m.id = s.member_id WHERE s.token = ? AND s.created > ?', [$token, time() - 14400])
            : null;
    }
    return $me;
}

function need(): array
{
    return me() ?? redirect('/login');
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
<title><?= h($title) ?> · Gatefold</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
<script src="/assets/app.js" defer></script>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= $me ? '/lobby' : '/' ?>"><span class="disc" aria-hidden="true"></span>Gatefold</a>
  <nav>
    <?php if ($me): ?>
    <a href="/lobby">Rooms</a>
    <a href="/fanclub">Fan club</a>
    <form method="post" action="/logout"><span class="who"><?= h($me['username']) ?></span><button class="link">Sign out</button></form>
    <?php else: ?>
    <a href="/login">Sign in</a>
    <a class="cta" href="/join">Join the club</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Gatefold Record Club · 33⅓ Needle Street · members since 2015</span>
  <span><a href="/.well-known/jwks.json">Club keys</a></span>
</footer>
</body>
</html>
<?php
    exit;
}

function refuse(int $status, string $message): never
{
    page($status === 404 ? 'Not found' : 'Not allowed', function () use ($status, $message) { ?>
<section class="sleeve narrow">
  <p class="tag"><?= $status ?></p>
  <h1><?= $status === 404 ? 'Nothing on this side' : 'Not tonight' ?></h1>
  <p><?= h($message) ?></p>
  <p><a class="button" href="/lobby">Back to the rooms</a></p>
</section>
<?php }, $status);
}

function not_found(): never
{
    refuse(404, 'There is nothing at that address.');
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    exit;
}
