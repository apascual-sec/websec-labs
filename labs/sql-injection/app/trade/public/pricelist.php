<?php
require __DIR__ . '/../lib/bootstrap.php';

$cat = $_GET['cat'] ?? '1';
$cat = is_string($cat) && $cat !== '' ? $cat : '1';

$result = db()->query("SELECT sku, name, moq, unit_price FROM trade_prices WHERE category_id = $cat ORDER BY sku");
if ($result === false) {
    fail();
}
$rows = $result instanceof mysqli_result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$names = array_column(categories(), 'name', 'id');
$title = $names[(int) $cat] ?? 'Price list';

page_open($title . ' price list');
?>
<h1><?= h($title) ?>: trade price list</h1>
<p id="tabs">
<?php foreach ($names as $id => $name): ?>
  <a href="/pricelist?cat=<?= (int) $id ?>"<?= (int) $id === (int) $cat ? ' class="on"' : '' ?>><?= h($name) ?></a>
<?php endforeach; ?>
</p>

<table class="data wide">
  <tr><th>SKU</th><th>Product</th><th>Minimum order</th><th>Unit price (EUR)</th></tr>
<?php foreach ($rows as $row): ?>
  <tr><td><?= h($row['sku']) ?></td><td><?= h($row['name']) ?></td><td><?= h($row['moq']) ?></td><td><?= h($row['unit_price']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?>
  <tr><td colspan="4">No products in this price list.</td></tr>
<?php endif; ?>
</table>
<p><a class="button" href="/export?cat=<?= (int) $cat ?>">Download this list as CSV</a></p>
<?php page_close();
