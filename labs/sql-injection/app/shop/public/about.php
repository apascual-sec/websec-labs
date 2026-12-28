<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
boot();

$team = [
    ['Rafael Okafor', 'Store manager', 'Runs the shop and signs off every product we list.', '#FFD84D'],
    ['Mireia Sants', 'Customer support', 'Answers hello@thockwell.test, usually within a day.', '#FF8FB1'],
    ['Jonas Keller', 'Packing', 'Packs your order and adds the sticker.', '#86E3B5'],
    ['Dee Whitlock', 'Packing', 'Checks every switch pack by weight before it ships.', '#B9A5FF'],
];

page_open('About and contact');
?>
<section class="narrow">
  <h1>Four people and a lot of keyboards</h1>
  <p class="lead">Thockwell started in 2021 as a spreadsheet of group buys shared between friends. It is now a small shop with a warehouse the size of a garage and opinions about stabilisers.</p>
  <p>We only list things we would put on our own desks. That keeps the catalogue short, which is the point: you should be able to choose a set of switches without reading forty forum threads first.</p>

  <h2>The team</h2>
  <ul class="team">
<?php foreach ($team as [$name, $role, $line, $colour]): ?>
    <li><span class="avatar" style="background:<?= $colour ?>"><?= $name[0] ?></span><div><b><?= $name ?></b><span><?= $role ?></span><p><?= $line ?></p></div></li>
<?php endforeach; ?>
  </ul>

  <h2>Contact</h2>
  <dl class="specs">
    <dt>Orders and returns</dt><dd>hello@thockwell.test</dd>
    <dt>Resellers</dt><dd><a href="<?= h(config()['trade_url']) ?>/">Thockwell Trade portal</a></dd>
    <dt>Warehouse pickup</dt><dd>Weekdays, 10:00 to 17:00. Check availability on the product page first.</dd>
  </dl>
</section>
<?php page_close();
