<h1>Join</h1>
<p class="lede">An account lets you write letters, pin notices and list your own zines.</p>
<form method="post" action="/account/register" class="stack narrow">
  <label for="username">Name <span class="dim">3 to 20 letters, digits or underscores</span></label>
  <input id="username" name="username" autocomplete="username" required>
  <label for="display">Name shown on your card <span class="dim">optional</span></label>
  <input id="display" name="display" maxlength="80">
  <label for="password">Password</label>
  <input id="password" name="password" type="password" autocomplete="new-password" required>
  <button class="btn">Join</button>
</form>
