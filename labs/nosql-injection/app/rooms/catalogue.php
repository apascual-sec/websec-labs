<?php
/**
 * The catalogue. One shelf at a time: the name of the shelf comes from the address and is
 * the whole filter.
 */
declare(strict_types=1);

const SHELVES = [
    'hand-tools'  => 'Hand tools',
    'power-tools' => 'Power tools',
    'garden'      => 'Garden',
    'ladders'     => 'Ladders and access',
];

function page_catalogue(): never
{
    $category = $_GET['category'] ?? 'hand-tools';
    $problem  = '';
    $tools    = [];
    try {
        $tools = find('sh_shelf.tools', ['category' => $category], ['sort' => ['code' => 1]]);
    } catch (Throwable) {
        $problem = 'The catalogue could not read that shelf.';
    }
    page('Catalogue', function () use ($category, $tools, $problem) { ?>
<section class="sheet">
  <p class="eyebrow">Catalogue</p>
  <h1>What is on the shelves</h1>
  <p>Pick a shelf. Members borrow for a week at a time; everything is checked when it comes back.</p>
  <p class="chips">
    <?php foreach (SHELVES as $slug => $label): ?>
    <a href="/catalogue?category=<?= h($slug) ?>"<?= $category === $slug ? ' aria-current="true"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <?php if (!$tools && !$problem): ?><p class="empty">Nothing on that shelf.</p><?php endif; ?>
  <div class="grid">
    <?php foreach ($tools as $tool): ?>
    <article class="tool">
      <p class="code"><?= h((string) ($tool['code'] ?? '')) ?> · <?= h(SHELVES[$tool['category'] ?? ''] ?? (string) ($tool['category'] ?? '')) ?></p>
      <h2><?= h((string) ($tool['name'] ?? '')) ?></h2>
      <p><?= h((string) ($tool['note'] ?? '')) ?></p>
      <p class="state <?= ($tool['out'] ?? false) ? 'lent' : 'here' ?>"><?= ($tool['out'] ?? false) ? 'Out on loan' : 'On the shelf' ?></p>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php }, $problem ? 400 : 200);
}
