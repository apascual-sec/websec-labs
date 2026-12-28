<h1>Hello, <?= h(explode(' ', $member['display'])[0]) ?>.</h1>
<div class="grid">
  <section class="slip">
    <p class="slip-head">Your houses</p>
    <?php if (!$houses): ?><p class="dim">You are not in a house yet. <a href="/houses">Find yours</a>.</p><?php endif; ?>
    <ul class="rows">
      <?php foreach ($houses as $house): ?>
      <li><a href="/house/<?= (int) $house['id'] ?>"><?= h($house['name']) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="slip">
    <p class="slip-head">At a glance</p>
    <dl class="lines">
      <div><dt>Statement reference</dt><dd><a href="/statement">open</a></dd></div>
      <div><dt>Inbox</dt><dd><a href="/inbox"><?= (int) $unread ?> <?= $unread === 1 ? 'message' : 'messages' ?></a></dd></div>
      <div><dt>Tenner Pay</dt><dd><a href="/pay">open</a></dd></div>
    </dl>
  </section>
</div>
