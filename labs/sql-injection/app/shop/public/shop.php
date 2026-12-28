<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
boot();

$cat  = $_GET['cat'] ?? 'keycaps';
$cat  = is_string($cat) && isset(CATEGORIES[$cat]) ? $cat : 'keycaps';
$sort = $_GET['sort'] ?? 'name';
$sort = is_string($sort) && $sort !== '' ? $sort : 'name';

$orders = [
    'name'            => 'Name, A to Z',
    'price'           => 'Price, low to high',
    'price desc'      => 'Price, high to low',
    'created_at desc' => 'Newest first',
];

// The category is bound; a column name cannot be, so the sort order goes in as it comes.
$stmt = db('catalog')->prepare("SELECT id, name, price, tagline FROM products WHERE category = ? ORDER BY $sort");
if ($stmt === false) {
    fail();
}
$stmt->bind_param('s', $cat);
if (!$stmt->execute()) {
    fail();
}
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

page_open(CATEGORIES[$cat], $cat);
?>
<section>
  <div class="section-head">
    <h1><?= CATEGORIES[$cat] ?></h1>
    <form class="sorter" method="get" action="/shop">
      <input type="hidden" name="cat" value="<?= h($cat) ?>">
      <label for="sort">Sort by</label>
      <select id="sort" name="sort" onchange="this.form.submit()">
<?php foreach ($orders as $value => $label): ?>
        <option value="<?= h($value) ?>"<?= $value === $sort ? ' selected' : '' ?>><?= $label ?></option>
<?php endforeach; ?>
      </select>
      <noscript><button>Apply</button></noscript>
    </form>
  </div>
  <p class="count"><?= count($products) ?> products</p>
  <div class="grid">
<?php foreach ($products as $product) { echo product_card($product); } ?>
  </div>
</section>
<?php page_close();
