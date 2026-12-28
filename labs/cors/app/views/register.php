<section class="card form">
  <h1>Create an account</h1>
  <?php if ($problem !== ''): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/register">
    <label for="username">Name <small>3 to 20 letters, digits or underscores</small></label>
    <input id="username" name="username" autocomplete="username" required>
    <label for="display">Company or your own name <small>optional</small></label>
    <input id="display" name="display" maxlength="60">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="new-password" required>
    <button class="button">Create account</button>
  </form>
</section>
