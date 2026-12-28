<section class="hero">
  <div>
    <h1>Send a zine.<br>Get a zine back.</h1>
    <p class="lede">Staplebound is a shelf of small-run, self-published things and the people who make them. Find one you like, write to its maker, agree a swap and post it.</p>
    <p><a class="btn" href="/shelf">Browse the shelf</a> <a class="textlink" href="/account/register">or join and list your own</a></p>
  </div>
  <div class="halftone" aria-hidden="true"></div>
</section>

<section>
  <h2 class="rule">New on the shelf</h2>
  <div class="zine-grid">
    <?php foreach ($zines as $zine) echo zine_card($zine); ?>
  </div>
</section>

<section class="two-up">
  <div>
    <h2 class="rule">Latest letters</h2>
    <ul class="plain-list">
      <?php foreach ($letters as $letter): ?>
      <li><strong><?= h($letter['display']) ?></strong> wrote to <a href="/zine/<?= (int) $letter['zine_id'] ?>#letters"><?= h($letter['title']) ?></a> <span class="dim"><?= ago((int) $letter['created']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div>
    <h2 class="rule">How a swap works</h2>
    <ol class="steps">
      <li>Write a letter on the zine's page.</li>
      <li>The maker replies with what they would like in return.</li>
      <li>Both of you post. Your collection code opens the parcel locker.</li>
    </ol>
  </div>
</section>
