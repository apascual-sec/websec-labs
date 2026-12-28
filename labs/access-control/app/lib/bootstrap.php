<?php
/**
 * Callsheet: shared plumbing. Database, the session, output helpers and the page frame.
 * Queries are prepared and output is encoded everywhere. The bugs of this lab are about who
 * is allowed to open a page or press a button, and about who is trusted to say so.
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

/** What the theatre keeps locked away, by name. */
function secret(string $name): string
{
    return (string) (row('SELECT v FROM secrets WHERE k = ?', [$name])['v'] ?? '');
}

// ---- the session --------------------------------------------------------------------------
function sign_in(array $member): void
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, member_id, created) VALUES (?, ?, ?)', [$token, $member['id'], time()]);
    setcookie('cs_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    // The rota desk is an older tool with no access to the members' table: it reads the badge.
    setcookie('cs_role', $member['role'], ['path' => '/', 'samesite' => 'Lax']);
}

function sign_out(): void
{
    $token = $_COOKIE['cs_session'] ?? '';
    if (is_string($token) && $token !== '') {
        q('DELETE FROM sessions WHERE token = ?', [$token]);
    }
    setcookie('cs_session', '', ['path' => '/', 'expires' => 1]);
    setcookie('cs_role', '', ['path' => '/', 'expires' => 1]);
}

function me(): ?array
{
    static $me = false;
    if ($me === false) {
        $token = $_COOKIE['cs_session'] ?? '';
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

function is_role(array $member, string ...$roles): bool
{
    return in_array($member['role'], $roles, true);
}

// ---- the page frame -----------------------------------------------------------------------
const NAV = [
    '/callboard' => 'Callboard',
    '/rota'      => 'Rota',
    '/props'     => 'Props',
    '/lighting'  => 'Lighting',
    '/boxoffice' => 'Box office',
    '/greenroom' => 'Green room',
    '/members'   => 'Members',
    '/handbook'  => 'Handbook',
    '/profile'   => 'Profile',
];

function page(string $title, callable $body, int $status = 200): never
{
    http_response_code($status);
    $me   = me();
    $path = $GLOBALS['path'] ?? '/';
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Callsheet</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
<script src="/assets/app.js" defer></script>
</head>
<body data-role="<?= h($me['role'] ?? 'guest') ?>">
<header class="marquee">
  <div class="bulbs" aria-hidden="true"></div>
  <a class="name" href="<?= $me ? '/callboard' : '/' ?>">Callsheet</a>
  <p class="house">The Lantern Theatre · crew portal</p>
  <div class="bulbs" aria-hidden="true"></div>
</header>
<?php if ($me): ?>
<nav class="bill">
  <?php foreach (NAV as $href => $label): ?>
  <a href="<?= $href ?>"<?= str_starts_with($path, $href) ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
  <?php endforeach; ?>
  <span id="more"></span>
  <form method="post" action="/logout"><span class="stamp"><?= h($me['role']) ?></span> <?= h($me['name']) ?> <button class="link">Sign out</button></form>
</nav>
<?php endif; ?>
<main>
<?php $body(); ?>
</main>
<footer class="colophon">
  <span>The Lantern Theatre, 3 Candlewick Row · stage door opens one hour before the half</span>
  <span><a href="/handbook">Volunteer handbook</a></span>
</footer>
</body>
</html>
<?php
    exit;
}

/** The application's own refusal. It knows who is asking, and says why not. */
function refuse(int $status, string $message): never
{
    page($status === 404 ? 'Not found' : 'Not allowed', function () use ($status, $message) { ?>
<section class="ticket narrow refusal">
  <p class="kicker">No entry · <?= $status ?></p>
  <h1><?= $status === 404 ? 'No such page' : 'Not on the list' ?></h1>
  <p><?= h($message) ?></p>
  <p><a class="button" href="/callboard">Back to the callboard</a></p>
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
