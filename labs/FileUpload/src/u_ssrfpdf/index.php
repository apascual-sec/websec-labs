<?php
require __DIR__.'/../lib.php';
$slug  = 'ssrfpdf';
$store = lab_store(__DIR__);
$msg = '';

// --- the invoice "Notes / terms" field is dropped RAW into the HTML that is then
// rendered to a PDF by wkhtmltopdf (a real browser engine running on the server). ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['build'])) {
    $to    = htmlspecialchars($_POST['bill_to'] ?? '', ENT_QUOTES);
    $item  = htmlspecialchars($_POST['item'] ?? '', ENT_QUOTES);
    $price = htmlspecialchars($_POST['price'] ?? '', ENT_QUOTES);
    $notes = $_POST['notes'] ?? '';                       // <-- injected unescaped

    $html = "<!doctype html><html><head><meta charset='utf-8'>
      <style>body{font-family:sans-serif;color:#222;padding:40px}
      h1{color:#d2691e}table{width:100%;border-collapse:collapse;margin:20px 0}
      td,th{border:1px solid #ccc;padding:8px;text-align:left}
      .notes{margin-top:24px;font-size:13px;color:#444}</style></head><body>
      <h1>InvoiceForge</h1><p>Invoice #".rand(1000,9999)."</p>
      <p><b>Bill to:</b> $to</p>
      <table><tr><th>Item</th><th>Price</th></tr><tr><td>$item</td><td>$price</td></tr></table>
      <div class='notes'><b>Notes / terms</b><br>$notes</div>
      </body></html>";

    $tmp = tempnam(sys_get_temp_dir(), 'inv');
    $tmphtml = $tmp.'.html';
    file_put_contents($tmphtml, $html);
    $pdf = $store.'/invoice_'.bin2hex(random_bytes(4)).'.pdf';
    $cmd = 'wkhtmltopdf --quiet --load-error-handling ignore --load-media-error-handling ignore '
         . escapeshellarg($tmphtml).' '.escapeshellarg($pdf).' 2>/dev/null';
    exec($cmd, $o, $rc);
    @unlink($tmp); @unlink($tmphtml);

    if (is_file($pdf)) {
        $msg = stored_panel('/u_ssrfpdf/store/'.basename($pdf), 'Invoice generated. Open the PDF.');
    } else {
        $msg = reject_panel('PDF generation failed. Check your fields and try again.');
    }
}

$css = ':root{--accent:#fb923c;--accent-d:#c26a1d}';
doc_open('InvoiceForge', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 150" width="100%" height="150" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="150" fill="#1e1206"/>
      <?php for($i=0;$i<7;$i++){ $x=46+$i*142; ?>
      <g>
        <rect x="<?=$x?>" y="22" width="96" height="108" rx="5" fill="#2a1a0a" stroke="#c26a1d"/>
        <rect x="<?=$x+12?>" y="32" width="48" height="9" rx="3" fill="#fb923c" opacity=".8"/>
        <rect x="<?=$x+12?>" y="50" width="72" height="6" rx="3" fill="#3d2810"/>
        <rect x="<?=$x+12?>" y="62" width="72" height="6" rx="3" fill="#3d2810"/>
        <rect x="<?=$x+12?>" y="80" width="72" height="6" rx="3" fill="#3d2810"/>
        <rect x="<?=$x+12?>" y="92" width="48" height="6" rx="3" fill="#3d2810"/>
        <rect x="<?=$x+50?>" y="110" width="34" height="12" rx="3" fill="#5a3813"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">🧾</div>
      <div><h1>InvoiceForge</h1><div class="tagline">fill the form · download a PDF invoice</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The PDF is rendered on the server. Make the renderer fetch the internal-only endpoint <code>/u_ssrfpdf/internal.php</code> (blocked for you directly) and read its token from the PDF.')?>

    <form method="post">
      <input type="hidden" name="build" value="1">
      <div class="field"><label>Bill to</label><input name="bill_to" value="ACME Corp"></div>
      <div class="field"><label>Item</label><input name="item" value="Consulting"></div>
      <div class="field"><label>Price</label><input name="price" value="$1,200"></div>
      <div class="field"><label>Notes / terms (rendered on the invoice)</label>
        <textarea name="notes" rows="4">Payment due within 30 days.</textarea></div>
      <button class="btn">Generate PDF</button>
    </form>
    <?=$msg?>

    <?=hints_block([
      'Try opening <code>/u_ssrfpdf/internal.php</code> directly — you get 403. But the thing building the PDF isn\'t you, it\'s a browser engine on the server.',
      'The Notes field is placed into the invoice HTML without escaping, and wkhtmltopdf will load remote content it references. Anything it fetches comes from <code>127.0.0.1</code>.',
      'Put <code>&lt;iframe src="http://127.0.0.1/u_ssrfpdf/internal.php" width=600 height=120&gt;&lt;/iframe&gt;</code> in Notes, generate, and read the token from the PDF.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
