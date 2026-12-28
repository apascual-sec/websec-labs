<h1>Inbox</h1>
<?php if (!$messages): ?><p class="dim">Nothing here yet.</p><?php endif; ?>
<?php foreach ($messages as $message): ?>
<section class="slip">
  <p class="slip-head"><?= h($message['subject']) ?> <span class="dim"><?= h(date('j M, H:i', (int) $message['created'])) ?></span></p>
  <p class="pre"><?= h($message['body']) ?></p>
</section>
<?php endforeach; ?>
