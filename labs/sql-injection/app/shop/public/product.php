<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
boot();

$id      = $_GET['id'] ?? '';
$product = is_string($id) ? core_product((int) $id) : null;
if ($product === null) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Stock badge. Inventory lives in its own database, kept in step with the warehouse.
$stock      = null;
$stockError = null;
$lookup     = db('stock')->query("SELECT stock, restock_eta FROM inventory WHERE product_id = $id");
if ($lookup === false) {
    $stockError = db('stock')->error;
} else {
    $stock = $lookup->fetch_assoc();
}

$more = array_slice(array_filter(core_products('name ASC'), fn ($p) => $p['category'] === $product['category'] && $p['id'] !== $product['id']), 0, 4);

page_open($product['name'], $product['category']);
?>
<nav class="crumbs"><a href="/">Shop</a> / <a href="/shop?cat=<?= h($product['category']) ?>"><?= CATEGORIES[$product['category']] ?></a> / <?= h($product['name']) ?></nav>
<section class="product">
  <div class="product-art"><?= product_art($product) ?></div>
  <div class="product-info">
    <h1><?= h($product['name']) ?></h1>
    <p class="lead"><?= h($product['tagline']) ?></p>
    <p class="product-price"><?= money($product['price']) ?> <span>VAT included</span></p>

<?php if ($stockError !== null): ?>
    <p class="stock stock-error">Stock lookup failed: <code><?= h($stockError) ?></code></p>
<?php elseif ($stock === null): ?>
    <p class="stock stock-unknown">We could not confirm stock for this item. Ask us before ordering.</p>
<?php elseif ((int) $stock['stock'] > 0): ?>
    <p class="stock stock-in">In stock. <?= (int) $stock['stock'] ?> ready to ship.</p>
<?php else: ?>
    <p class="stock stock-out">Sold out. Next batch expected <?= h($stock['restock_eta'] ?? 'soon') ?>.</p>
<?php endif; ?>

    <form class="buy" method="post" action="/cart">
      <input type="hidden" name="add" value="<?= (int) $product['id'] ?>">
      <button class="btn">Add to cart</button>
      <button class="btn btn-plain" type="button" id="pickup" data-sku="<?= h($product['sku']) ?>">Check store pickup</button>
    </form>
    <p class="pickup-result" id="pickup-result" role="status"></p>

    <p><?= h($product['description']) ?></p>
    <dl class="specs">
      <dt>SKU</dt><dd><?= h($product['sku']) ?></dd>
      <dt>Listed</dt><dd><?= h(date('j F Y', strtotime($product['created_at']))) ?></dd>
      <dt>Returns</dt><dd>30 days, unopened</dd>
    </dl>
  </div>
</section>

<?php if ($more): ?>
<section>
  <div class="section-head"><h2>More <?= strtolower(CATEGORIES[$product['category']]) ?></h2></div>
  <div class="grid">
<?php foreach ($more as $other) { echo product_card($other); } ?>
  </div>
</section>
<?php endif; ?>

<script>
document.getElementById('pickup').addEventListener('click', async function () {
  const out = document.getElementById('pickup-result');
  out.textContent = 'Asking the warehouse…';
  try {
    const reply = await fetch('/api/pickup', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({sku: this.dataset.sku})
    });
    const data = await reply.json();
    if (data.error) {
      out.textContent = 'The warehouse could not answer: ' + data.error;
    } else if (data.on_hand > 0) {
      out.textContent = 'Ready for pickup today: ' + data.on_hand + ' on shelf ' + data.bin + '.';
    } else {
      out.textContent = 'Not on the shelf right now. Home delivery is still available.';
    }
  } catch (e) {
    out.textContent = 'The warehouse did not answer. Try again in a moment.';
  }
});
</script>
<?php page_close();
