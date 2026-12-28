<?php
/**
 * Pigeonpost: shared plumbing. Database, session, CSRF token, output helpers and the CORS
 * policies of each part of the API. Queries are prepared and output is encoded everywhere.
 * The bugs of this lab are in the answers to one question: which other sites may read this?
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

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
    exit;
}

// ---- session ----------------------------------------------------------------------------
// The dashboard is embedded by partner sites, so the session cookie is SameSite=None.
// pp_session_compat carries the same value for browsers that refuse a Secure cookie over HTTP.
function sign_in(int $memberId): void
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, member_id, created) VALUES (?, ?, ?)', [$token, $memberId, time()]);
    setcookie('pp_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'None', 'secure' => true]);
    setcookie('pp_session_compat', $token, ['path' => '/', 'httponly' => true]);
}

function session_token(): ?string
{
    $token = $_COOKIE['pp_session'] ?? $_COOKIE['pp_session_compat'] ?? '';
    return is_string($token) && preg_match('/^[0-9a-f]{32}$/', $token) ? $token : null;
}

function sign_out(): void
{
    if (session_token() !== null) {
        q('DELETE FROM sessions WHERE token = ?', [session_token()]);
    }
    setcookie('pp_session', '', ['path' => '/', 'expires' => 1]);
    setcookie('pp_session_compat', '', ['path' => '/', 'expires' => 1]);
}

function me(): ?array
{
    static $member = false;
    if ($member === false) {
        $token  = session_token();
        $member = $token === null ? null
            : row('SELECT m.* FROM sessions s JOIN members m ON m.id = s.member_id WHERE s.token = ? AND s.created > ?',
                  [$token, time() - 7200]);
    }
    return $member;
}

function need(): array
{
    return me() ?? redirect('/login');
}

/**
 * For API endpoints: the signed-in member, or a JSON error.
 * Lab plumbing, not part of the story: every other customer can only be reached through the one
 * endpoint their challenge is about. Accounts you create yourself pass everywhere.
 */
function api_member(string $challenge): array
{
    $member = me();
    if ($member === null) {
        json_out(['error' => 'not signed in'], 401);
    }
    if ($member['challenge'] !== '' && $member['challenge'] !== $challenge) {
        json_out(['error' => 'this account does not use that endpoint'], 403);
    }
    return $member;
}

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

// ---- CORS: one policy per part of the API, written by different people in different years ---
function origin(): string
{
    return (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
}

function allow_origin(string $origin): void
{
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}

/** v1 account API: "partners call this from their own sites, just send back whoever asks". */
function cors_reflect(): void
{
    if (origin() !== '') {
        allow_origin(origin());
    }
}

/** Billing: our own dashboard, and "null" so that it works from the desktop app's local page. */
function cors_billing(): void
{
    if (in_array(origin(), [cfg('app_url'), 'null'], true)) {
        allow_origin(origin());
    }
}

/** v2: anything of ours. Ours starts with our address. */
function cors_ours_prefix(): void
{
    if (str_starts_with(origin(), preg_replace('#:\d+$#', '', cfg('app_url')))) {
        allow_origin(origin());
    }
}

/** Admin API: the dashboard and the other Pigeonpost services, which live on neighbouring ports. */
function cors_services(): void
{
    $base = preg_quote(substr(cfg('app_url'), 0, -1), '#');       // http://127.0.0.1:814
    if (preg_match('#^' . $base . '\d$#', origin())) {
        allow_origin(origin());
    }
}

/** Answers a preflight for whoever asks, with whatever they ask for. */
function cors_preflight(): never
{
    cors_reflect();
    header('Access-Control-Allow-Methods: GET, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: ' . ($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'] ?? 'Content-Type'));
    header('Access-Control-Max-Age: 600');
    http_response_code(204);
    exit;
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
    echo view('layout', ['body' => $body, 'page' => $page + ['title' => 'Pigeonpost']]);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    render('message', ['title' => 'Return to sender', 'text' => 'There is nothing at this address.'], ['title' => 'Not found · Pigeonpost']);
}

function member_named(string $username): ?array
{
    return row('SELECT * FROM members WHERE username = ?', [strtolower($username)]);
}
