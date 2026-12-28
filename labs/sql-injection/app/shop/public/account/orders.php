<?php
require __DIR__ . '/../../lib/bootstrap.php';
require __DIR__ . '/../../lib/layout.php';
boot();

$me = customer();
if (!$me) {
    redirect('/account/login');
}

// The username was validated when the account was created; it comes straight from our own records.
$name   = $me['username'];
$orders = db('orders')->query("SELECT ref, total, status, placed_on FROM orders WHERE customer = '$name' ORDER BY placed_on DESC");
if ($orders === false) {
    fail();
}
$orders = $orders->fetch_all(MYSQLI_ASSOC);

page_open('My orders');
?>
<section class="narrow">
  <nav class="crumbs"><a href="/account/">Your account</a> / My orders</nav>
  <h1>My orders</h1>
<?php if (!$orders): ?>
  <p class="lead">You have not ordered anything yet. When you do, it shows up here with its tracking reference.</p>
<?php else: ?>
  <table class="lines">
    <thead><tr><th>Reference</th><th>Placed on</th><th>Status</th><th>Total</th></tr></thead>
    <tbody>
<?php foreach ($orders as $order): ?>
      <tr><td><?= h($order['ref']) ?></td><td><?= h($order['placed_on']) ?></td><td><?= h($order['status']) ?></td><td><?= money($order['total']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</section>
<?php page_close();
