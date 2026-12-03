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

$css = ':root{--accent:#fb923c;--accent-d:#c26a1d}'
     . '.recent{display:flex;flex-direction:column;gap:7px;margin:12px 0}'
     . '.recent .iv{display:flex;align-items:center;gap:10px;background:var(--code);border:1px solid var(--border);border-radius:9px;padding:9px 12px;font-size:12.5px}'
     . '.recent .iv .n{font-family:ui-monospace,monospace;color:var(--soft)}'
     . '.recent .iv .a{margin-left:auto;color:var(--soft)}'
     . '.recent .iv .p{font-size:10.5px;padding:2px 9px;border-radius:20px}'
     . '.recent .iv .paid{color:#2bd4a0;background:#0e2119;border:1px solid #1f8f5f}'
     . '.recent .iv .due{color:var(--amber);background:#1b150d;border:1px solid #4a3a1c}';
doc_open('InvoiceForge', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#1e1206"/>
      <rect x="360" y="14" width="320" height="150" rx="8" fill="#fdf6ec"/>
      <rect x="384" y="34" width="120" height="14" rx="3" fill="#d2691e"/>
      <rect x="384" y="56" width="90" height="7" rx="3" fill="#d8c3a8"/>
      <rect x="384" y="80" width="272" height="2" fill="#e4d6bf"/>
      <?php for($k=0;$k<3;$k++){ ?>
        <rect x="384" y="<?=92+$k*16?>" width="150" height="7" rx="3" fill="#e4d6bf"/>
        <rect x="596" y="<?=92+$k*16?>" width="60" height="7" rx="3" fill="#e4d6bf"/>
      <?php } ?>
      <rect x="556" y="146" width="100" height="10" rx="3" fill="#d2691e" opacity=".8"/>
      <?php foreach([[120,40],[180,70],[840,60],[900,30]] as [$x,$y]){ ?><rect x="<?=$x?>" y="<?=$y?>" width="90" height="120" rx="6" fill="#2a1a0a" stroke="#3d2810" opacity=".7"/><?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">🧾</div>
      <div><h1>InvoiceForge</h1><div class="tagline">fill the form · download a PDF invoice</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The PDF is rendered on the server. Make the renderer fetch the internal-only endpoint <code>/u_ssrfpdf/internal.php</code> (blocked for you directly) and read its token from the PDF.')?>

    <div class="recent">
      <div class="iv"><span>🧾</span><span class="n">INV-1042</span><span class="a">ACME Corp · $1,200</span><span class="p paid">paid</span></div>
      <div class="iv"><span>🧾</span><span class="n">INV-1041</span><span class="a">Globex · $840</span><span class="p due">due</span></div>
    </div>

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
