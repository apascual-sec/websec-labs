<article class="tool">
  <p class="kicker">Tools</p>
  <h1><?= h($title) ?></h1>
  <p class="standfirst"><?= h($lede) ?></p>
  <form method="post" action="/<?= h($id) ?>">
    <label for="url">Address</label>
    <div class="field">
      <input id="url" name="url" value="<?= h($value) ?>" placeholder="<?= h($placeholder) ?>" spellcheck="false" required>
      <button><?= h($button) ?></button>
    </div>
  </form>
  <?php if ($id === 'feeds'): ?><p class="small">Feeds are fetched from our servers, so the address has to be reachable from the internet.</p><?php endif; ?>
  <?php if ($id === 'reader'): ?><p class="small">Pictures in an article go through the image proxy: <code>/img?url=…</code></p><?php endif; ?>
  <?php if ($result !== null): ?>
  <section class="result <?= $result['good'] ? 'good' : 'bad' ?>">
    <p class="headline"><?= h($result['headline']) ?></p>
    <?php if ($result['detail'] !== ''): ?><pre><?= h($result['detail']) ?></pre><?php endif; ?>
  </section>
  <?php endif; ?>
</article>
