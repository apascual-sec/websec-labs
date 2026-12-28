<?php
require __DIR__ . '/../../lib/bootstrap.php';
require __DIR__ . '/../../lib/layout.php';
boot();

$sources  = ['friend' => 'A friend', 'search' => 'A search engine', 'social' => 'Social media', 'other' => 'Somewhere else'];
$error    = null;
$username = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $email    = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $heard    = is_string($_POST['heard'] ?? null) ? $_POST['heard'] : 'other';   // comes from the <select> below

    $db = db('accounts');
    if (mb_strlen($username) < 3 || mb_strlen($username) > 150) {
        $error = 'Choose a username between 3 and 150 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'That email address does not look right.';
    } elseif (strlen($password) < 6) {
        $error = 'Use a password of at least 6 characters.';
    } else {
        $taken = $db->prepare('SELECT id FROM customers WHERE username = ?');
        $taken->bind_param('s', $username);
        $taken->execute();
        if ($taken->get_result()->num_rows > 0) {
            $error = 'That username is taken. Try another one.';
        }
    }

    if ($error === null) {
        $u    = $db->real_escape_string($username);
        $e    = $db->real_escape_string($email);
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $ok   = $db->query(
            "INSERT INTO customers (username, email, password, heard_from, tier)
             VALUES ('$u', '$e', '$hash', '$heard', 'standard')"
        );
        if ($ok) {
            // keep the handle directory in step, so the availability check stays truthful
            $dir = db('members_w')->prepare('INSERT IGNORE INTO members (username, email) VALUES (?, ?)');
            $dir->bind_param('ss', $username, $email);
            $dir->execute();
            flash('Account created. Sign in to continue.');
            redirect('/account/login');
        }
        $error = 'We could not create your account. Check the form and try again.';
    }
}

page_open('Create an account');
?>
<section class="form-card">
  <h1>Create an account</h1>
  <p class="lead">Track orders, keep your addresses, and join the list for Insider drops.</p>
<?php if ($error !== null): ?>
  <p class="flash flash-warn" role="alert"><?= h($error) ?></p>
<?php endif; ?>
  <form method="post" action="/account/register">
    <label for="username">Username</label>
    <input id="username" name="username" value="<?= h($username) ?>" autocomplete="username" required>
    <p class="field-note" id="handle-note" role="status"></p>

    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="<?= h($email) ?>" autocomplete="email" required>

    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="new-password" required>

    <label for="heard">How did you hear about us?</label>
    <select id="heard" name="heard">
<?php foreach ($sources as $value => $label): ?>
      <option value="<?= $value ?>"><?= $label ?></option>
<?php endforeach; ?>
    </select>

    <button class="btn">Create account</button>
  </form>
  <p class="fine">Already have one? <a href="/account/login">Sign in</a>.</p>
</section>
<script>
const field = document.getElementById('username');
const note  = document.getElementById('handle-note');
let timer;
field.addEventListener('input', () => {
  clearTimeout(timer);
  const value = field.value.trim();
  if (value.length < 3) { note.textContent = ''; return; }
  timer = setTimeout(async () => {
    try {
      const reply = await fetch('/api/handle?u=' + encodeURIComponent(value));
      const data  = await reply.json();
      note.textContent = data.error ? '' : (data.available ? '“' + value + '” is free.' : '“' + value + '” is taken.');
      note.className = 'field-note ' + (data.available ? 'ok' : 'no');
    } catch (e) { note.textContent = ''; }
  }, 250);
});
</script>
<?php page_close();
