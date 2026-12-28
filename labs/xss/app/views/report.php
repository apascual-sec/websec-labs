<h1>Report a page</h1>
<p class="lede">Broken layout, wrong information, something that should not be there. Paste the address and a volunteer will open the page and take a look.</p>
<form method="post" action="/report" class="stack narrow">
  <label for="url">Address of the page</label>
  <input id="url" name="url" value="<?= h($url) ?>" placeholder="<?= h(cfg('app_url')) ?>/…" required>
  <button class="btn">Send to a volunteer</button>
</form>
