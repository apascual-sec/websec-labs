<?php
/** Stopbath film lab: the front page and the page about the lab. The trays are separate programs. */
declare(strict_types=1);

require '/srv/app/lib/layout.php';

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/') {
    ob_start(); ?>
<section class="hero">
  <p class="kicker">Open late · red light on</p>
  <h1>Eleven trays. Every one takes your file.</h1>
  <p class="lead">Drop off prints, negatives, scans and frames. Each tray has its own idea of what a picture is, and checks it its own way before the file goes on the line.</p>
</section>
<ol class="trays">
  <?php $number = 0; foreach (TRAYS as $slug => $tray): $number++; ?>
  <li><a href="/<?= $slug ?>"><span class="no"><?= sprintf('%02d', $number) ?></span><strong><?= h($tray['title']) ?></strong><span class="what"><?= h($tray['what']) ?></span></a></li>
  <?php endforeach; ?>
</ol>
<?php
    sb_page('Trays', (string) ob_get_clean());
}

if ($path === '/about') {
    ob_start(); ?>
<section class="sheet prose">
  <p class="kicker">How the lab works</p>
  <h1>Behind the counter</h1>
  <p>The site is a web server in front of eleven small PHP programs, one per tray. Each program runs under its own system account, in its own folder, <code><?= SB_HOME ?>/&lt;tray&gt;/</code>. What a tray accepts is kept under <code>files/</code> in that folder and served at <code>/&lt;tray&gt;/files/&lt;name&gt;</code>.</p>
  <table>
    <tr><th>What is run</th><td>A kept file whose name ends in <code>.php</code>, <code>.phtml</code> or <code>.phar</code> is run as PHP when you ask for it. It is the rule a stock Debian web server uses, capitals and all: <code>.PHP</code> is not on it.</td></tr>
    <tr><th>What is sent</th><td>Every other file is sent as it is, with the type its extension says.</td></tr>
    <tr><th>Still folders</th><td>Nothing is ever run from <code>files/inbox/</code> (Album inbox), <code>files/sheets/</code> (Contact sheets) or <code>files/prints/</code> (Labels), whatever it is called.</td></tr>
    <tr><th>Sizes</th><td>256 KB per file. Each tray keeps its forty newest files.</td></tr>
    <tr><th>Keys</th><td>Ten trays keep their key in a file whose name is different in every copy of this lab, <code>key-….txt</code>, in the tray's folder: you have to run a command to find it. Frames keeps its key in <code>secret.txt</code>.</td></tr>
  </table>
  <p>A command you run in one tray runs as that tray's account: it can read that tray's key and nobody else's.</p>
</section>
<?php
    sb_page('How the lab works', (string) ob_get_clean());
}

sb_page('Not found', '<section class="sheet"><p class="kicker">404</p><h1>Nothing developed here</h1><p><a href="/">Back to the trays</a>.</p></section>', 404);
