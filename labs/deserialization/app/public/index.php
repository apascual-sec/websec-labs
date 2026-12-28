<?php
/** The Cloakroom: the front page and the page about tickets. The hooks are separate programs. */
declare(strict_types=1);

require '/srv/app/lib/layout.php';

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/') {
    ob_start(); ?>
<section class="hero">
  <p class="kicker">Open until the last curtain</p>
  <h1>Ten hooks, and a ticket for each.</h1>
  <p class="lead">You hand over a coat and get a ticket. You hand over the ticket and get whatever the ticket says. The attendant does not remember you: everything she knows is written on the ticket.</p>
</section>
<ol class="hooks">
  <?php foreach (HOOKS as $slug => $hook): [$number, $name] = explode(' · ', $hook['title']); ?>
  <li><a href="/<?= $slug ?>"><span class="no"><?= h($number) ?></span><strong><?= h($name) ?></strong><span class="what"><?= h($hook['what']) ?></span></a></li>
  <?php endforeach; ?>
</ol>
<?php
    ck_page('The hooks', (string) ob_get_clean());
}

if ($path === '/about') {
    ob_start(); ?>
<section class="sheet prose">
  <p class="kicker">How tickets work</p>
  <h1>Everything is on the ticket</h1>
  <p>A ticket is a PHP object, written down with <code>serialize()</code> and wrapped in base64 so that it fits on a line. When you hand it in, the hook unwraps it and calls <code>unserialize()</code>: whatever the ticket describes is built again, exactly as written.</p>
  <table>
    <tr><th>Reading one</th><td><code>echo TICKET | base64 -d</code> gives something like <code>O:6:"Ticket":2:{s:5:"owner";s:5:"guest";s:4:"coat";s:11:"grey duffel";}</code>: an object of class Ticket with two properties, each a name and a value.</td></tr>
    <tr><th>The letters</th><td><code>s:5:"guest"</code> a string and its length in bytes · <code>i:7</code> an integer · <code>b:1</code> true · <code>N</code> nothing · <code>a:2:{…}</code> an array · <code>O:4:"Name":1:{…}</code> an object · <code>R:2</code> the same thing as the second value written so far</td></tr>
    <tr><th>Handing one in</th><td><code>/&lt;hook&gt;?ticket=…</code> The page of every hook gives you a fresh ticket and shows the code that reads it.</td></tr>
    <tr><th>The hooks</th><td>Ten small PHP programs, one per hook, each under its own system account in <code><?= CK_HOME ?>/&lt;hook&gt;/</code>. A hook knows its own classes and no others.</td></tr>
    <tr><th>Keys</th><td>Five hooks hand over their key themselves, or keep it in <code>secret.txt</code>. The other five keep it in a file whose name is different in every copy of this cloakroom, <code>key-….txt</code>: you have to run a command to find it.</td></tr>
  </table>
  <p>A command you run in one hook runs as that hook's account: it can read that hook's key and nobody else's.</p>
</section>
<?php
    ck_page('How tickets work', (string) ob_get_clean());
}

ck_page('Not found', '<section class="sheet"><p class="kicker">404</p><h1>No such hook</h1><p><a href="/">Back to the hooks</a>.</p></section>', 404);
