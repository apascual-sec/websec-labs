<?php
/**
 * Late Edition: the website of a small-town weekly. Settings, the database, sessions and the
 * page frame.
 *
 * This is the newsroom's side. Readers never talk to it: a cache stands in front
 * (docker/nginx.conf), prints a page once and hands the same copy to everybody who asks.
 */
declare(strict_types=1);

const APP_DB = '/var/lib/labapp/edition.db';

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

/** Pages about one reader are for that reader. The press is told not to keep a copy. */
function for_this_reader_only(): void
{
    header('Cache-Control: private, no-store');
}

// ---- sessions ---------------------------------------------------------------------------

function reader(): ?array
{
    static $reader = false;
    if ($reader === false) {
        $token  = $_COOKIE['le_session'] ?? '';
        $reader = is_string($token) && $token !== ''
            ? row('SELECT r.* FROM sessions s JOIN readers r ON r.id = s.reader_id WHERE s.token = ?', [$token])
            : null;
    }
    return $reader;
}

function sign_in(int $id): void
{
    $token = bin2hex(random_bytes(20));
    q('INSERT INTO sessions (token, reader_id, created) VALUES (?, ?, ?)', [$token, $id, time()]);
    setcookie('le_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function only_readers(): array
{
    for_this_reader_only();
    return reader() ?? go('/sign-in');
}

function only_staff(): array
{
    for_this_reader_only();
    $reader = reader();
    if ($reader === null || (int) $reader['staff'] !== 1) {
        go('/newsroom/sign-in');
    }
    return $reader;
}

// ---- the page frame ---------------------------------------------------------------------

const SECTIONS = ['coast' => 'Coast', 'valley' => 'Valley'];

/**
 * Sends a page and stops. $main and $options['head'] are HTML the caller built; whatever in
 * them came from a reader is the caller's to escape.
 */
function page(string $title, string $main, array $options = []): never
{
    http_response_code($options['status'] ?? 200);
    header('Content-Type: text/html; charset=utf-8');
    $nav = '';
    foreach ([
        '/' => 'Front page', '/section/coast' => 'Coast', '/section/valley' => 'Valley', '/weather' => 'Weather', '/tides' => 'Tides',
        '/letters' => 'Letters', '/puzzle/' => 'Crossword', '/classifieds' => 'Classifieds',
    ] as $to => $label) {
        $here = ($options['here'] ?? '') === $to ? ' aria-current="page"' : '';
        $nav .= "<a href=\"$to\"$here>$label</a>";
    }
    $scripts = '';
    foreach ($options['scripts'] ?? [] as $src) {
        $scripts .= '<script src="' . h($src) . '" defer></script>' . "\n";
    }
    $class = h($options['class'] ?? 'wide');
    $head  = $options['head'] ?? '';
    $date  = date('l j F Y');
    $time  = date('H:i:s');
    echo <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$title} · Late Edition</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/site.css">
{$head}
</head>
<body class="{$class}">
<header class="masthead">
  <p class="strap"><span>{$date}</span><span>Tidewick &amp; Ossendale · weekly since 1887</span><span><a href="/account">Your account</a></span></p>
  <a class="title" href="/">Late Edition</a>
  <nav>{$nav}</nav>
</header>
<main>
{$main}
</main>
<footer class="imprint">
  <p>Printed at <time id="printed">{$time}</time> by the newsroom. <a href="/colophon">How this site is put together</a> · <a href="/status">Status</a></p>
</footer>
{$scripts}</body>
</html>

HTML;
    exit;
}

function not_found(): never
{
    // the address is shown as it was asked for, so that a mistyped one can be spotted
    $asked = $_SERVER['REQUEST_URI'];
    page('Not found', <<<HTML
<article class="sheet narrow">
  <p class="kicker">404</p>
  <h1>Nothing on this page</h1>
  <p class="standfirst">The paper has no page at <code>{$asked}</code>. Everything from before 2010 stayed on the old site when we moved, the archive included.</p>
  <p><a href="/">Back to the front page</a></p>
</article>
HTML, ['status' => 404]);
}

function not_allowed(string $method, string $allow): never
{
    header('Allow: ' . $allow);
    page('Not allowed', '<article class="sheet narrow"><p class="kicker">405</p><h1>That is not how this page is asked for</h1><p class="standfirst">It answers to ' . h($allow) . ', and was asked with ' . h($method) . '.</p></article>', ['status' => 405]);
}
