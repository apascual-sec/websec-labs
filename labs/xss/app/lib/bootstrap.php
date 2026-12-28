<?php
/**
 * Staplebound: shared plumbing. Database, sessions, output helpers.
 * Every query in this app is a prepared statement. The bugs of this lab are in what the
 * pages print, not in what they ask the database.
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

function text_param(string $name, int $max = 2000, ?array $from = null): string
{
    $value = ($from ?? $_POST)[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

/** One-shot message shown on the next page. */
function flash(?string $message = null): ?string
{
    if ($message !== null) {
        setcookie('sb_flash', $message, ['path' => '/', 'samesite' => 'Lax']);
        return null;
    }
    $waiting = $_COOKIE['sb_flash'] ?? null;
    if ($waiting !== null) {
        setcookie('sb_flash', '', ['path' => '/', 'expires' => 1]);
    }
    return is_string($waiting) ? $waiting : null;
}

// ---- sessions ---------------------------------------------------------------------------
// Three doors, three cookies. The members' one dates from the first version of the site and
// was never marked HttpOnly. The back room and the console came later and did it properly.
const DOORS = [
    'member' => ['cookie' => 'sb_session', 'path' => '/',         'httponly' => false],
    'staff'  => ['cookie' => 'sb_staff',   'path' => '/backroom', 'httponly' => true],
    'admin'  => ['cookie' => 'sb_admin',   'path' => '/console',  'httponly' => true],
];

function open_session(int $memberId, string $door): string
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, member_id, door, created) VALUES (?, ?, ?, ?)', [$token, $memberId, $door, time()]);
    return $token;
}

function sign_in(int $memberId, string $door): void
{
    $spec = DOORS[$door];
    setcookie($spec['cookie'], open_session($memberId, $door),
              ['path' => $spec['path'], 'httponly' => $spec['httponly'], 'samesite' => 'Lax']);
}

function sign_out(string $door): void
{
    $spec = DOORS[$door];
    if (isset($_COOKIE[$spec['cookie']]) && is_string($_COOKIE[$spec['cookie']])) {
        q('DELETE FROM sessions WHERE token = ?', [$_COOKIE[$spec['cookie']]]);
    }
    setcookie($spec['cookie'], '', ['path' => $spec['path'], 'expires' => 1]);
}

function who(string $door): ?array
{
    static $seen = [];
    if (!array_key_exists($door, $seen)) {
        $token       = $_COOKIE[DOORS[$door]['cookie']] ?? '';
        $seen[$door] = is_string($token) && $token !== ''
            ? row('SELECT m.* FROM sessions s JOIN members m ON m.id = s.member_id
                   WHERE s.token = ? AND s.door = ? AND s.created > ?', [$token, $door, time() - 7200])
            : null;
    }
    return $seen[$door];
}

function me(): ?array
{
    return who('member');
}

function need_member(): array
{
    $member = me();
    if ($member === null) {
        flash('Sign in first.');
        redirect('/account/login');
    }
    return $member;
}

// ---- views ------------------------------------------------------------------------------
function view(string $__view, array $__data = []): string
{
    extract($__data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../views/' . $__view . '.php';
    return (string) ob_get_clean();
}

/**
 * @param array $page title, nonce (for pages with a strict policy), wide
 */
function render(string $name, array $data = [], array $page = []): never
{
    $body = view($name, $data);
    echo view('layout', ['body' => $body, 'page' => $page + ['title' => 'Staplebound', 'nonce' => null]]);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    render('404', [], ['title' => 'Not here']);
}

function ago(int $time): string
{
    $gap = max(0, time() - $time);
    return match (true) {
        $gap < 90     => 'just now',
        $gap < 3600   => intdiv($gap, 60) . ' min ago',
        $gap < 86400  => intdiv($gap, 3600) . ' h ago',
        default       => intdiv($gap, 86400) . ' d ago',
    };
}
