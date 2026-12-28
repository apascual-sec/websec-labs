<?php
/**
 * The loans ledger. "Who has it?": the tool code from the address is written into a line of
 * JavaScript that MongoDB runs against every loan.
 */
declare(strict_types=1);

function page_ledger(): never
{
    $tool    = $_GET['tool'] ?? '';
    $loans   = [];
    $problem = '';
    $asked   = is_string($tool) && $tool !== '';
    if ($asked) {
        try {
            $loans = find('sh_ledger.loans', ['$where' => "this.tool == '" . $tool . "'"], ['sort' => ['due' => 1]]);
        } catch (Throwable) {
            $problem = 'The ledger could not read that code.';
        }
    }
    page('Loans ledger', function () use ($tool, $loans, $problem, $asked) { ?>
<section class="sheet">
  <p class="eyebrow">Loans ledger</p>
  <h1>Who has it?</h1>
  <p>Type the code on a tool's shelf tag to see whether it is out, who has it and when it is due back. Try <a href="/ledger?tool=T-014">T-014</a> or <a href="/ledger?tool=T-031">T-031</a>.</p>
  <form method="get" action="/ledger" class="row">
    <label>Tool code <input name="tool" value="<?= h($asked ? $tool : '') ?>" placeholder="T-014" autocomplete="off"></label>
    <button>Look it up</button>
  </form>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <?php if ($asked && !$problem && !$loans): ?><p class="empty">Nobody has that one. It should be on its shelf.</p><?php endif; ?>
  <?php if ($loans): ?>
  <table>
    <thead><tr><th>Tool</th><th>Item</th><th>Out with</th><th>Due back</th><th>Note</th></tr></thead>
    <tbody>
      <?php foreach ($loans as $loan): ?>
      <tr><td><code><?= h((string) ($loan['tool'] ?? '')) ?></code></td><td><?= h((string) ($loan['item'] ?? '')) ?></td><td><?= h((string) ($loan['member'] ?? '')) ?></td><td><?= h((string) ($loan['due'] ?? '')) ?></td><td><?= h((string) ($loan['note'] ?? '')) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?php }, $problem ? 500 : 200);
}
