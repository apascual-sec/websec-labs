<h1>The board</h1>
<p class="lede">Wanted, offered, lost, found. Pin a notice and it stays up until Agnes takes it down.</p>
<div class="notices">
  <?php foreach ($notices as $notice): ?>
  <div class="notice">
    <div class="body"><?= $notice['body'] ?></div>
    <p class="from">pinned by <a href="/member/<?= h($notice['username']) ?>"><?= h($notice['display']) ?></a> · <?= ago((int) $notice['created']) ?></p>
  </div>
  <?php endforeach; ?>
</div>
<?php if (me()): ?>
<form method="post" action="/board" class="stack narrow">
  <label for="body">Your notice</label>
  <textarea id="body" name="body" rows="3" required></textarea>
  <button class="btn">Pin it</button>
</form>
<?php else: ?>
<p><a class="textlink" href="/account/login">Sign in</a> to pin a notice.</p>
<?php endif; ?>
