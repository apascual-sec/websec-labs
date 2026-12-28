<?php /** The member card. Used by the directory and by the console. @var array $member */ ?>
<li class="member-card">
  <p class="initial small" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($member['username'], 0, 1))) ?></p>
  <div>
    <p class="name"><?= $member['display'] ?></p>
    <p class="by"><a href="/member/<?= h($member['username']) ?>">@<?= h($member['username']) ?></a><?= $member['city'] !== '' ? ' · ' . h($member['city']) : '' ?> · joined <?= h($member['joined']) ?></p>
  </div>
</li>
