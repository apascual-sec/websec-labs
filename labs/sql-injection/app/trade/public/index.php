<?php
require __DIR__ . '/../lib/bootstrap.php';

$error = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $find     = db()->prepare('SELECT password FROM resellers WHERE email = ?');
    $find->bind_param('s', $email);
    $find->execute();
    $row = $find->get_result()->fetch_assoc();
    if ($row && password_verify($password, $row['password'])) {
        $error = 'Ordering is closed for stocktaking until 4 January. Price lists remain available below.';
    } else {
        $error = 'Unknown account or wrong password.';
    }
}

page_open('Reseller portal');
?>
<h1>Reseller portal</h1>
<p>Wholesale prices and ordering for shops that stock Thockwell products. Price lists are open to everyone; ordering needs a trade account.</p>

<div class="columns">
  <div class="box">
    <h2>Price lists</h2>
    <table class="data">
      <tr><th>Category</th><th>View</th><th>Download</th></tr>
<?php foreach (categories() as $category): ?>
      <tr>
        <td><?= h($category['name']) ?></td>
        <td><a href="/pricelist?cat=<?= (int) $category['id'] ?>">Open price list</a></td>
        <td><a href="/export?cat=<?= (int) $category['id'] ?>">CSV file</a></td>
      </tr>
<?php endforeach; ?>
    </table>
    <p class="small">Lists are updated on the first working day of each month.</p>
  </div>

  <div class="box">
    <h2>Trade account sign-in</h2>
<?php if ($error !== null): ?>
    <p class="msg error"><?= h($error) ?></p>
<?php endif; ?>
    <form method="post" action="/">
      <label for="email">Email address</label>
      <input type="text" id="email" name="email" value="<?= h($email) ?>">
      <label for="password">Password</label>
      <input type="password" id="password" name="password">
      <input type="submit" class="button" value="Sign in">
    </form>
    <p class="small">No account yet? Send your company details and VAT number to trade@thockwell.test.</p>
  </div>
</div>
<?php page_close();
