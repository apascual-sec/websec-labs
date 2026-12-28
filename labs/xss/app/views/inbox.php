<h1>Inbox</h1>
<p class="dim">Signed in as <?= h($staff['display']) ?>. Newest first.</p>
<?php foreach ($tickets as $ticket): ?>
<article class="ticket">
  <p class="from"><strong><?= h($ticket['name']) ?></strong> <?= h($ticket['email']) ?> <span class="dim">#<?= (int) $ticket['id'] ?> · <?= ago((int) $ticket['created']) ?></span></p>
  <div class="body"><?= $ticket['body'] ?></div>
</article>
<?php endforeach; ?>
<?php if (!$tickets): ?><p class="empty">Nothing waiting.</p><?php endif; ?>
