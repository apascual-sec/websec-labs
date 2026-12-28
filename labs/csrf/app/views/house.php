<?php
$total = array_sum(array_column($bills, 'cents'));
$mine  = row("SELECT id FROM join_requests WHERE house_id = ? AND member_id = ? AND status = 'waiting'", [$house['id'], $member['id']]);
?>
<h1><?= h($house['name']) ?></h1>
<p class="lede">Kept by <?= h($house['owner']) ?>. <?= count($people) ?> people share this kitty.</p>
<div class="grid">
  <section class="slip">
    <p class="slip-head">Bills this month</p>
    <dl class="lines">
      <?php foreach ($bills as $bill): ?>
      <div><dt><?= h($bill['label']) ?></dt><dd><?= euros((int) $bill['cents']) ?></dd></div>
      <?php endforeach; ?>
      <div class="total"><dt>Each of <?= count($people) ?></dt><dd><?= euros((int) round($total / max(1, count($people)))) ?></dd></div>
    </dl>
  </section>

  <section class="slip">
    <p class="slip-head">People</p>
    <ul class="rows">
      <?php foreach ($people as $person): ?>
      <li><?= h($person['display']) ?> <span class="dim">@<?= h($person['username']) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($inside): ?>
    <p class="ref">Key safe code <code><?= h($house['keysafe']) ?></code></p>
    <p class="dim">For housemates only.</p>
    <?php elseif ($mine): ?>
    <p class="ref">Your request <code>#<?= (int) $mine['id'] ?></code> is waiting for <?= h(explode(' ', $house['owner'])[0]) ?>.</p>
    <?php else: ?>
    <form method="post" action="/house/<?= (int) $house['id'] ?>/join"><?= csrf_field() ?><button class="button">Ask to join</button></form>
    <?php endif; ?>
  </section>

  <?php if ($owner): ?>
  <section class="slip">
    <p class="slip-head">Waiting to join</p>
    <?php if (!$requests): ?><p class="dim">Nobody is waiting.</p><?php endif; ?>
    <ul class="rows">
      <?php foreach ($requests as $request): ?>
      <li>#<?= (int) $request['id'] ?> <?= h($request['display']) ?>
        <form method="post" action="/house/<?= (int) $house['id'] ?>/requests/<?= (int) $request['id'] ?>/approve"><?= csrf_field() ?><button class="ghost">approve</button></form></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="slip">
    <p class="slip-head">Keepers only</p>
    <p class="ref">Deposit reference <code><?= h($house['deposit']) ?></code></p>
    <form method="post" action="/house/<?= (int) $house['id'] ?>/owner" class="stack">
      <label for="member">Add a second keeper</label>
      <input id="member" name="member" placeholder="member name" required>
      <button class="button">Make keeper</button>
    </form>
  </section>
  <?php endif; ?>
</div>
