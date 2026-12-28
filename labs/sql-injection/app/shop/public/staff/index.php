<?php
require __DIR__ . '/../../lib/bootstrap.php';
require __DIR__ . '/../../lib/layout.php';
boot();

$me = staff();
if (!$me) {
    redirect('/staff/login');
}

$db      = db('staff');
$team    = $db->query('SELECT username, name, role FROM staff ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$audience = $me['role'] === 'manager' ? "'everyone','manager'" : "'everyone'";
$notices = $db->query("SELECT audience, title, body FROM notices WHERE audience IN ($audience) ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$queue   = [['TW-10482', 'Baritone 75 gasket kit, Butter linear x2', 'Packed'], ['TW-10479', 'Tenor TKL aluminium', 'Waiting for courier'], ['TW-10451', 'Rosewater, Coiled aviator cable', 'To pack']];

page_open('Back office');
?>
<section class="narrow">
  <p class="band">Back office</p>
  <h1>Hello, <?= h($me['name']) ?></h1>
  <p class="lead">Signed in as <b><?= h($me['username']) ?></b>, role <span class="tag"><?= h($me['role']) ?></span>.</p>

  <h2>Notice board</h2>
<?php foreach ($notices as $notice): ?>
  <article class="notice<?= $notice['audience'] === 'manager' ? ' notice-private' : '' ?>">
    <h3><?= h($notice['title']) ?><?= $notice['audience'] === 'manager' ? ' <span class="tag">managers</span>' : '' ?></h3>
    <p><?= h($notice['body']) ?></p>
  </article>
<?php endforeach; ?>
<?php if ($me['role'] !== 'manager'): ?>
  <p class="fine">Some notices are for managers only and are not shown to your role.</p>
<?php endif; ?>

  <h2>Packing queue</h2>
  <table class="lines">
    <thead><tr><th>Order</th><th>Items</th><th>State</th></tr></thead>
    <tbody>
<?php foreach ($queue as [$ref, $items, $state]): ?>
      <tr><td><?= $ref ?></td><td><?= $items ?></td><td><?= $state ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>

  <h2>Team</h2>
  <table class="lines">
    <thead><tr><th>Name</th><th>Username</th><th>Role</th></tr></thead>
    <tbody>
<?php foreach ($team as $person): ?>
      <tr><td><?= h($person['name']) ?></td><td><?= h($person['username']) ?></td><td><?= h($person['role']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  <form method="post" action="/staff/logout"><button class="btn btn-plain">Sign out</button></form>
</section>
<?php page_close();
