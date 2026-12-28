<?php $mine = me() !== null && (int) me()['id'] === (int) $zine['member_id']; ?>
<article class="zine-page">
  <div class="cover large"><?= cover_art($zine) ?></div>
  <div class="about">
    <?php if ($zine['status'] !== 'listed'): ?><p class="stamp">Not on the shelf yet</p><?php endif; ?>
    <h1><?= h($zine['title']) ?></h1>
    <p class="tagline"><?= h($zine['tagline']) ?></p>
    <p class="by">by <a href="/member/<?= h($zine['username']) ?>"><?= h($zine['display']) ?></a> · <?= (int) $zine['pages'] ?> pages · <?= (int) $zine['year'] ?></p>
    <div class="description"><?= $zine['description'] ?></div>
    <p class="tags"><?= tag_links($zine['tags']) ?></p>
    <?php if ($mine && $zine['status'] !== 'listed'): ?>
    <form method="post" action="/zine/<?= (int) $zine['id'] ?>/feature" class="inline-action">
      <button class="btn">Ask for a place on the front page</button>
      <span class="dim">Edith picks the front page and opens every zine she is sent.</span>
    </form>
    <?php endif; ?>
  </div>
</article>

<section id="letters" class="letters">
  <h2 class="rule">Letters to the maker</h2>
  <?php if ($zine['status'] !== 'listed'): ?>
  <p class="empty">Letters open once the zine is on the shelf.</p>
  <?php else: ?>
  <?php foreach ($letters as $letter): ?>
  <div class="letter">
    <p class="from"><a href="/member/<?= h($letter['username']) ?>"><?= h($letter['display']) ?></a> <span class="dim"><?= ago((int) $letter['created']) ?></span></p>
    <div class="body"><?= $letter['body'] ?></div>
  </div>
  <?php endforeach; ?>
  <?php if (!$letters): ?><p class="empty">No letters yet.</p><?php endif; ?>
  <?php if (me()): ?>
  <form method="post" action="/zine/<?= (int) $zine['id'] ?>/letters" class="stack">
    <label for="body">Your letter</label>
    <textarea id="body" name="body" rows="4" required placeholder="Say what you would swap for it."></textarea>
    <button class="btn">Post the letter</button>
  </form>
  <?php else: ?>
  <p><a class="textlink" href="/account/login">Sign in</a> to write to the maker.</p>
  <?php endif; ?>
  <?php endif; ?>
</section>
