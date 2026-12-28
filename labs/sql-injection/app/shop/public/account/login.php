<?php
require __DIR__ . '/../../lib/bootstrap.php';
require __DIR__ . '/../../lib/layout.php';
boot();

if (customer()) {
    redirect('/account/');
}

$error    = null;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $find = db('accounts')->prepare('SELECT id, username, email, password, tier, created_at FROM customers WHERE username = ?');
    $find->bind_param('s', $username);
    $find->execute();
    $row = $find->get_result()->fetch_assoc();

    if ($row && password_verify($password, $row['password'])) {
        session_regenerate_id(true);
        unset($row['password']);
        $_SESSION['customer'] = $row;
        redirect('/account/');
    }
    $error = 'Wrong username or password.';
}

page_open('Sign in');
?>
<section class="form-card">
  <h1>Sign in</h1>
<?php if ($error !== null): ?>
  <p class="flash flash-warn" role="alert"><?= h($error) ?></p>
<?php endif; ?>
  <form method="post" action="/account/login">
    <label for="username">Username</label>
    <input id="username" name="username" value="<?= h($username) ?>" autocomplete="username" required>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <button class="btn">Sign in</button>
  </form>
  <p class="fine">New here? <a href="/account/register">Create an account</a>.</p>
</section>
<?php page_close();
