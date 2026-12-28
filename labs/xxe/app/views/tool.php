<?php
[$port, $name, $about, $kind, $type, $sample] = $tool;
$curl = match ($kind) {
    'file'  => "curl -s " . cfg('app_url') . "/svc/$id -H 'Content-Type: $type' --data-binary @your-file$sample",
    'form'  => "curl -s " . cfg('app_url') . "/svc/$id --data-urlencode 'note=Checked by the front desk'",
    default => "curl -s " . cfg('app_url') . "/svc/$id -H 'Content-Type: $type' --data-binary @request." . ($kind === 'json' ? 'json' : 'xml'),
};
?>
<section class="sheet">
  <p class="slug">Tool · <?= h($id) ?></p>
  <h1><?= h($name) ?></h1>
  <p class="lede"><?= h($about) ?></p>
  <form id="tool" data-endpoint="/svc/<?= h($id) ?>" data-kind="<?= h($kind) ?>" data-type="<?= h($type) ?>">
    <?php if ($kind === 'file'): ?>
    <label for="input">File (<?= h($sample) ?>)</label>
    <input id="input" type="file" accept="<?= h($sample) ?>" required>
    <?php elseif ($kind === 'form'): ?>
    <label for="input">Note</label>
    <input id="input" type="text" value="<?= h($sample) ?>" spellcheck="false">
    <?php else: ?>
    <label for="input">Request body (<?= h($type) ?>)</label>
    <textarea id="input" rows="<?= substr_count($sample, "\n") + 3 ?>" spellcheck="false"><?= h($sample) ?></textarea>
    <?php endif; ?>
    <button>Send</button>
  </form>
  <div class="answer" id="answer" hidden>
    <p class="slug" id="answer-status"></p>
    <pre id="answer-body"></pre>
  </div>
  <p class="slug">Same thing from a terminal</p>
  <pre class="cmd"><?= h($curl) ?></pre>
</section>
<script src="/assets/tool.js"></script>
