<section class="front">
  <article class="lead">
    <p class="kicker">Start here</p>
    <h1>Fold the corner, close the tab, come back later.</h1>
    <p class="standfirst">Dogear keeps the links you mean to read: the page title, a few lines to remind you why, and the feed of the site in case it writes something new.</p>
    <p><a class="cta" href="/save">Save a link</a></p>
  </article>
  <aside class="rail">
    <p class="kicker">Also in Dogear</p>
    <ul>
      <li><a href="/import">Import bookmarks</a> from your browser</li>
      <li><a href="/reader">Reader view</a> for long articles</li>
      <li><a href="/feeds">Follow a feed</a> and let posts come to you</li>
      <li><a href="/hooks">Webhooks</a> for the tinkerers</li>
    </ul>
  </aside>
</section>
<section>
  <h2 class="rule">On your shelf</h2>
  <ol class="shelf">
    <?php foreach ($links as $link): ?>
    <li>
      <a href="/out?to=<?= h(rawurlencode($link['url'])) ?>"><?= h($link['title']) ?></a>
      <p><?= h($link['note']) ?></p>
      <p class="source"><?= h(parse_url($link['url'], PHP_URL_HOST)) ?></p>
    </li>
    <?php endforeach; ?>
  </ol>
</section>
