<?php
require __DIR__.'/../lib.php';
$slug  = 'zipslip';
$store = lab_store(__DIR__);
$extract = $store.'/extract';
if (!is_dir($extract)) @mkdir($extract, 0777, true);
$msg = '';
$list = [];

// --- bulk importer: accepts a .zip and extracts each entry using its stored name,
// unsanitised. A crafted entry name can escape the extract directory. ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['album'])) {
    $name = basename($_FILES['album']['name']);
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if ($ext !== 'zip') {
        $msg = reject_panel('Only .zip albums are accepted.');
    } else {
        $zip = new ZipArchive();
        if ($zip->open($_FILES['album']['tmp_name']) === true) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);          // raw, may contain ../
                if (substr($entry, -1) === '/') continue; // skip dir entries
                $target = $extract.'/'.$entry;            // <-- no realpath/basename check
                @mkdir(dirname($target), 0777, true);
                @file_put_contents($target, $zip->getFromIndex($i));
                $list[] = $entry;
            }
            $zip->close();
            $msg = stored_panel('/u_zipslip/store/extract/', count($list).' file(s) imported.');
        } else {
            $msg = reject_panel('Could not open that archive.');
        }
    }
}

$css = ':root{--accent:#2dd4bf;--accent-d:#168f82}';
doc_open('BulkPix', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 150" width="100%" height="150" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="150" fill="#06201d"/>
      <?php for($i=0;$i<6;$i++){ $x=50+$i*164; ?>
      <g transform="translate(<?=$x?>,28)">
        <rect x="0" y="22" width="120" height="78" rx="7" fill="#0a2e2a" stroke="#168f82"/>
        <rect x="0" y="22" width="60" height="78" rx="7" fill="#0c3732"/>
        <line x1="60" y1="22" x2="60" y2="100" stroke="#168f82" stroke-dasharray="4 4"/>
        <circle cx="40" cy="42" r="4" fill="#2dd4bf"/><circle cx="40" cy="54" r="4" fill="#2dd4bf"/>
        <circle cx="40" cy="66" r="4" fill="#2dd4bf"/><circle cx="40" cy="78" r="4" fill="#2dd4bf"/>
        <path d="M74 86 L90 62 L100 74 L110 58 L116 86 Z" fill="#168f82"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">🗜️</div>
      <div><h1>BulkPix</h1><div class="tagline">import a whole album · upload a .zip of photos</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The importer trusts the names inside the zip. Escape the extract folder, drop a web shell where it runs, and read <code>/flags/zipslip.flag</code>.')?>

    <div class="pathbox">
      <div class="row"><span class="k">Extracts into</span><span class="v">/var/www/html/u_zipslip/store/<b>extract/</b></span></div>
      <div class="row"><span class="k">Served &amp; executed</span><span class="v">anything under /var/www/html/u_zipslip/ (e.g. <b>/u_zipslip/shell.php</b>)</span></div>
    </div>

    <form class="uform" method="post" enctype="multipart/form-data">
      <input type="file" name="album" accept=".zip" required>
      <button class="btn">Import album</button>
    </form>
    <?=$msg?>

    <?php if ($list): ?>
      <div class="files">
        <?php foreach($list as $f): ?>
        <div class="f"><span class="fi">🖼️</span><span class="fn"><?=htmlspecialchars($f)?></span><span class="fs">imported</span></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?=hints_block([
      'Extraction joins the extract path with each entry name as-is. What if an entry name contains <code>../</code>?',
      'Build a zip whose entry name walks up out of <code>extract/</code> into the web-served lab folder and lands as a <code>.php</code> file.',
      'Entry name <code>../../shell.php</code> with body <code>&lt;?php system($_GET["cmd"]); ?&gt;</code> lands at <code>/u_zipslip/shell.php</code>. Then <code>?cmd=cat /flags/zipslip.flag</code>. (See SOLUTIONS for crafting the zip.)',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
