<h1>Houses</h1>
<div class="grid">
  <?php foreach ($houses as $house): ?>
  <section class="slip">
    <p class="slip-head"><a href="/house/<?= (int) $house['id'] ?>"><?= h($house['name']) ?></a></p>
    <dl class="lines">
      <div><dt>Kept by</dt><dd><?= h($house['owner']) ?></dd></div>
      <div><dt>People</dt><dd><?= (int) $house['people'] ?></dd></div>
    </dl>
  </section>
  <?php endforeach; ?>
</div>
