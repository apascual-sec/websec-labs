<?php
$captured = 0;
$total    = 0;
foreach (labs() as $lab) {
    $score = score($lab);
    $captured += $score['done'];
    $total    += $score['of'];
}
page_open('Labs', 'labs');
?>
<section class="intro">
  <div>
    <h1>Web apps built to be broken</h1>
    <p class="lead">Each lab is a complete application with one kind of vulnerability hidden in ordinary features: a login, a search box, a cookie. The levels go from a first easy win to a full chain. When you find a flag, paste it here.</p>
  </div>
  <div class="tally">
    <p class="tally-n"><?= $captured ?><span>/<?= $total ?></span></p>
    <p class="tally-l">flags captured</p>
    <?= flag_form('/') ?>
  </div>
</section>

<section>
  <h2>Labs</h2>
  <ol class="scope">
<?php foreach (labs() as $id => $lab):
    $score = score($lab);
    $url   = $lab['services'][0]['url'];
    $port  = parse_url($url, PHP_URL_PORT);
    $full  = $score['done'] === $score['of']; ?>
    <li>
      <a class="row<?= $full ? ' row-done' : '' ?>" href="/lab/<?= h($id) ?>">
        <span class="port">:<?= h($port) ?></span>
        <span class="what"><b><?= h($lab['title']) ?></b><span><?= h($lab['app']) ?>, <?= h($lab['app_kind']) ?></span></span>
        <span class="levels"><?= tier_dots($lab, solved($id)) ?></span>
        <span class="prog"><?= $score['done'] ?> of <?= $score['of'] ?></span>
        <?= status_tag($id) ?>
      </a>
    </li>
<?php endforeach; ?>
  </ol>
  <p class="note">A lab that shows as stopped starts with <code>docker compose up -d --build &lt;name&gt;</code>, for example <code>docker compose up -d --build sql-injection</code>.</p>
</section>

<?php if (extras()['classic']): ?>
<section>
  <h2>Classic modules</h2>
  <p class="note">The first generation of the project: one page per technique, each with its own landing page and progress. They are being rebuilt in the format above. Start them with <code>docker compose --profile classic up -d --build</code>.</p>
  <ol class="scope scope-classic">
<?php foreach (extras()['classic'] as $module): ?>
    <li>
      <a class="row" href="<?= h($module['url']) ?>/">
        <span class="port">:<?= h(parse_url($module['url'], PHP_URL_PORT)) ?></span>
        <span class="what"><b><?= h($module['title']) ?></b><span><?= h($module['what']) ?></span></span>
        <span class="prog"><?= (int) $module['labs'] ?> labs</span>
        <span class="status" data-probe="<?= h($module['url']) ?>">checking</span>
      </a>
    </li>
<?php endforeach; ?>
  </ol>
</section>
<?php endif; ?>

<?php if (extras()['planned']): ?>
<section>
  <h2>Coming next</h2>
  <p class="planned"><?= h(implode(', ', extras()['planned'])) ?>.</p>
</section>
<?php endif; ?>
<?php page_close();
