<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
boot();

$ref      = $_GET['ref'] ?? '';
$ref      = is_string($ref) ? $ref : '';
$shipment = null;
$clean    = '';

if ($ref !== '') {
    // Storefront Shield: references never contain blanks, and SQL words have no business here.
    if (preg_match('/\s/', $ref)) {
        http_response_code(403);
        page_open('Request blocked');
        echo '<section class="notice-page"><div class="big-key">403</div><h1>Request blocked</h1>'
           . '<p>Storefront Shield stopped this request because the tracking reference does not look like one. '
           . 'References look like <b>TW-10482</b>.</p><p><a class="btn" href="/track">Back to order tracking</a></p></section>';
        page_close();
        exit;
    }
    $clean = str_ireplace(['union', 'select', 'and', 'or'], '', $ref);

    $found = db('shipping')->query("SELECT ref, status, carrier, eta FROM shipments WHERE ref = '$clean'");
    if ($found === false) {
        fail();
    }
    $shipment = $found->fetch_assoc();
}

page_open('Track an order');
?>
<section class="narrow">
  <h1>Track an order</h1>
  <p class="lead">Enter the reference from your confirmation email. It starts with TW.</p>
  <form class="inline-form" method="get" action="/track">
    <label class="sr" for="ref">Order reference</label>
    <input id="ref" name="ref" value="<?= h($ref) ?>" placeholder="TW-10482" autocomplete="off">
    <button class="btn">Track</button>
  </form>

<?php if ($ref !== '' && $shipment): ?>
  <div class="parcel">
    <h2><?= h($shipment['ref']) ?></h2>
    <dl class="specs">
      <dt>Status</dt><dd><?= h($shipment['status']) ?></dd>
      <dt>Carrier</dt><dd><?= h($shipment['carrier']) ?></dd>
      <dt>Estimate</dt><dd><?= h($shipment['eta']) ?></dd>
    </dl>
  </div>
<?php elseif ($ref !== ''): ?>
  <p class="flash flash-warn">No parcel found for <b><?= h($clean) ?></b>. References are on the first line of the confirmation email.</p>
<?php endif; ?>
</section>
<?php page_close();
