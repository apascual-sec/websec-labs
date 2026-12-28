<h1><?= h($name) ?></h1>
<p class="lede">Staff only.</p>
<form method="post" action="<?= h($action) ?>" class="stack narrow">
  <label for="username">Name</label>
  <input id="username" name="username" required>
  <label for="password">Password</label>
  <input id="password" name="password" type="password" required>
  <button class="btn">Open</button>
</form>
