<p class="eyebrow">Team</p>
<h1>Your teams</h1>
<div class="cards">
<?php foreach ($teams as $team): ?>
  <section class="card">
    <h2><?= h($team['name']) ?> <small><?= h($team['role']) ?></small></h2>
    <ul class="people">
      <?php foreach ($team['people'] as $person): ?>
      <li><?= h($person['display']) ?> <span>@<?= h($person['username']) ?> · <?= h($person['role']) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="hint">Webhook signing secret, shared by the whole team</p>
    <p class="key"><?= h($team['signing_secret']) ?></p>
  </section>
<?php endforeach; ?>
</div>
<p class="hint">Owners add people with <code>PUT /api/v1/team/members</code>. See the <a href="/docs">API reference</a>.</p>
