<?php $own = me() !== null && me()['username'] === $member['username']; ?>
<article class="profile">
  <p class="initial" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($member['display'], 0, 1))) ?></p>
  <div>
    <h1><?= h($member['display']) ?> <?php if ($member['verified']): ?><span class="stamp ok">verified</span><?php endif; ?></h1>
    <p class="by">@<?= h($member['username']) ?><?= $member['city'] !== '' ? ' · ' . h($member['city']) : '' ?> · joined <?= h($member['joined']) ?></p>
    <?php if ($member['bio'] !== ''): ?><p class="bio"><?= nl2br(h($member['bio'])) ?></p><?php endif; ?>
    <?php if ($member['website'] !== ''): ?>
    <p>Website: <a class="website" href="<?= h($member['website']) ?>" rel="nofollow"><?= h($member['website']) ?></a></p>
    <?php endif; ?>
    <?php if ($own): ?><p><a class="textlink" href="/account">Edit your profile</a></p><?php endif; ?>
  </div>
</article>
<?php if ($zines): ?>
<h2 class="rule">On the shelf</h2>
<div class="zine-grid">
  <?php foreach ($zines as $zine) echo zine_card($zine); ?>
</div>
<?php endif; ?>
