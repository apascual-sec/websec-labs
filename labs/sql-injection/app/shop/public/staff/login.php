<?php
require __DIR__ . '/../../lib/bootstrap.php';
require __DIR__ . '/../../lib/layout.php';
boot();

if (staff()) {
    redirect('/staff/');
}

$error = null;
$user  = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $found = db('staff')->query(
        "SELECT id, username, name, role FROM staff WHERE username = '$user' AND password = '" . md5($pass) . "'"
    );
    if ($found === false) {
        fail();
    }
    if ($row = $found->fetch_assoc()) {
        session_regenerate_id(true);
        $_SESSION['staff'] = $row;
        redirect('/staff/');
    }
    $error = 'Wrong username or password.';
}

page_open('Staff sign-in');
?>
<section class="form-card form-card-staff">
  <p class="band">Back office</p>
  <h1>Staff sign-in</h1>
  <p class="lead">For Thockwell employees. Customers sign in <a href="/account/login">here</a>.</p>
<?php if ($error !== null): ?>
  <p class="flash flash-warn" role="alert"><?= h($error) ?></p>
<?php endif; ?>
  <form method="post" action="/staff/login">
    <label for="username">Username</label>
    <input id="username" name="username" value="<?= h($user) ?>" autocomplete="off" required>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="off" required>
    <button class="btn">Sign in</button>
  </form>
</section>
<?php page_close();
