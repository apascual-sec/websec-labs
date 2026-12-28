<h1>Tenner Pay</h1>
<p class="lede">Pay a housemate back. Your memo goes with every payment so they know what it is for.</p>
<div class="grid">
  <section class="slip">
    <p class="slip-head">Send money</p>
    <form method="post" action="/pay/send" class="stack">
      <label for="to">To</label>
      <input id="to" name="to" placeholder="member name" required>
      <label for="amount">Amount in euros</label>
      <input id="amount" name="amount" inputmode="decimal" placeholder="10.00" required>
      <button class="button">Send</button>
    </form>
  </section>
  <section class="slip">
    <p class="slip-head">Your memo</p>
    <form method="post" action="/pay/memo" class="stack">
      <?= csrf_field() ?>
      <label for="memo">Shown to whoever you pay</label>
      <input id="memo" name="memo" value="<?= h($member['memo']) ?>" maxlength="80">
      <button class="button">Save memo</button>
    </form>
  </section>
  <section class="slip">
    <p class="slip-head">Money in</p>
    <?php if (!$in): ?><p class="dim">Nothing yet.</p><?php endif; ?>
    <dl class="lines">
      <?php foreach ($in as $payment): ?>
      <div><dt><?= h($payment['display']) ?> <span class="dim memo"><?= h($payment['memo']) ?></span></dt><dd>+<?= euros((int) $payment['cents']) ?></dd></div>
      <?php endforeach; ?>
    </dl>
  </section>
  <section class="slip">
    <p class="slip-head">Money out</p>
    <?php if (!$out): ?><p class="dim">Nothing yet.</p><?php endif; ?>
    <dl class="lines">
      <?php foreach ($out as $payment): ?>
      <div><dt><?= h($payment['display']) ?></dt><dd>-<?= euros((int) $payment['cents']) ?></dd></div>
      <?php endforeach; ?>
    </dl>
  </section>
</div>
