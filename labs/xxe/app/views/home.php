<section class="sheet hero">
  <p class="slug">Back office · test page</p>
  <h1>Everything the print shop does before the ink.</h1>
  <p class="lede">Check an invoice, preview a template, stamp a document, import a customer list. Paperjam takes what you give it, in whatever format the last decade left behind, and gets it ready for the press.</p>
</section>
<div class="tiles">
  <?php $n = 0; foreach (TOOLS as $id => $tool): $n++; ?>
  <a class="sheet tile" href="/<?= h($id) ?>">
    <span class="num"><?= sprintf('%02d', $n) ?></span>
    <h2><?= h($tool[1]) ?></h2>
    <p><?= h(rtrim(explode('. ', $tool[2])[0], '.')) ?>.</p>
    <span class="fmt"><?= h(strtoupper($tool[3] === 'form' ? 'text' : ($tool[3] === 'file' ? ltrim($tool[5], '.') : $tool[3]))) ?></span>
  </a>
  <?php endforeach; ?>
</div>
