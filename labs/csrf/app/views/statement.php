<?php $own = $owner['id'] === $member['id']; $total = array_sum(array_column($lines, 'cents')); ?>
<h1><?= $own ? 'Your statement' : 'Statement of ' . h($owner['display']) ?></h1>
<div class="grid">
  <section class="slip">
    <p class="slip-head">This month</p>
    <dl class="lines">
      <?php foreach ($lines as $line): ?>
      <div><dt><?= h($line['label']) ?> <span class="dim"><?= h($line['name']) ?></span></dt><dd><?= euros((int) $line['cents']) ?></dd></div>
      <?php endforeach; ?>
      <?php if (!$lines): ?><div><dt class="dim">No bills yet</dt><dd></dd></div><?php endif; ?>
      <div class="total"><dt>Bills in your houses</dt><dd><?= euros((int) $total) ?></dd></div>
    </dl>
    <p class="ref">Standing order reference <code><?= h($owner['reference']) ?></code></p>
    <p class="dim">The reference identifies this account to the bank. Treat it like a password.</p>
  </section>
  <?php if ($own): ?>
  <section class="slip">
    <p class="slip-head">Send it to somebody</p>
    <form method="post" action="/statement/send" class="stack">
      <label for="to">Member name</label>
      <input id="to" name="to" required>
      <button class="button">Send statement</button>
    </form>
    <p class="dim">It arrives in their Tenner inbox, reference included.</p>
  </section>
  <?php endif; ?>
</div>
