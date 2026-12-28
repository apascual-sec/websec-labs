<h1>Search</h1>
<form class="filter" action="/search">
  <label for="q">Title or tagline</label>
  <input id="q" name="q" type="search" value="<?= h($q) ?>">
  <button class="btn small">Search</button>
</form>
<?php if ($q !== ''): ?>
<p class="found"><?= count($found) ?> <?= count($found) === 1 ? 'zine' : 'zines' ?> found for <strong><?= $q ?></strong></p>
<div class="zine-grid">
  <?php foreach ($found as $zine) echo zine_card($zine); ?>
</div>
<?php else: ?>
<p class="empty">Try a word from a title: tide, bus, maps.</p>
<?php endif; ?>
