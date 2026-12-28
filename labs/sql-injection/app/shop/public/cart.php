<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
boot();

$cart = $_SESSION['cart'] ?? [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $add    = (int) ($_POST['add'] ?? 0);
    $remove = (int) ($_POST['remove'] ?? 0);
    if ($add && core_product($add)) {
        $cart[$add] = min(9, ($cart[$add] ?? 0) + 1);
        flash(core_product($add)['name'] . ' added to your cart.');
    }
    unset($cart[$remove]);
    $_SESSION['cart'] = $cart;
    redirect('/cart');
}

$total = 0.0;
page_open('Cart');
?>
<section class="narrow">
  <h1>Your cart</h1>
<?php if (!$cart): ?>
  <p class="lead">Your cart is empty. The <a href="/shop?cat=keycaps">keycaps</a> are a good place to start.</p>
<?php else: ?>
  <table class="lines">
    <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th><span class="sr">Remove</span></th></tr></thead>
    <tbody>
<?php foreach ($cart as $id => $qty): $p = core_product((int) $id); if (!$p) { continue; } $total += $p['price'] * $qty; ?>
      <tr>
        <td><a href="/product?id=<?= (int) $id ?>"><?= h($p['name']) ?></a></td>
        <td><?= (int) $qty ?></td>
        <td><?= money($p['price'] * $qty) ?></td>
        <td><form method="post" action="/cart"><input type="hidden" name="remove" value="<?= (int) $id ?>"><button class="link">Remove</button></form></td>
      </tr>
<?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="2">Total</th><th colspan="2"><?= money($total) ?></th></tr></tfoot>
  </table>
  <p class="flash flash-warn">Checkout is switched off: Thockwell is a training shop and takes no orders.</p>
<?php endif; ?>
</section>
<?php page_close();
