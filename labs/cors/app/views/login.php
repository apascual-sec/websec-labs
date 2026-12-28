<section class="card form">
  <h1>Sign in</h1>
  <?php if ($failed): ?><p class="problem">That name and password do not match.</p><?php endif; ?>
  <form method="post" action="/login">
    <label for="username">Name</label>
    <input id="username" name="username" autocomplete="username" required>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <button class="button">Sign in</button>
  </form>
  <p class="hint">No account yet? <a href="/register">Create one</a>.</p>
</section>
