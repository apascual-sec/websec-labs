<?php
/** Usher: every request comes through here. What each door lets through is in doors/<name>.php. */
declare(strict_types=1);

require '/srv/app/lib/bootstrap.php';

$path   = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/signin' && $method === 'POST') {
    sign_in('guest');
    header('Location: ' . (preg_match('#\A/door/[a-z]+\z#', $_POST['back'] ?? '') ? $_POST['back'] : '/'), true, 303);
    exit;
}
if ($path === '/signout' && $method === 'POST') {
    setcookie('us_member', '', ['path' => '/', 'expires' => 1]);
    header('Location: /', true, 303);
    exit;
}
// How the lab's own visitors sign in: a pass that only the lab can make.
if ($path === '/auth/visit') {
    $name = (string) ($_GET['member'] ?? '');
    if (isset(MEMBERS[$name]) && hash_equals(hash_hmac('sha256', $name, app('keys', 'visit')), (string) ($_GET['pass'] ?? ''))) {
        sign_in($name);
        page('Signed in', '<section class="sheet"><h1>Good evening, ' . h(MEMBERS[$name]) . '</h1></section>');
    }
    not_found();
}

if ($path === '/') {
    $cards = '';
    foreach (DOORS as $slug => [$title, $rule]) {
        [$number, $name] = explode(' · ', $title);
        $cards .= '<li><a href="/door/' . $slug . '"><span class="no">' . h($number) . '</span><strong>' . h($name) . '</strong><span class="what">' . h($rule) . '</span></a></li>';
    }
    page('Doors', '<section class="hero"><p class="kicker">This way, please</p><h1>Sign in once. Be shown to your seat.</h1><p class="lead">Usher signs people in for every site of the Playhouse. When somebody arrives at a door, Usher sends them on to where they were going, with a ticket that says who they are. Each door has its own idea of where people may be sent.</p></section><ol class="doors">' . $cards . '</ol>');
}

if ($path === '/about') {
    page('How it works', '<section class="sheet prose"><p class="kicker">How it works</p><h1>A ticket at every door</h1>
<p>A site of the Playhouse that needs to know who you are sends you to a door of Usher with the address you should come back to: <code>/go/&lt;door&gt;?next=…</code>. Usher checks that address, and sends you there with <code>ticket=…</code> added to it. Whoever receives the ticket is you, as far as that site is concerned.</p>
<table>
<tr><th>The doors</th><td>Eight of them. Each checks <code>next</code> its own way, and its page shows the check.</td></tr>
<tr><th>The members</th><td>Each door has a regular. Regulars open the links they are sent, signed in, in a real browser (Chromium).</td></tr>
<tr><th>Your own site</th><td>The exploit server, <code>' . h(cfg('exploit_url')) . '</code>: store a page there, send a member to it, and read the log of what arrives. It also answers as any name that ends in <code>.localhost</code>.</td></tr>
<tr><th>Trying a door yourself</th><td>Sign in as a guest and use the form on the door\'s page, or <code>curl -si</code> with your cookie: a guest gets a guest\'s ticket.</td></tr>
<tr><th>An old corner</th><td><code>/out?to=…</code>, the click counter of the old newsletter, still works.</td></tr>
</table></section>');
}

if ($path === '/welcome') {
    page('Welcome', '<section class="sheet"><p class="kicker">You were shown in</p><h1>Enjoy the show</h1><p class="lead">The ticket you arrived with: <code>' . h((string) ($_GET['ticket'] ?? 'none')) . '</code></p></section>');
}

// The click counter of the old newsletter: it counts, then sends the reader on, with whatever
// else was in the link.
if ($path === '/out') {
    $rest = $_GET;
    $to   = is_string($rest['to'] ?? null) && $rest['to'] !== '' ? $rest['to'] : '/';
    unset($rest['to']);
    if ($rest) {
        $to .= (str_contains($to, '?') ? '&' : '?') . http_build_query($rest);
    }
    header('Location: ' . $to, true, 302);
    exit;
}

if (preg_match('#\A/(door|go)/([a-z]+)\z#', $path, $found) && isset(DOORS[$found[2]])) {
    $door = $found[2];
    [$title, $rule, $regular] = DOORS[$door];
    [$number, $name] = explode(' · ', $title);
    $file = '/srv/app/doors/' . $door . '.php';

    if ($found[1] === 'go') {
        $who = member();
        if ($who === null) {
            page('Sign in', '<section class="sheet narrow"><p class="kicker">' . h($number) . '</p><h1>Sign in first</h1><p class="lead">Usher has to know who you are before it shows you in.</p><form method="post" action="/signin"><input type="hidden" name="back" value="/door/' . $door . '"><button class="button">Sign in as a guest</button></form></section>', 401);
        }
        $next   = is_string($_GET['next'] ?? null) && $_GET['next'] !== '' ? $_GET['next'] : '/welcome';
        $allows = require $file;
        if (!$allows($next)) {
            page('Not that way', '<section class="sheet narrow"><p class="kicker">' . h($number) . '</p><h1>Not that way</h1><p class="lead">This door does not send people to <code>' . h($next) . '</code>.</p><p><a href="/door/' . $door . '">Back to the door</a></p></section>', 400);
        }
        header('Location: ' . $next . (str_contains($next, '?') ? '&' : '?') . 'ticket=' . rawurlencode(ticket_for($who, $door)), true, 302);
        exit;
    }

    page($name, '<p class="crumbs"><a href="/">Doors</a> / ' . h($number) . '</p><h1>' . h($name) . '</h1><p class="lead">' . h($rule) . '</p>
<div class="bench"><section class="sheet"><h2>Be shown in</h2>
<form class="stack" method="get" action="/go/' . $door . '"><label>Where were you going? <input type="text" name="next" value="/welcome" autocomplete="off" spellcheck="false"></label><button class="button">This way</button></form>
<p class="small">The regular at this door is <strong>' . h(MEMBERS[$regular]) . '</strong>. From a terminal: <code>curl -si -b \'us_member=…\' \'' . h(cfg('app_url')) . '/go/' . $door . '?next=/welcome\'</code></p></section>
<section class="code"><h2>What this door lets through</h2><pre>' . h((string) file_get_contents($file)) . '</pre></section></div>');
}

not_found();
