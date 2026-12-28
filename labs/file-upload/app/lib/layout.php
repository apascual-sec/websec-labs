<?php
/**
 * Stopbath film lab: what every page of the site shares. The front page is served by the web
 * server; each tray is a small program of its own (services/site.php) that loads this file for
 * the look of the page.
 */
declare(strict_types=1);

const SB_HOME = '/srv/stopbath';

// slug => title, port of its program, the line on the front page, what its form asks for,
//         folders under files/ where nothing is ever run, and where its key is.
const TRAYS = [
    'counter'   => ['title' => 'Front counter', 'port' => 8282, 'what' => 'Drop off a picture for printing. The form checks it before it leaves your hands.', 'field' => 'Picture to print', 'accept' => 'image/*', 'still' => [], 'key' => 'hidden'],
    'proofs'    => ['title' => 'Proof sheets', 'port' => 8283, 'what' => 'Send a proof for the lab to mark up. Pictures only: the lab reads the kind of file on the envelope.', 'field' => 'Proof', 'accept' => 'image/*', 'still' => [], 'key' => 'hidden'],
    'prints'    => ['title' => 'Print orders', 'port' => 8284, 'what' => 'Any file you want printed, except the kinds on the lab\'s list of things it does not touch.', 'field' => 'File to print', 'accept' => '', 'still' => [], 'key' => 'hidden'],
    'negatives' => ['title' => 'Negatives', 'port' => 8285, 'what' => 'Scanned negatives. The name of the file has to say it is a picture.', 'field' => 'Scanned negative', 'accept' => 'image/*', 'still' => [], 'key' => 'hidden'],
    'scans'     => ['title' => 'Flatbed scans', 'port' => 8286, 'what' => 'The lab does not trust names. It opens the file and looks at how it starts.', 'field' => 'Scan', 'accept' => 'image/*', 'still' => [], 'key' => 'hidden'],
    'retouch'   => ['title' => 'Retouching', 'port' => 8287, 'what' => 'Files for the retoucher. Anything that looks like a program has that part of its name taken off.', 'field' => 'File to retouch', 'accept' => '', 'still' => [], 'key' => 'hidden'],
    'albums'    => ['title' => 'Album inbox', 'port' => 8288, 'what' => 'Send anything for your album and say what to call it. The inbox is a folder nothing is ever run from.', 'field' => 'File for the album', 'accept' => '', 'still' => ['inbox'], 'key' => 'hidden'],
    'drying'    => ['title' => 'Drying line', 'port' => 8289, 'what' => 'Everything is hung up first and looked at second. What is not a picture comes down again.', 'field' => 'Print to hang up', 'accept' => 'image/*', 'still' => [], 'key' => 'hidden'],
    'contact'   => ['title' => 'Contact sheets', 'port' => 8290, 'what' => 'A zip of pictures, unpacked into a folder of its own. Nothing is ever run from the sheets.', 'field' => 'Zip of pictures', 'accept' => '.zip', 'still' => ['sheets'], 'key' => 'hidden'],
    'frames'    => ['title' => 'Frames', 'port' => 8291, 'what' => 'Bring your own frame as an SVG drawing. The lab reads its title and size to label it on the shelf.', 'field' => 'Frame (SVG)', 'accept' => '.svg', 'still' => [], 'key' => 'file'],
    'labels'    => ['title' => 'Labels', 'port' => 8292, 'what' => 'The careful desk: the name and the first bytes are both checked, and every print gets a label with its checksum.', 'field' => 'Print to label', 'accept' => 'image/*', 'still' => ['prints'], 'key' => 'hidden'],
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
function sb_page(string $title, string $body, int $status = 200, string $slug = ''): never
{
    http_response_code($status);
    $note = '';
    if (isset(TRAYS[$slug])) {
        $where = TRAYS[$slug]['key'] === 'file'
            ? 'Its key is in <code>secret.txt</code>, in that folder.'
            : 'Its key is in that folder, in a file whose name you cannot guess: <code>key-….txt</code>.';
        $note = '<p class="labnote"><strong>Lab note.</strong> This tray is a program of its own, running in <code>' . SB_HOME . '/' . $slug . '/</code>. What it keeps goes under <code>files/</code> there, served at <code>/' . $slug . '/files/</code>. ' . $where . '</p>';
    }
    echo '<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>', h($title), ' · Stopbath</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="lab" href="/">Stopbath<small>film lab · same-day prints since 1974</small></a>
  <nav><a href="/">Trays</a><a href="/about">How the lab works</a></nav>
</header>
<main>
', $body, $note, '
</main>
<footer class="foot">
  <span>Stopbath · please knock before opening the darkroom door</span>
  <span>Develop · stop · fix · wash · dry</span>
</footer>
</body>
</html>
';
    exit;
}
