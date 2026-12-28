<?php
/** Cairn Mountain Club: the front page and the page about the site. The sections are separate programs. */
declare(strict_types=1);

require '/srv/app/lib/layout.php';

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/') {
    ob_start(); ?>
<section class="hero">
  <p class="kicker">Open to all weathers</p>
  <h1>Twelve ways up, and one way to read about them.</h1>
  <p class="lead">Trails, huts, maps and photographs from ninety-odd years of walking the same hills. Every part of this site shows you a file. Each part chooses it a little differently.</p>
</section>
<ol class="sections">
  <?php $number = 0; foreach (SECTIONS as $slug => [$title, , $what]): $number++; ?>
  <li><a href="/<?= $slug ?>"><span class="no"><?= sprintf('%02d', $number) ?></span><strong><?= h($title) ?></strong><span class="what"><?= h($what) ?></span></a></li>
  <?php endforeach; ?>
</ol>
<?php
    cairn_page('The club', (string) ob_get_clean());
}

if ($path === '/about') {
    ob_start(); ?>
<section class="sheet prose">
  <p class="kicker">About this site</p>
  <h1>How it is built</h1>
  <p>The site is a web server in front of twelve small PHP programs, one per section. Each program runs under its own system account, in its own folder, <code><?= CAIRN_HOME ?>/&lt;section&gt;/</code>, and shows you a file that you choose with a parameter in the address.</p>
  <p>Every section keeps a key. The first five keep it in <code>secret.txt</code>, in their folder. The newsletter keeps it in its <code>config.php</code>. The last six keep it in a file whose name is different in every copy of this site, <code>key-….txt</code>: to read it you have to list the folder, and to list a folder you have to run a command.</p>
  <table>
    <tr><th>Web server's log</th><td><code>/var/log/cairn/access.log</code>, one line per request, in the usual combined format</td></tr>
    <tr><th>Sessions</th><td>files, in <code>/var/lib/cairn/sessions/sess_&lt;id&gt;</code></td></tr>
    <tr><th>Uploads</th><td><code>uploads/</code>, inside the folder of the section that took them</td></tr>
    <tr><th>PHP</th><td>8.3. Remote includes are switched on for two sections only: Seasons and Partner noticeboards</td></tr>
    <tr><th>Exploit server</th><td><code><?= h(cfg('exploit_url')) ?></code>: a web server of your own. It serves what you store and logs what it receives</td></tr>
  </table>
  <p>A command you run in one section runs as that section's account: it can read that section's key and nobody else's.</p>
</section>
<?php
    cairn_page('About this site', (string) ob_get_clean());
}

cairn_page('Not found', '<section class="sheet"><p class="kicker">404</p><h1>Off the map</h1><p>There is no page here. <a href="/">Back to the club</a>.</p></section>', 404);
