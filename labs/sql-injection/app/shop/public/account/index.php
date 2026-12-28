<?php
require __DIR__ . '/../../lib/bootstrap.php';
require __DIR__ . '/../../lib/layout.php';
boot();

$me = customer();
if (!$me) {
    redirect('/account/login');
}

page_open('Your account');
?>
<section class="narrow">
  <h1>Hello, <?= h($me['username']) ?></h1>
  <dl class="specs">
    <dt>Email</dt><dd><?= h($me['email']) ?></dd>
    <dt>Tier</dt><dd><span class="tag"><?= h($me['tier']) ?></span></dd>
    <dt>Member since</dt><dd><?= h(date('j F Y', strtotime($me['created_at']))) ?></dd>
  </dl>
  <ul class="menu">
    <li><a href="/account/orders"><b>My orders</b><span>Everything you have ordered, newest first.</span></a></li>
    <li><a href="/account/insider"><b>Insider drops</b><span>Early access for Insider members.</span></a></li>
    <li><a href="/track"><b>Track a parcel</b><span>Follow an order with its reference.</span></a></li>
  </ul>
  <form method="post" action="/account/logout"><button class="btn btn-plain">Sign out</button></form>
</section>
<?php page_close();
