<?php
/**
 * Usher: one sign-in for all the sites of a small theatre. A visitor signs in once, and Usher
 * hands them on to wherever they were going, with a ticket that says who they are.
 */
declare(strict_types=1);

const APP_HOST = '127.0.0.1:8360';

// slug => title, the rule in words, the member who uses this door
const DOORS = [
    'anywhere'  => ['Door 1 · The foyer', 'People are handed on to wherever they were going.', 'ada'],
    'relative'  => ['Door 2 · The stalls', 'Only pages of this site: the address has to start with a slash.', 'bram'],
    'backslash' => ['Door 3 · The circle', 'Only pages of this site: it starts with a slash, and not with two.', 'cleo'],
    'contains'  => ['Door 4 · The bar', 'The address has to mention this site.', 'dov'],
    'prefix'    => ['Door 5 · The box office', 'The address has to start with this site\'s own address.', 'esme'],
    'tab'       => ['Door 6 · The gallery', 'Only pages of this site: it starts with a slash, and there is no double slash and no backslash anywhere in it.', 'finn'],
    'parser'    => ['Door 7 · The stage door', 'The address is taken apart properly, and its host and port have to be this site\'s.', 'gwen'],
    'chain'     => ['Door 8 · The royal box', 'Only pages of this site, and this time the check is right: a slash followed by a letter.', 'hana'],
];

const MEMBERS = [
    'guest' => 'Guest', 'ada' => 'Ada', 'bram' => 'Bram', 'cleo' => 'Cleo', 'dov' => 'Dov', 'esme' => 'Esme', 'finn' => 'Finn', 'gwen' => 'Gwen', 'hana' => 'Hana',
];

function app(string $group, string $name): string
{
    static $settings = null;
    $settings ??= require '/etc/websec/app.php';
    return (string) ($settings[$group][$name] ?? '');
}

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

function h(null|string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Who is signed in, from the signed cookie. */
function member(): ?string
{
    [$name, $proof] = explode('.', (string) ($_COOKIE['us_member'] ?? ''), 2) + [1 => ''];
    return isset(MEMBERS[$name]) && hash_equals(hash_hmac('sha256', $name, app('keys', 'cookie')), $proof) ? $name : null;
}

function sign_in(string $name): void
{
    setcookie('us_member', $name . '.' . hash_hmac('sha256', $name, app('keys', 'cookie')), ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

/** The address that signs a member in for one visit. Only the lab's own visitors know it. */
function visit_url(string $name): string
{
    return cfg('app_url') . '/auth/visit?member=' . $name . '&pass=' . hash_hmac('sha256', $name, app('keys', 'visit'));
}

/** The ticket a member is handed on with. It says who they are to the site that receives it. */
function ticket_for(string $name, string $door): string
{
    if (DOORS[$door][2] === $name) {
        return app('flags', $door);                       // the ticket of the member this door belongs to
    }
    return 'tk_' . substr(hash_hmac('sha256', $name . '|' . $door, app('keys', 'cookie')), 0, 20);
}

/** Sends a whole page. $body is HTML. */
function page(string $title, string $body, int $status = 200): never
{
    http_response_code($status);
    $who = member();
    echo '<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>', h($title), ' · Usher</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="brand" href="/">Usher<small>one sign-in for the Playhouse</small></a>
  <nav><a href="/">Doors</a><a href="/about">How it works</a>', $who !== null
        ? '<span class="who">' . h(MEMBERS[$who]) . '</span><form method="post" action="/signout"><button class="link">Sign out</button></form>'
        : '<form method="post" action="/signin"><button class="link">Sign in as a guest</button></form>', '</nav>
</header>
<main>
', $body, '
</main>
<footer class="foot">
  <span>Usher · this way, please</span>
  <span>The Playhouse: stalls, circle, gallery, bar and box office</span>
</footer>
</body>
</html>
';
    exit;
}

function not_found(): never
{
    page('Not found', '<section class="sheet"><p class="kicker">404</p><h1>No door here</h1><p><a href="/">Back to the doors</a>.</p></section>', 404);
}
