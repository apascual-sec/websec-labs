<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
boot();

$q       = $_GET['q'] ?? '';
$q       = is_string($q) ? $q : '';
$results = [];

if ($q !== '') {
    $found = db('search')->query("SELECT id, name, price, tagline FROM products WHERE name LIKE '%$q%'");
    if ($found === false) {
        fail();
    }
    $results = $found->fetch_all(MYSQLI_ASSOC);
}

page_open('Search', 'search');
?>
<section>
  <div class="section-head"><h1>Search</h1></div>
<?php if ($q === ''): ?>
  <p class="lead">Type a product name in the box above. Try <a href="/search?q=tactile">tactile</a>, <a href="/search?q=kit">kit</a> or <a href="/search?q=65">65</a>.</p>
<?php elseif (!$results): ?>
  <p class="lead">Nothing matches <b><?= h($q) ?></b>. Check the spelling, or browse the <a href="/shop?cat=keycaps">keycaps</a>.</p>
<?php else: ?>
  <p class="count"><?= count($results) ?> <?= count($results) === 1 ? 'result' : 'results' ?> for <b><?= h($q) ?></b></p>
  <div class="grid">
<?php foreach ($results as $row) { echo product_card($row); } ?>
  </div>
<?php endif; ?>
</section>
<?php page_close();
