<?php
// Thockwell storefront: shared plumbing. Every page starts by requiring this file.
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_OFF);

// name => [database, account]. Each part of the site talks to its own database.
const DATABASES = [
    'core'       => ['shop_core',      'tw_core'],
    'staff'      => ['shop_staff',     'tw_staff'],
    'search'     => ['shop_search',    'tw_search'],
    'stock'      => ['shop_stock',     'tw_stock'],
    'members'    => ['shop_members',   'tw_members'],
    'members_w'  => ['shop_members',   'tw_members_w'],
    'analytics'  => ['shop_analytics', 'tw_analytics'],
    'catalog'    => ['shop_catalog',   'tw_catalog'],
    'accounts'   => ['shop_accounts',  'tw_accounts'],
    'insider'    => ['shop_accounts',  'tw_insider'],
    'shipping'   => ['shop_shipping',  'tw_shipping'],
    'orders'     => ['shop_orders',    'tw_orders'],
    'traffic'    => ['shop_traffic',   'tw_traffic'],
    'traffic_gc' => ['shop_traffic',   'tw_traffic_gc'],
];

function config(): array
{
    static $config = null;
    return $config ??= require '/etc/thockwell/config.php';
}

function db(string $name): mysqli
{
    static $open = [];
    if (!isset($open[$name])) {
        [$schema, $account] = DATABASES[$name];
        $link = @new mysqli('localhost', $account, config()[$account], $schema, 0, '/run/mysqld/mysqld.sock');
        if ($link->connect_errno) {
            fail(503);
        }
        $link->query('SET NAMES utf8mb4 COLLATE utf8mb4_general_ci');
        $open[$name] = $link;
    }
    return $open[$name];
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(mixed $value): string
{
    return is_numeric($value) ? '€' . number_format((float) $value, 2) : h($value);
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function customer(): ?array
{
    return $_SESSION['customer'] ?? null;
}

function staff(): ?array
{
    return $_SESSION['staff'] ?? null;
}

function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

// Stop with an error page. The details stay in the server log.
function fail(int $status = 500): never
{
    http_response_code($status);
    if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $status === 503 ? 'service unavailable' : 'internal error']);
        exit;
    }
    require_once __DIR__ . '/layout.php';
    $ref = strtoupper(substr(md5(($_SERVER['REQUEST_URI'] ?? '') . microtime()), 0, 8));
    page_open('Something broke');
    echo '<section class="notice-page"><div class="big-key">500</div><h1>Something broke on our side</h1>'
       . '<p>The page could not be put together. Nothing was charged and nothing was lost. '
       . 'Try again in a minute, or go back to the <a href="/">shop front</a>.</p>'
       . '<p class="fine">If you write to us about it, mention reference ' . $ref . '.</p></section>';
    page_close();
    exit;
}

// Returning-visitor tracking: one cookie, looked up on every page view.
function track_visitor(): void
{
    $vid = $_COOKIE['tw_vid'] ?? '';
    if ($vid === '') {
        $vid = bin2hex(random_bytes(8));
        setcookie('tw_vid', $vid, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        return;
    }
    // Marketing only wants to know whether we have seen this browser before.
    @db('analytics')->query("SELECT visits FROM visitors WHERE vid = '$vid'");
}

// Feeds the "Shop pulse" page.
function log_pageview(): void
{
    $db    = db('traffic');
    $path  = $db->real_escape_string(substr($_SERVER['REQUEST_URI'] ?? '/', 0, 180));
    $agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 600);
    if (@$db->query("INSERT INTO pageviews (path, agent, seen_at) VALUES ('$path', '$agent', NOW())")) {
        $id = (int) $db->insert_id;
        if ($id % 50 === 0) {
            db('traffic_gc')->query('DELETE FROM pageviews WHERE id < ' . ($id - 300));
        }
    }
}

// Call once at the top of a page. API endpoints pass false: they are not page views.
function boot(bool $isPage = true): void
{
    session_start();
    if ($isPage) {
        track_visitor();
        log_pageview();
    }
}

require_once __DIR__ . '/catalog.php';
