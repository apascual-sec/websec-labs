<?php
/**
 * The Ferryman: shared plumbing. Database, door sessions, output helpers and the page frame.
 * Queries are prepared and output is encoded everywhere. The bugs of this lab are in how each
 * system of the hotel decides that you are who you say you are.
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
        $db->exec('PRAGMA busy_timeout = 6000');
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

function request_header(string $wanted): ?string
{
    foreach (getallheaders() as $name => $value) {
        if (strcasecmp($name, $wanted) === 0) {
            return trim($value);
        }
    }
    return null;
}

// ---- the hotel's systems ------------------------------------------------------------------
// slug => [name, what it is, the account that matters]
const DOORS = [
    'wifi'         => ['Wi-Fi controller', 'The box in the comms cupboard that runs the guest network.', 'installer'],
    'rota'         => ['Staff rota', 'Who works when. Every member of staff has a login, in theory.', 'gideon'],
    'housekeeping' => ['Housekeeping', 'Room status and linen counts, for the housekeeping team.', 'marisol'],
    'cellar'       => ['Wine cellar', 'The cellar book. Only the sommelier has an account.', 'sommelier'],
    'frontdesk'    => ['Front desk', 'Check-ins and key cards. A code is sent to the porter\'s phone after the password.', 'porter'],
    'safe'         => ['Safe room', 'The log of the hotel safe. Password, then a four-digit code on the duty pager.', 'duty-manager'],
    'lounge'       => ['Members\' lounge', 'The rowing club that meets in the bar. Anyone can join, and nobody likes signing in twice.', 'commodore'],
    'bookings'     => ['Bookings desk', 'Reservations. Guests register, and forgotten passwords are reset by email.', 'reservations'],
    'payroll'      => ['Payroll', 'Wages. The bursar is the only user, and resets his password by email like everybody else.', 'bursar'],
    'office'       => ['Manager\'s office', 'The general manager\'s desk. Passwords are reset with a security question.', 'leonora.vance'],
];

function door(string $slug): array
{
    return DOORS[$slug] ?? not_found();
}

function account(string $door, string $username): ?array
{
    return row('SELECT * FROM accounts WHERE door = ? AND username = ?', [$door, $username]);
}

function secret(string $door): string
{
    return (string) (row('SELECT v FROM secrets WHERE k = ?', [$door])['v'] ?? '');
}

// ---- door sessions: one cookie per system ---------------------------------------------------
function open_session(string $door, string $username, string $stage = 'full'): void
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, door, username, stage, code, created) VALUES (?, ?, ?, ?, ?, ?)',
      [$token, $door, $username, $stage, sprintf('%04d', random_int(0, 9999)), time()]);
    setcookie('fm_' . $door, $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    $_COOKIE['fm_' . $door] = $token;
}

function session(string $door): ?array
{
    $token = $_COOKIE['fm_' . $door] ?? '';
    return is_string($token) && preg_match('/^[0-9a-f]{32}$/', $token)
        ? row('SELECT * FROM sessions WHERE token = ? AND door = ? AND created > ?', [$token, $door, time() - 7200])
        : null;
}

function close_session(string $door): void
{
    $token = $_COOKIE['fm_' . $door] ?? '';
    if (is_string($token)) {
        q('DELETE FROM sessions WHERE token = ?', [$token]);
    }
    setcookie('fm_' . $door, '', ['path' => '/', 'expires' => 1]);
}

// ---- the page frame -----------------------------------------------------------------------
function page(string $title, callable $body, int $status = 200): never
{
    http_response_code($status);
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · The Ferryman</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="sign" href="/"><span>The</span> Ferryman</a>
  <p class="sub">Hotel · back office</p>
  <nav><a href="/">Key rack</a><a href="/team">Our team</a></nav>
</header>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>The Ferryman Hotel · 1 Quay Steps · reception open all night</span>
  <span>Staff systems. Guests: the bar is the other way.</span>
</footer>
</body>
</html>
<?php
    exit;
}

function not_found(): never
{
    page('Not found', function () { ?>
<section class="card narrow"><p class="tag">404</p><h1>No such room</h1><p><a class="button" href="/">Back to the key rack</a></p></section>
<?php }, 404);
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
    exit;
}
