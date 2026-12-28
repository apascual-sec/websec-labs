<h1>Operator console</h1>
<div class="grid">
  <section class="slip">
    <p class="slip-head">Operator key</p>
    <p class="ref"><code><?= h($key) ?></code></p>
    <p class="dim">Signs payout batches. Never leaves this page.</p>
  </section>
  <section class="slip wide">
    <p class="slip-head">Members</p>
    <ul class="rows two">
      <?php foreach ($members as $person): ?>
      <li><?= h($person['display']) ?> <span class="dim">@<?= h($person['username']) ?> · <?= h($person['role']) ?></span>
        <button class="ghost" data-member="<?= h($person['username']) ?>" data-role="<?= $person['role'] === 'staff' ? 'member' : 'staff' ?>"><?= $person['role'] === 'staff' ? 'make member' : 'make operator' ?></button></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
