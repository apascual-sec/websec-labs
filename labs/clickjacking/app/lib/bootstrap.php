<?php
/**
 * Quorum: the members' site of a residents' association. Settings, the database, sessions,
 * the token every form carries, and the page frame.
 */
declare(strict_types=1);

const APP_DB = '/var/lib/labapp/app.db';
const MAIL_DOMAIN = 'quorum.test';

// who may do what. Everybody can look at every form; pressing its button is another matter
const ROLES = [
    'caretaker' => 'Caretaker',
    'secretary' => 'Secretary',
    'editor'    => 'Bulletin editor',
    'chair'     => 'Chair',
    'treasurer' => 'Treasurer',
    'bookings'  => 'Bookings officer',
    'vicechair' => 'Vice-chair',
    'president' => 'President',
    'member'    => 'Member',
];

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

// ---- sessions ---------------------------------------------------------------------------
// One session, two cookies, because the site grew in two stages:
//   qm_session  the members' site. SameSite=None: the association's public website shows
//               parts of it inside frames, and they have to come out signed in.
//   qm_office   the committee office, added later. SameSite=Lax.
// Browsers accept Secure cookies from a loopback address over plain HTTP. For the few that do
// not, qm_session_compat carries the same value without SameSite=None.
function sign_in(int $memberId): void
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, member_id, created) VALUES (?, ?, ?)', [$token, $memberId, time()]);
    setcookie('qm_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'None', 'secure' => true]);
    setcookie('qm_session_compat', $token, ['path' => '/', 'httponly' => true]);
    setcookie('qm_office', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function sign_out(): void
{
    $token = session_token('qm_session');
    if ($token !== null) {
        q('DELETE FROM sessions WHERE token = ?', [$token]);
    }
    foreach (['qm_session', 'qm_session_compat', 'qm_office'] as $name) {
        setcookie($name, '', ['path' => '/', 'expires' => 1]);
    }
}

function session_token(string $cookie): ?string
{
    $token = $_COOKIE[$cookie] ?? ($cookie === 'qm_session' ? ($_COOKIE['qm_session_compat'] ?? '') : '');
    return is_string($token) && preg_match('/^[0-9a-f]{32}$/', $token) ? $token : null;
}

/** The cookie that guards the page being asked for: the office has its own. */
function guard(): string
{
    return str_starts_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/office') ? 'qm_office' : 'qm_session';
}

/** The member the request comes from, according to the cookie that guards this part of the site. */
function me(): ?array
{
    static $seen = [];
    $cookie = guard();
    if (!array_key_exists($cookie, $seen)) {
        $token         = session_token($cookie);
        $seen[$cookie] = $token === null ? null
            : row('SELECT m.* FROM sessions s JOIN members m ON m.id = s.member_id WHERE s.token = ? AND s.created > ?', [$token, time() - 14400]);
    }
    return $seen[$cookie];
}

function member(): array
{
    return me() ?? go('/signin?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/'));
}

function named(string $username): ?array
{
    return row('SELECT * FROM members WHERE username = ?', [strtolower($username)]);
}

/** The token every form carries. A page of another site cannot read it, so it cannot send the form. */
function token(): string
{
    return hash_hmac('sha256', 'form|' . (session_token(guard()) ?? ''), app('secrets', 'form_key'));
}

function field(): string
{
    return '<input type="hidden" name="token" value="' . token() . '">';
}

function checked(): void
{
    if (me() === null || !hash_equals(token(), param($_POST, 'token', 80))) {
        refuse(403, 'That form is out of date', 'Open the page again and press its button there.');
    }
}

/** Stops unless the member holds the office this button belongs to. */
function only(string $role): array
{
    $who = member();
    if ($who['role'] !== $role) {
        refuse(403, 'Not yours to press', 'Only the ' . strtolower(ROLES[$role]) . ' can do that. You are signed in as ' . $who['username'] . '.');
    }
    return $who;
}

function grant(string $kind, int $memberId, int $by): void
{
    q('INSERT OR IGNORE INTO grants (kind, member_id, by_id, at) VALUES (?, ?, ?, ?)', [$kind, $memberId, $by, date('Y-m-d H:i')]);
}

function holds(string $kind, int $memberId): bool
{
    return row('SELECT 1 FROM grants WHERE kind = ? AND member_id = ?', [$kind, $memberId]) !== null;
}

function send_mail(string $to, string $subject, string $body): void
{
    q('INSERT INTO mail (recipient, subject, body, sent) VALUES (?, ?, ?, ?)', [strtolower($to), $subject, $body, date('Y-m-d H:i')]);
}

// ---- the page frame -------------------------------------------------------------------------
const NAV = [
    '/'             => 'Larkspur Court',
    '/me'           => 'My membership',
    '/keys'         => 'Hall key',
    '/minutes'      => 'Minutes',
    '/bulletin'     => 'Bulletin',
    '/committee'    => 'Committee',
    '/claims'       => 'Claims',
    '/address-book' => 'Address book',
    '/bookings'     => 'Bookings',
    '/notices'      => 'Notices',
    '/office'       => 'Office',
];

/**
 * Prints a whole page. The layout is fixed to the left edge on purpose: a page looks the same
 * in a window, in a frame and with or without a scroll bar.
 */
function page(string $title, callable $body, int $status = 200, bool $mobile = false): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    $who  = me();
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Quorum</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body<?= $mobile ? ' class="mobile"' : '' ?>>
<header class="top">
  <a class="brand" href="/"><svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="15" fill="none" stroke="currentColor" stroke-width="4"/><path d="M27 27l8 8" stroke="currentColor" stroke-width="4" stroke-linecap="round"/><circle cx="20" cy="20" r="5" fill="currentColor"/></svg>Quorum</a>
  <span class="who"><?= $who ? 'Signed in as <b>' . h($who['username']) . '</b> · ' . h(ROLES[$who['role']]) : 'Not signed in' ?></span>
</header>
<?php if (!$mobile): ?>
<nav class="rail">
  <?php foreach (NAV as $href => $label): $current = $href === '/' ? $path === '/' : ($path === $href || str_starts_with($path, $href . '/')); ?>
  <a href="<?= $href ?>"<?= $current ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Larkspur Court Residents' Association · 84 flats, one hall, a committee of eight</span>
  <span><?php if ($who): ?><a href="/signout">Sign out</a> · <?php endif; ?><a href="/about">How this site is put together</a></span>
</footer>
</body>
</html>
<?php
    exit;
}

function refuse(int $status, string $title, string $message): never
{
    page($title, function () use ($status, $title, $message) { ?>
<section class="card">
  <p class="eyebrow"><?= $status ?></p>
  <h1><?= h($title) ?></h1>
  <p><?= h($message) ?></p>
</section>
<?php }, $status);
}

/** The one shape every "do this for that member" page has: a card, a sentence and a button. */
function action_card(string $eyebrow, string $title, string $sentence, string $button, string $action, array $hidden, string $after = ''): void
{ ?>
<section class="card">
  <p class="eyebrow"><?= h($eyebrow) ?></p>
  <h1><?= h($title) ?></h1>
  <p class="lead"><?= h($sentence) ?></p>
  <form method="post" action="<?= h($action) ?>">
    <?= field() ?>
    <?php foreach ($hidden as $name => $value): ?><input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"><?php endforeach; ?>
    <button><?= h($button) ?></button>
  </form>
  <?php if ($after !== ''): ?><p class="small"><?= h($after) ?></p><?php endif; ?>
</section>
<?php }
