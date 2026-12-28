<?php
/**
 * The Cloakroom: what every page of the site shares. The front page is served by the web
 * server; each hook is a small program of its own (services/site.php) that loads this file for
 * the look of the page.
 */
declare(strict_types=1);

const CK_HOME = '/srv/cloakroom';

// slug => title, port of its program, the line on the front page, where its key is.
const HOOKS = [
    'tamper'    => ['title' => 'Hook 1 · The VIP rail', 'port' => 8322, 'what' => 'Your ticket says who you are and what you left. It also says whether you are a VIP.', 'key' => 'app'],
    'types'     => ['title' => 'Hook 2 · The deposit box', 'port' => 8323, 'what' => 'A box with a six-digit PIN. The ticket carries the PIN you were given, and the attendant compares.', 'key' => 'app'],
    'reference' => ['title' => 'Hook 3 · Two halves', 'port' => 8324, 'what' => 'The attendant writes a fresh number on her half of the ticket. Yours has to say the same.', 'key' => 'app'],
    'tostring'  => ['title' => 'Hook 4 · The label printer', 'port' => 8325, 'what' => 'Every coat gets a printed label, and the ticket is read out loud when you hand it in.', 'key' => 'file'],
    'destruct'  => ['title' => 'Hook 5 · The receipt book', 'port' => 8326, 'what' => 'Whatever is handed in gets a line in the receipt book when it is put away.', 'key' => 'hidden'],
    'wakeup'    => ['title' => 'Hook 6 · The bell', 'port' => 8327, 'what' => 'There is a bell on the counter. It rings by itself as soon as it is unpacked.', 'key' => 'hidden'],
    'chain'     => ['title' => 'Hook 7 · Hangers and brushes', 'port' => 8328, 'what' => 'A hanger describes what hangs on it. A brush does what it is told to the cloth.', 'key' => 'hidden'],
    'signed'    => ['title' => 'Hook 8 · Signed tickets', 'port' => 8329, 'what' => 'Tickets are signed here, so a ticket you wrote yourself is refused. The key came with the program.', 'key' => 'hidden'],
    'filter'    => ['title' => 'Hook 9 · No fur', 'port' => 8330, 'what' => 'Signed tickets, a key nobody has seen, and a house rule: the word fur comes off every ticket.', 'key' => 'app'],
    'manager'   => ['title' => 'Hook 10 · The night porter', 'port' => 8331, 'what' => 'Signed tickets, the house rule, and a porter who does one job when a ticket is put away.', 'key' => 'hidden'],
];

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

/** Sends a whole page. $body is HTML. */
function ck_page(string $title, string $body, int $status = 200, string $slug = ''): never
{
    http_response_code($status);
    $note = '';
    if (isset(HOOKS[$slug])) {
        $where = match (HOOKS[$slug]['key']) {
            'app'   => 'Its key is in <code>secret.txt</code>, in that folder, and the hook itself hands it over when its condition is met.',
            'file'  => 'Its key is in <code>secret.txt</code>, in that folder.',
            default => 'Its key is in that folder, in a file whose name you cannot guess: <code>key-….txt</code>.',
        };
        $note = '<p class="labnote"><strong>Lab note.</strong> This hook is a program of its own, running in <code>' . CK_HOME . '/' . $slug . '/</code>. ' . $where . '</p>';
    }
    echo '<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>', h($title), ' · The Cloakroom</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="sign" href="/">The Cloakroom<small>coats · hats · things you would rather not carry</small></a>
  <nav><a href="/">The hooks</a><a href="/about">How tickets work</a></nav>
</header>
<main>
', $body, $note, '
</main>
<footer class="foot">
  <span>The Cloakroom · no ticket, no coat</span>
  <span>Items left for more than thirty days are sold for the benefit of the attendant</span>
</footer>
</body>
</html>
';
    exit;
}
