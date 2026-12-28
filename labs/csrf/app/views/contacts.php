<h1>Trusted contacts</h1>
<p class="lede">A trusted contact can open your statement. Handy for a partner, a parent or whoever does your tax return.</p>
<div class="grid">
  <section class="slip">
    <p class="slip-head">You trust</p>
    <?php if (!$mine): ?><p class="dim">Nobody yet.</p><?php endif; ?>
    <ul class="rows">
      <?php foreach ($mine as $person): ?>
      <li><?= h($person['display']) ?> <span class="dim">@<?= h($person['username']) ?></span>
        <form method="post" action="/contacts/remove"><?= csrf_field() ?><input type="hidden" name="user" value="<?= h($person['username']) ?>"><button class="ghost">remove</button></form></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="slip">
    <p class="slip-head">They trust you</p>
    <?php if (!$trust_me): ?><p class="dim">Nobody yet.</p><?php endif; ?>
    <ul class="rows">
      <?php foreach ($trust_me as $person): ?>
      <li><?= h($person['display']) ?> <a href="/statement/<?= h($person['username']) ?>">open statement</a></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="slip wide">
    <p class="slip-head">Add somebody</p>
    <ul class="rows two">
      <?php foreach ($everyone as $person): ?>
      <li><?= h($person['display']) ?> <span class="dim">@<?= h($person['username']) ?></span> <a href="/contacts/add?user=<?= h($person['username']) ?>">add</a></li>
      <?php endforeach; ?>
    </ul>
    <p class="dim">Building something? The same thing over the API: <code>POST /api/v1/contacts</code> with <code>{"user": "name"}</code>.</p>
  </section>
</div>
