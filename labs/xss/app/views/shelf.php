<h1>The shelf</h1>
<form class="filter" action="/shelf">
  <label for="tag">Filter by tag</label>
  <input id="tag" name="tag" type="search" value="<?= str_replace(['<', '>'], ['&lt;', '&gt;'], $tag) ?>" placeholder="nature, diy, food…">
  <button class="btn small">Filter</button>
</form>
<p class="tags big">
  <?php foreach (TAGS as $name): ?>
  <a class="tag<?= $name === $tag ? ' on' : '' ?>" href="/shelf?tag=<?= h($name) ?>"><?= h($name) ?></a>
  <?php endforeach; ?>
  <?php if ($tag !== ''): ?><a class="textlink" href="/shelf">show everything</a><?php endif; ?>
</p>
<?php if (!$zines): ?>
<p class="empty">Nothing on the shelf carries that tag yet.</p>
<?php endif; ?>
<div class="zine-grid">
  <?php foreach ($zines as $zine) echo zine_card($zine); ?>
</div>
