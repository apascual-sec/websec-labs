<?php
/**
 * Aviary ID: the identity server of the Aviary network, and the API behind it. Shared
 * plumbing: settings, the database, who is signed in, tokens and the look of its pages.
 */
declare(strict_types=1);

require '/srv/app/lib/jose.php';

const IDP_DB     = '/var/lib/labidp/idp.db';
const IDP_KEY    = '/var/lib/labidp/signing.pem';
const ALL_SCOPES = ['openid', 'profile', 'email', 'bird:today', 'sightings:read', 'albums:read', 'records:read', 'wardens:read'];

function settings(string $group, string $name): string
{
    static $settings = null;
    $settings ??= require '/etc/websec/app.php';
    return (string) ($settings[$group][$name] ?? '');
}

function issuer(): string
{
    return settings('urls', 'idp');
}

function idb(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . IDP_DB);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA busy_timeout = 5000');
    }
    return $db;
}

function iq(string $sql, array $args = []): PDOStatement
{
    $statement = idb()->prepare($sql);
    $statement->execute($args);
    return $statement;
}

function irow(string $sql, array $args = []): ?array
{
    return iq($sql, $args)->fetch() ?: null;
}

function irows(string $sql, array $args = []): array
{
    return iq($sql, $args)->fetchAll();
}

function ih(null|string|int $text): string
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

// ---- who is signed in to Aviary ID -------------------------------------------------------------

function idp_sign_in(int $user): void
{
    $token = bin2hex(random_bytes(20));
    iq('INSERT INTO sessions (token, user, created) VALUES (?, ?, ?)', [$token, $user, time()]);
    setcookie('av_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function idp_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $token = $_COOKIE['av_session'] ?? '';
        $user  = is_string($token) && preg_match('/^[0-9a-f]{40}$/', $token)
            ? irow('SELECT u.* FROM sessions s JOIN users u ON u.id = s.user WHERE s.token = ? AND s.created > ?', [$token, time() - 14400])
            : null;
    }
    return $user;
}

// ---- tokens --------------------------------------------------------------------------------------

function scopes_of(string $text): array
{
    return array_values(array_unique(array_intersect(preg_split('/\s+/', trim($text)) ?: [], ALL_SCOPES)));
}

/** An opaque token, stored. $user is null for a token that belongs to an application alone. */
function new_token(string $kind, string $client, ?int $user, string $scope): string
{
    $token = ($kind === 'refresh' ? 'avr_' : 'ava_') . bin2hex(random_bytes(20));
    iq('INSERT INTO tokens (token, kind, client, user, scope, created) VALUES (?, ?, ?, ?, ?, ?)', [$token, $kind, $client, $user, $scope, time()]);
    return $token;
}

/** The access token a request carries (Authorization: Bearer), if it is a good one. */
function bearer(): ?array
{
    if (!preg_match('/^Bearer\s+(ava_[0-9a-f]{40})$/', (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ''), $found)) {
        return null;
    }
    return irow("SELECT * FROM tokens WHERE token = ? AND kind = 'access' AND created > ?", [$found[1], time() - 3600]);
}

function id_token(array $user, string $client, array $scopes, string $nonce): string
{
    $claims = ['iss' => issuer(), 'sub' => $user['sub'], 'aud' => $client, 'iat' => time(), 'exp' => time() + 600];
    if ($nonce !== '') {
        $claims['nonce'] = $nonce;
    }
    if (in_array('email', $scopes, true)) {
        $claims += ['email' => $user['email'], 'email_verified' => (bool) $user['verified']];
    }
    if (in_array('profile', $scopes, true)) {
        $claims['name'] = $user['name'];
    }
    return jwt_sign($claims, (string) file_get_contents(IDP_KEY), 'aviary-1');
}

// ---- answers -------------------------------------------------------------------------------------

/** JSON for the endpoints that applications call. Scripts on any site may read them. */
function json_reply(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Access-Control-Allow-Origin: *');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    exit;
}

function oauth_error(string $error, string $description, int $status = 400): never
{
    json_reply(['error' => $error, 'error_description' => $description], $status);
}

function idp_page(string $title, callable $body, int $status = 200): never
{
    http_response_code($status);
    $me = idp_user();
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= ih($title) ?> · Aviary ID</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/idp.css">
</head>
<body>
<header class="bar">
  <a class="mark" href="/"><svg viewBox="0 0 40 40" aria-hidden="true"><path d="M6 26c6-1 9-5 11-11 2 5 6 8 12 8-3 6-9 10-16 9-3 0-6-2-7-6z"/><circle cx="29" cy="13" r="3"/></svg>Aviary <b>ID</b></a>
  <nav>
    <a href="/developers">Developers</a>
    <?php if ($me): ?>
    <a href="/account"><?= ih($me['name']) ?></a>
    <form method="post" action="/logout"><button>Sign out</button></form>
    <?php else: ?>
    <a href="/login">Sign in</a>
    <a class="solid" href="/signup">Create an account</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php $body(); ?>
</main>
<footer>Aviary ID · one account for every site of the Aviary network · <a href="/.well-known/openid-configuration">OpenID configuration</a></footer>
</body>
</html>
<?php
    exit;
}

/** A mistake in a request that cannot be sent back to the application: shown to the person instead. */
function idp_problem(string $title, string $message, int $status = 400): never
{
    idp_page($title, function () use ($title, $message) { ?>
<section class="card narrow">
  <p class="tag">Request refused</p>
  <h1><?= ih($title) ?></h1>
  <p><?= ih($message) ?></p>
</section>
<?php }, $status);
}
