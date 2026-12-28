<?php
/**
 * Fieldbook: shared plumbing. Settings, the database, the passes that remember who signed in
 * to which app, the calls it makes to the identity server, and the page frame.
 */
declare(strict_types=1);

require __DIR__ . '/jose.php';

const APP_DB = '/var/lib/labapp/app.db';

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

/** What the start-up script wrote: flags, addresses, client secrets and the app's own keys. */
function app(string $group, string $name): string
{
    static $settings = null;
    $settings ??= require '/etc/websec/app.php';
    return (string) ($settings[$group][$name] ?? '');
}

function idp(): string
{
    return app('urls', 'idp');
}

function db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . APP_DB);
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

function h(null|string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** A request parameter as text: '' when it is missing or is not text. */
function param(array $from, string $name, int $max = 2000): string
{
    $value = $from[$name] ?? '';
    return is_string($value) ? substr(trim($value), 0, $max) : '';
}

function go(string $to): never
{
    header('Location: ' . $to, true, 302);
    exit;
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
    exit;
}

function json_in(): array
{
    $body = json_decode((string) file_get_contents('php://input', false, null, 0, 20000), true);
    return is_array($body) ? $body : [];
}

// ---- passes ---------------------------------------------------------------------------------
// A pass is a signed cookie that says who this browser is in one of the apps. One per app.

function pass_give(string $name, array $data): void
{
    $payload = b64u((string) json_encode($data + ['at' => time()]));
    $seal    = hash_hmac('sha256', $name . '|' . $payload, app('secrets', 'cookie_key'));
    setcookie('fb_' . $name, $payload . '.' . $seal, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    $_COOKIE['fb_' . $name] = $payload . '.' . $seal;
}

function pass(string $name): ?array
{
    $cookie = $_COOKIE['fb_' . $name] ?? '';
    if (!is_string($cookie) || !str_contains($cookie, '.')) {
        return null;
    }
    [$payload, $seal] = explode('.', $cookie, 2);
    if (!hash_equals(hash_hmac('sha256', $name . '|' . $payload, app('secrets', 'cookie_key')), $seal)) {
        return null;
    }
    $data = json_decode((string) b64u_decode($payload), true);
    return is_array($data) && ($data['at'] ?? 0) > time() - 14400 ? $data : null;
}

function pass_drop(string $name): void
{
    setcookie('fb_' . $name, '', ['path' => '/', 'expires' => 1]);
    unset($_COOKIE['fb_' . $name]);
}

// ---- talking to an identity server ----------------------------------------------------------

/** One HTTP request from the server. Returns [status, body]; status 0 when nothing answered. */
function http_call(string $method, string $url, array $form = [], array $headers = []): array
{
    $call = curl_init($url);
    curl_setopt_array($call, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    if ($method === 'POST') {
        curl_setopt($call, CURLOPT_POSTFIELDS, http_build_query($form));
    }
    $body   = curl_exec($call);
    $status = (int) curl_getinfo($call, CURLINFO_RESPONSE_CODE);
    curl_close($call);
    return [$body === false ? 0 : $status, (string) $body];
}

function http_json(string $method, string $url, array $form = [], array $headers = []): ?array
{
    [$status, $body] = http_call($method, $url, $form, $headers + [99 => 'Accept: application/json']);
    $data = json_decode($body, true);
    return $status === 200 && is_array($data) ? $data : null;
}

/** Sends the browser to the identity server for a code. With $state, the answer has to bring it back. */
function oauth_start(string $app, string $client, string $redirect, string $scope, bool $state = true, ?string $endpoint = null, array $remember = []): never
{
    $ask = ['response_type' => 'code', 'client_id' => $client, 'redirect_uri' => $redirect, 'scope' => $scope];
    if ($state) {
        $ask['state'] = bin2hex(random_bytes(12));
        pass_give($app . '_state', ['state' => $ask['state']] + $remember);
    }
    $endpoint ??= idp() . '/authorize';
    go($endpoint . (str_contains($endpoint, '?') ? '&' : '?') . http_build_query($ask));
}

/** What was remembered when the sign-in started, if the state that came back is the one that left. */
function oauth_state(string $app): ?array
{
    $left = pass($app . '_state');
    $back = param($_GET, 'state', 200);
    pass_drop($app . '_state');
    return $left && $back !== '' && hash_equals((string) $left['state'], $back) ? $left : null;
}

/** Exchanges a code for tokens, as the application $client. null when the server refuses. */
function oauth_redeem(string $client, string $redirect, string $code, ?string $endpoint = null): ?array
{
    return http_json('POST', $endpoint ?? idp() . '/token', [
        'grant_type'    => 'authorization_code',
        'code'          => $code,
        'redirect_uri'  => $redirect,
        'client_id'     => $client,
        'client_secret' => app('clients', $client),
    ]);
}

/** Who an access token belongs to, according to the identity server. */
function oauth_userinfo(string $token, ?string $endpoint = null): ?array
{
    return http_json('GET', $endpoint ?? idp() . '/userinfo', [], ['Authorization: Bearer ' . $token]);
}

// ---- the page frame -------------------------------------------------------------------------
const APPS = [
    '/kiosk'    => ['Kiosk', 'Bird of the day, on the screen by the door.'],
    '/lite'     => ['Lite', 'Your Aviary sightings on one page.'],
    '/m'        => ['Pocket', 'The notebook that fits a phone.'],
    '/web'      => ['Notebook', 'Field notes, signed in with Aviary ID.'],
    '/club'     => ['Club', 'For the members of the Fieldbook Club.'],
    '/sync'     => ['Sync', 'The desktop tool that keeps your lists in step.'],
    '/connect'  => ['Connect', 'A Fieldbook account, linked to your Aviary ID.'],
    '/gallery'  => ['Gallery', 'Your Aviary albums, as a wall.'],
    '/partners' => ['Partners', 'Sign in with your own society\'s server.'],
    '/console'  => ['Wardens', 'The wardens\' console.'],
];

/** Prints a whole page: the frame around whatever $body prints. $script loads one of the apps' scripts. */
function page(string $title, callable $body, int $status = 200, string $script = ''): never
{
    http_response_code($status);
    $path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Fieldbook</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
<?php if ($script): ?><script src="/assets/<?= h($script) ?>.js" defer></script><?php endif; ?>
</head>
<body data-idp="<?= h(idp()) ?>" data-app="<?= h(cfg('app_url')) ?>">
<header class="top">
  <a class="brand" href="/"><svg viewBox="0 0 40 40" aria-hidden="true"><path d="M7 6h20a6 6 0 0 1 6 6v22H13a6 6 0 0 1-6-6z" fill="none" stroke="currentColor" stroke-width="3"/><path d="M13 14h14M13 20h14M13 26h8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>Fieldbook</a>
  <nav aria-label="Apps">
    <?php foreach (APPS as $href => [$label]): ?>
    <a href="<?= $href ?>"<?= str_starts_with($path, $href) ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Fieldbook · small apps for people who write birds down · built on <a href="<?= h(idp()) ?>/developers">Aviary</a></span>
  <span><a href="/team">Who we are</a> · <a href="/about">How signing in works</a></span>
</footer>
</body>
</html>
<?php
    exit;
}

function problem(string $title, string $message, int $status = 400, string $back = '/'): never
{
    page($title, function () use ($title, $message, $back) { ?>
<section class="sheet narrow">
  <p class="eyebrow">That did not work</p>
  <h1><?= h($title) ?></h1>
  <p><?= h($message) ?></p>
  <p><a class="button" href="<?= h($back) ?>">Back</a></p>
</section>
<?php }, $status);
}

/** The page of a notebook: the notes kept for $who in one of the apps. */
function notebook(string $area, string $who): array
{
    return row('SELECT name, body FROM notebooks WHERE area = ? AND who = ?', [$area, $who])
        ?? ['name' => '', 'body' => 'No field notes yet. Go and look at some birds.'];
}
