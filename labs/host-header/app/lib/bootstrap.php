<?php
/**
 * Gantry: shared plumbing. Settings, the database, passes, the mail every portal sends and
 * the page frame. What this lab gets wrong is always the same question: where does a page
 * think it is being served from, and who told it.
 */
declare(strict_types=1);

const APP_DB = '/var/lib/labapp/app.db';
const PARKING_DB = '/var/lib/labapp/parking.db';
const DOMAIN = 'gantry.test';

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

/** The address this site really has, as the lab publishes it: 127.0.0.1:8500. */
function home(): string
{
    return (string) preg_replace('#^https?://#', '', cfg('app_url'));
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

function rows(string $sql, array $args = []): array
{
    return q($sql, $args)->fetchAll();
}

function h(null|string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** A request parameter as text: '' when it is missing or is not text. */
function param(array $from, string $name, int $max = 300): string
{
    $value = $from[$name] ?? '';
    return is_string($value) ? substr(trim($value), 0, $max) : '';
}

/** A request header as it was sent, or ''. */
function header_in(string $name): string
{
    return (string) ($_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? '');
}

function go(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

// ---- passes ---------------------------------------------------------------------------------
// A pass is a signed cookie that says who this browser is in one of the portals. One per portal.

function pass_give(string $name, array $data): void
{
    $payload = rtrim(strtr(base64_encode((string) json_encode($data + ['at' => time()])), '+/', '-_'), '=');
    $seal    = hash_hmac('sha256', $name . '|' . $payload, app('secrets', 'cookie_key'));
    setcookie('gy_' . $name, $payload . '.' . $seal, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    $_COOKIE['gy_' . $name] = $payload . '.' . $seal;
}

function pass(string $name): ?array
{
    $cookie = $_COOKIE['gy_' . $name] ?? '';
    if (!is_string($cookie) || !str_contains($cookie, '.')) {
        return null;
    }
    [$payload, $seal] = explode('.', $cookie, 2);
    if (!hash_equals(hash_hmac('sha256', $name . '|' . $payload, app('secrets', 'cookie_key')), $seal)) {
        return null;
    }
    $data = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);
    return is_array($data) && ($data['at'] ?? 0) > time() - 14400 ? $data : null;
}

function pass_drop(string $name): void
{
    setcookie('gy_' . $name, '', ['path' => '/', 'expires' => 1]);
    unset($_COOKIE['gy_' . $name]);
}

// ---- mail -----------------------------------------------------------------------------------

/** One GET from the server, with headers of our choosing. Returns the status, or 0 when nothing answered. */
function fetch_status(string $url, array $headers = []): int
{
    $call = curl_init($url);
    curl_setopt_array($call, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT        => 3,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_USERAGENT      => 'Gantry/2.4',
    ]);
    $body   = curl_exec($call);
    $status = $body === false ? 0 : (int) curl_getinfo($call, CURLINFO_RESPONSE_CODE);
    curl_close($call);
    return $status;
}

/**
 * Sends a message: it lands in the mailbox of the account it is for. On the way, the mail
 * gateway opens every link and picture that points outside Gantry, to check it for malware.
 */
function mail_out(string $portal, string $to, string $subject, string $html): void
{
    q('INSERT INTO mail (portal, recipient, subject, html, sent) VALUES (?, ?, ?, ?, ?)', [$portal, $to, $subject, $html, date('Y-m-d H:i:s')]);

    $page = new DOMDocument();
    @$page->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING);
    $seen = [];
    foreach ([['a', 'href'], ['img', 'src']] as [$tag, $attribute]) {
        foreach ($page->getElementsByTagName($tag) as $node) {
            $url = trim($node->getAttribute($attribute));
            if (str_starts_with($url, '//')) {
                $url = 'http:' . $url;
            }
            if (!preg_match('#^https?://([^/?\#]+)#i', $url, $found) || isset($seen[$url]) || count($seen) >= 4) {
                continue;
            }
            // Gantry's own addresses are trusted and not opened. What stands before an @ is a user name, not the address
            $host = strtolower((string) preg_replace('/^.*@/', '', $found[1]));
            $name = (string) preg_replace('/:\d*$/', '', $host);
            if ($host === home() || $name === DOMAIN || str_ends_with($name, '.' . DOMAIN)) {
                continue;
            }
            $seen[$url] = true;
            // a scanner asks for the address as written: what a browser would escape, it escapes
            fetch_status((string) preg_replace_callback('/[^A-Za-z0-9\-._~:\/?\#\[\]@!$&\'()*+,;=%]/', fn (array $c): string => rawurlencode($c[0]), $url));
        }
    }
}

// ---- the page frame -------------------------------------------------------------------------
const NAV = [
    '/'        => 'Hosting',
    '/panel'   => 'Customer panel',
    '/billing' => 'Billing',
    '/desk'    => 'Support desk',
    '/webmail' => 'Webmail',
    '/builder' => 'Site builder',
    '/uptime'  => 'Uptime',
    '/control' => 'Control room',
];

/** Prints a whole page: the frame around whatever $body prints. */
function page(string $title, callable $body, int $status = 200, string $site = 'Gantry', array $nav = NAV): never
{
    http_response_code($status);
    $path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · <?= h($site) ?></title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="brand" href="/"><svg viewBox="0 0 44 40" aria-hidden="true"><path d="M4 36V10h36v26" fill="none" stroke="currentColor" stroke-width="4"/><path d="M4 10 14 2h16l10 8M14 10v26M30 10v26" fill="none" stroke="currentColor" stroke-width="3"/><rect x="19" y="18" width="6" height="10" fill="currentColor"/></svg><?= h($site) ?></a>
  <nav aria-label="Sections">
    <?php foreach ($nav as $href => $label): ?>
    <a href="<?= $href ?>"<?= ($href === '/' ? $path === '/' : str_starts_with($path, $href)) ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Gantry · small-town hosting since 2009 · fifty sites, one rack, two people</span>
  <span>www.<?= DOMAIN ?> · <a href="/about">How this server is laid out</a></span>
</footer>
</body>
</html>
<?php
    exit;
}

function refuse(int $status, string $title, string $message): never
{
    page($title, function () use ($status, $title, $message) { ?>
<section class="panel narrow">
  <p class="eyebrow"><?= $status ?></p>
  <h1><?= h($title) ?></h1>
  <p><?= h($message) ?></p>
</section>
<?php }, $status);
}
