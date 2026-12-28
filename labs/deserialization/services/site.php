<?php
/**
 * One hook of the Cloakroom. Ten copies of this program run, each as its own system user in
 * its own folder (HOOK says which). The classes a hook knows and what it does with a ticket
 * are in features/<name>.php: that file is shown on the hook's page, whole.
 */
declare(strict_types=1);

require '/srv/app/lib/layout.php';

$slug = (string) getenv('HOOK');
$hook = HOOKS[$slug];
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
chdir(CK_HOME . '/' . $slug);

function nothing_here(): never
{
    ck_page('Not found', '<section class="sheet"><p class="kicker">404</p><h1>No such hook</h1><p><a href="/">Back to the hooks</a>.</p></section>', 404);
}

// ---- the hook's notice board: public/ is served, and a .php file in it is run ---------------
if (str_starts_with($path, "/$slug/public/")) {
    $root = realpath('public');
    $real = $root === false ? false : realpath('public/' . rawurldecode(substr($path, strlen("/$slug/public/"))));
    if ($real === false || !is_file($real) || !str_starts_with($real, $root . '/')) {
        nothing_here();
    }
    if (str_ends_with($real, '.php')) {
        require $real;
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    readfile($real);
    exit;
}
if ($path !== '/' . $slug) {
    nothing_here();
}

require __DIR__ . '/features/' . $slug . '.php';

/** What a ticket says once the base64 is off (for a signed ticket: the part before the dot). */
function written_on(string $ticket): string
{
    $plain = base64_decode(explode('.', $ticket, 2)[0], true);
    return $plain === false || $plain === '' ? '(that is not base64)' : $plain;
}

$ask    = array_map(fn ($value) => is_string($value) ? substr($value, 0, 400) : '', $_GET);
$fresh  = issue($ask);
$handed = is_string($_GET['ticket'] ?? null) ? substr(trim($_GET['ticket']), 0, 6000) : '';
$said   = null;
if ($handed !== '') {
    ob_start();
    try {
        $answer = hand_in($handed);
    } catch (Throwable $problem) {
        $answer = 'PHP Fatal error:  Uncaught ' . get_class($problem) . ': ' . $problem->getMessage() . ' in ' . basename($problem->getFile()) . ':' . $problem->getLine();
        unset($problem);        // its trace may still hold the ticket: put that away now, while what it prints is still being collected
    }
    $said = ob_get_clean() . $answer;
}

[$number, $name] = explode(' · ', $hook['title']);
$form = function_exists('wants');                         // a hook that writes the ticket from what you tell it

ob_start();
echo '<p class="crumbs"><a href="/">The hooks</a> / ', h($number), '</p>', "\n";
echo '<h1>', h($name), '</h1>', "\n", '<p class="lead">', h($hook['what']), '</p>', "\n";
echo '<div class="bench"><section class="sheet">', "\n", '<h2>Your ticket</h2>', "\n";
if ($form) {
    echo '<form class="strip" method="get" action="/', $slug, '"><label>Name on the ticket <input type="text" name="owner" value="', h($ask['owner'] ?? 'guest'), '" autocomplete="off" spellcheck="false"></label>',
         '<label>What you are leaving <input type="text" name="coat" value="', h($ask['coat'] ?? 'grey duffel'), '" autocomplete="off" spellcheck="false"></label><button class="button">Write me a ticket</button></form>', "\n";
}
echo '<p class="stub"><b>The ticket</b>', h($fresh), '</p>', "\n";
echo '<p class="stub"><b>What is written on it</b>', h(written_on($fresh)), '</p>', "\n";
echo '</section><section class="sheet">', "\n", '<h2>Hand in a ticket</h2>', "\n";
echo '<form class="strip" method="get" action="/', $slug, '"><label>Ticket <textarea name="ticket" spellcheck="false">', h($handed), '</textarea></label><button class="button">Hand it in</button></form>', "\n";
if ($said !== null) {
    echo '<p class="said"><b>The attendant</b>', h($said), '</p>', "\n";
    echo '<p class="small">It said: <code>', h(written_on($handed)), '</code></p>', "\n";
} else {
    echo '<p class="small">Tickets are handed in at <code>/', $slug, '?ticket=…</code></p>', "\n";
}
echo "</section></div>\n";
echo '<section class="code"><h2>The code of this hook</h2><pre>', h((string) file_get_contents(__DIR__ . '/features/' . $slug . '.php')), "</pre></section>\n";
ck_page($name, (string) ob_get_clean(), 200, $slug);
