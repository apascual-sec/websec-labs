<?php
/**
 * Tenner: shared plumbing. Database, the three session cookies, CSRF tokens, output helpers.
 * Queries are prepared and output is encoded everywhere. The bugs of this lab are about who
 * really sent a request, not about what the request contains.
 */
declare(strict_types=1);

const DB_FILE = '/var/lib/labapp/app.db';

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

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

function input(string $name, int $max = 500, ?array $from = null): string
{
    $value = ($from ?? $_POST)[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function euros(int $cents): string
{
    return ($cents < 0 ? '-' : '') . '€' . number_format(abs($cents) / 100, 2);
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

/** Every action ends on the same "done" slip, which then walks you back to where you were. */
function done(string $message, string $back): never
{
    redirect('/done?msg=' . rawurlencode($message) . '&back=' . rawurlencode($back));
}

function refuse(int $status, string $message): never
{
    http_response_code($status);
    render('refused', ['message' => $message], ['title' => 'Not allowed · Tenner']);
}

// ---- sessions ---------------------------------------------------------------------------
// One session, three cookies, because Tenner grew in three stages:
//   tn_session  the original app (2016). SameSite=None, so the balance badge still works when
//               landlords embed it in their own portals.
//   tn_pay      Tenner Pay (2021). SameSite=Lax.
//   tn_admin    the operator console (2024). SameSite=Strict.
// Browsers accept Secure cookies from a loopback address over plain HTTP. For the few that do
// not, tn_session_compat carries the same value without SameSite=None.
const COOKIES = [
    'tn_session' => ['samesite' => 'None', 'secure' => true],
    'tn_pay'     => ['samesite' => 'Lax',  'secure' => false],
    'tn_admin'   => ['samesite' => 'Strict', 'secure' => false],
];

function sign_in(int $memberId): void
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, member_id, created) VALUES (?, ?, ?)', [$token, $memberId, time()]);
    foreach (COOKIES as $name => $spec) {
        setcookie($name, $token, ['path' => '/', 'httponly' => true, 'samesite' => $spec['samesite'], 'secure' => $spec['secure']]);
    }
    setcookie('tn_session_compat', $token, ['path' => '/', 'httponly' => true]);
}

function sign_out(): void
{
    $token = $_COOKIE['tn_session'] ?? $_COOKIE['tn_session_compat'] ?? '';
    if (is_string($token) && $token !== '') {
        q('DELETE FROM sessions WHERE token = ?', [$token]);
        q('DELETE FROM csrf WHERE session = ?', [$token]);
    }
    foreach ([...array_keys(COOKIES), 'tn_session_compat'] as $name) {
        setcookie($name, '', ['path' => '/', 'expires' => 1]);
    }
}

/** The session token carried by the cookie that guards this area of the site. */
function session_token(string $cookie = 'tn_session'): ?string
{
    $token = $_COOKIE[$cookie] ?? ($cookie === 'tn_session' ? ($_COOKIE['tn_session_compat'] ?? '') : '');
    return is_string($token) && preg_match('/^[0-9a-f]{32}$/', $token) ? $token : null;
}

function member_by(string $cookie): ?array
{
    static $seen = [];
    if (!array_key_exists($cookie, $seen)) {
        $token         = session_token($cookie);
        $seen[$cookie] = $token === null ? null
            : row('SELECT m.* FROM sessions s JOIN members m ON m.id = s.member_id WHERE s.token = ? AND s.created > ?',
                  [$token, time() - 7200]);
    }
    return $seen[$cookie];
}

function me(): ?array
{
    return member_by('tn_session');
}

function need(string $cookie = 'tn_session'): array
{
    return member_by($cookie) ?? redirect('/account/login');
}

/**
 * Lab plumbing, not part of the story: every other person on Tenner can only be attacked
 * through the one feature their challenge is about. Accounts you create yourself pass.
 */
function door(string $challenge, string $cookie = 'tn_session'): array
{
    $member = need($cookie);
    if ($member['challenge'] !== '' && $member['challenge'] !== $challenge) {
        refuse(403, 'This account does not use that feature.');
    }
    return $member;
}

// ---- anti-CSRF tokens -------------------------------------------------------------------
function csrf_token(): string
{
    $session = session_token() ?? '';
    $known   = row('SELECT token FROM csrf WHERE session = ?', [$session]);
    if ($known !== null) {
        return $known['token'];
    }
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO csrf (token, session) VALUES (?, ?)', [$token, $session]);
    return $token;
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/** The right way: the token must be the one issued to this very session. */
function csrf_check(): void
{
    $sent = input('csrf', 64);
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        refuse(403, 'That form has expired. Go back, reload the page and try again.');
    }
}

// ---- views ------------------------------------------------------------------------------
function view(string $__view, array $__data = []): string
{
    extract($__data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../views/' . $__view . '.php';
    return (string) ob_get_clean();
}

function render(string $name, array $data = [], array $page = []): never
{
    $body = view($name, $data);
    echo view('layout', ['body' => $body, 'page' => $page + ['title' => 'Tenner']]);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    render('refused', ['message' => 'That page does not exist.'], ['title' => 'Not found · Tenner']);
}

function member_named(string $username): ?array
{
    return row('SELECT * FROM members WHERE username = ?', [strtolower($username)]);
}
