<?php
/** @var array $lab */
$id       = $lab['id'];
$done     = solved($id);
$score    = score($lab);
$mode     = mode();
$here     = '/lab/' . $id;
$live     = isset(registry()[$id]);
$n        = 0;

page_open($lab['title'], 'labs');
?>
<nav class="crumbs"><a href="/">Labs</a> / <?= h($lab['title']) ?></nav>

<section class="labhead">
  <div>
    <h1><?= h($lab['title']) ?></h1>
    <p class="target">The target is <b><?= h($lab['app']) ?></b>, <?= h($lab['app_kind']) ?>.</p>
<?php foreach ($lab['brief'] as $paragraph): ?>
    <p><?= prose($paragraph) ?></p>
<?php endforeach; ?>
    <p class="services">
<?php foreach ($lab['services'] as $service): ?>
      <a class="service" href="<?= h($service['url']) ?>/" target="_blank" rel="noopener">
        <?= status_tag($lab['id']) ?>
        <b><?= h($service['name']) ?></b>
        <code><?= h(preg_replace('#^https?://#', '', $service['url'])) ?></code>
      </a>
<?php endforeach; ?>
    </p>
<?php if (!$live): ?>
    <p class="flash flash-bad">This lab has not started yet, so the hub cannot recognise its flags. Run <code>docker compose up -d --build <?= h($lab['compose']) ?></code> and reload.</p>
<?php endif; ?>
  </div>

  <aside class="side">
    <p class="tally-n"><?= $score['done'] ?><span>/<?= $score['of'] ?></span></p>
    <p class="tally-l">flags, <?= $score['points'] ?> of <?= $score['max'] ?> points</p>
    <?= flag_form($here) ?>
    <p class="modes">
      <a href="/mode?set=guided&amp;back=<?= h($here) ?>"<?= $mode === 'guided' ? ' aria-current="true"' : '' ?>>Guided</a>
      <a href="/mode?set=blackbox&amp;back=<?= h($here) ?>"<?= $mode === 'blackbox' ? ' aria-current="true"' : '' ?>>Black box</a>
    </p>
    <p class="mode-note"><?= $mode === 'guided'
        ? 'Guided shows where each flag is, what to get and up to three hints.'
        : 'Black box hides everything: you get the target and the number of flags. A challenge is named once you solve it.' ?></p>
<?php if (!empty($lab['reference'])): ?>
    <p><a href="/reference/<?= h($id) ?>/">Reference: payloads and theory</a></p>
<?php endif; ?>
  </aside>
</section>

<section class="rules">
  <h2>Rules of engagement</h2>
  <ul>
<?php foreach ($lab['rules'] as $rule): ?>
    <li><?= prose($rule) ?></li>
<?php endforeach; ?>
  </ul>
</section>

<section class="board">
<?php foreach (TIERS as $tier => $label):
    $group = array_values(array_filter($lab['challenges'], fn ($c) => $c['tier'] === $tier));
    if (!$group) { continue; } ?>
  <h2><?= $label ?> <span><?= count($group) === 1 ? $group[0]['points'] . ' points' : $group[0]['points'] . ' points each' ?></span></h2>
  <ol class="ledger">
<?php foreach ($group as $challenge):
    $n++;
    $isDone = in_array($challenge['id'], $done, true);
    $base   = $lab['services'][$challenge['service'] ?? 0]['url'];
    $number = str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    $reveal = $mode === 'guided' || $isDone; ?>
    <li id="<?= h($challenge['id']) ?>" class="ch<?= $isDone ? ' ch-done' : '' ?>">
<?php if (!$reveal): ?>
      <div class="ch-line"><span class="ch-n"><?= $number ?></span><span class="ch-t ch-unknown">Not found yet</span><span class="ch-s">open</span></div>
<?php else: ?>
      <details<?= isset($_GET['open']) && $_GET['open'] === $challenge['id'] ? ' open' : '' ?>>
        <summary class="ch-line"><span class="ch-n"><?= $number ?></span><span class="ch-t"><?= h($challenge['title']) ?></span><span class="ch-s"><?= $isDone ? 'solved' : 'open' ?></span></summary>
        <div class="ch-body">
<?php if ($mode === 'guided'): ?>
          <p class="objective"><?= prose($challenge['objective']) ?></p>
          <p><a href="<?= h($base . $challenge['where']) ?>" target="_blank" rel="noopener">Open <?= h(preg_replace('#^https?://#', '', $base) . $challenge['where']) ?></a></p>
          <div class="hints">
<?php foreach ($challenge['hints'] as $i => $hint): ?>
            <details class="hint"><summary>Hint <?= $i + 1 ?></summary><p><?= prose($hint) ?></p></details>
<?php endforeach; ?>
          </div>
<?php endif; ?>
<?php if ($isDone): ?>
          <p class="learned">Technique: <b><?= h($challenge['technique']) ?></b>.<?php if (!empty($lab['reference'])): ?> <a href="/reference/<?= h($id) ?>/<?= h($challenge['ref'] ?? '') ?>">Read the theory</a><?php endif; ?></p>
<?php endif; ?>
        </div>
      </details>
<?php endif; ?>
    </li>
<?php endforeach; ?>
  </ol>
<?php endforeach; ?>
</section>
<?php page_close();
