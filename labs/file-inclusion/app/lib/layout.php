<?php
/**
 * Cairn Mountain Club: what every page of the site shares. The home page is served by the web
 * server; each section is a small program of its own (services/site.php) that loads this file
 * for the look of the page.
 */
declare(strict_types=1);

const CAIRN_HOME = '/srv/cairn';

// slug => [title, port of its program, what it is, where its key is]
const SECTIONS = [
    'guide'     => ['Trail guide', 8262, 'One page per trail, written by the people who walk them.', 'file'],
    'maps'      => ['Map sheets', 8263, 'Hand-drawn sheets of the valley, one per square.', 'file'],
    'lang'      => ['Welcome', 8264, 'A word of welcome, in the languages of the valley.', 'file'],
    'huts'      => ['Mountain huts', 8265, 'The four huts the club looks after, and how to find the key.', 'file'],
    'gear'      => ['Gear lists', 8266, 'What to carry, season by season.', 'file'],
    'news'      => ['Newsletter', 8267, 'The club newsletter, issue by issue.', 'config'],
    'stats'     => ['Visitor statistics', 8268, 'Who reads this site, counted every night from the web server\'s log.', 'hidden'],
    'badges'    => ['Badges', 8269, 'Tell us your trail name and see the badges you can earn.', 'hidden'],
    'photos'    => ['Summit photos', 8270, 'Albums from the tops, and a place to add your own picture.', 'hidden'],
    'themes'    => ['Seasons', 8271, 'The site wears a different coat every season. Try them on.', 'hidden'],
    'notices'   => ['Partner noticeboards', 8272, 'Notices from the clubs across the pass, read from their own sites.', 'hidden'],
    'postcards' => ['Postcards', 8273, 'Put your picture on a postcard and send it home.', 'hidden'],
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
function cairn_page(string $title, string $body, int $status = 200, string $slug = ''): never
{
    http_response_code($status);
    $note = '';
    if (isset(SECTIONS[$slug])) {
        $where = match (SECTIONS[$slug][3]) {
            'file'   => 'Its key is in <code>secret.txt</code>, in that folder.',
            'config' => 'Its key is in <code>config.php</code>, in that folder.',
            default  => 'Its key is in that folder too, in a file whose name you cannot guess: <code>key-….txt</code>.',
        };
        $note = '<p class="labnote"><strong>Lab note.</strong> This section is a program of its own, running in <code>' . CAIRN_HOME . '/' . $slug . '/</code>. ' . $where . '</p>';
    }
    echo '<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>', h($title), ' · Cairn Mountain Club</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="club" href="/"><svg viewBox="0 0 32 32" aria-hidden="true"><ellipse cx="16" cy="25" rx="11" ry="4.5"/><ellipse cx="16" cy="16.5" rx="7.5" ry="3.6"/><ellipse cx="16" cy="9.5" rx="4.6" ry="2.8"/></svg><span>Cairn<small>Mountain Club · est. 1928</small></span></a>
  <nav><a href="/">The club</a><a href="/guide">Trails</a><a href="/huts">Huts</a><a href="/photos">Photos</a><a href="/about">About this site</a></nav>
</header>
<main>
', $body, $note, '
</main>
<footer class="foot">
  <span>Cairn Mountain Club · leave the gate as you found it</span>
  <span>Built by volunteers, on wet Sundays</span>
</footer>
</body>
</html>
';
    exit;
}
