<?php
require __DIR__.'/../lib.php';
$slug  = 'traversal';
$store = lab_store(__DIR__);                 // /u_traversal/store
$msg   = '';

// --- upload handler: the "Save as" name is used RAW to build the save path.
// Nothing strips "../", so that field decides WHERE the file lands, not just its label. --
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['doc'])) {
    $saveAs = (string)($_POST['save_as'] ?? '');
    if ($saveAs === '') $saveAs = $_FILES['doc']['name'];
    if ($_FILES['doc']['error'] !== UPLOAD_ERR_OK) {
        $msg = reject_panel('Upload failed — choose a file.');
    } else {
        $dest = $store.'/'.$saveAs;                       // e.g. store/../theme/skin.php
        @mkdir(dirname($dest), 0777, true);
        @move_uploaded_file($_FILES['doc']['tmp_name'], $dest);
        $msg = stored_panel('/u_traversal/store/'.$saveAs,
                            'File saved as '.htmlspecialchars($saveAs).'.');
    }
}

// drive listing (just for flavour)
$files = array_values(array_filter(scandir($store), fn($f)=>$f[0]!=='.'));

$css = ':root{--accent:#60a5fa;--accent-d:#2f6fc4}';
doc_open('DriveNest', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 150" width="100%" height="150" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="150" fill="#0b1626"/>
      <g fill="none" stroke="#2f6fc4" opacity=".8">
        <path d="M120 96 q-34 0 -34 -26 q0 -22 26 -24 q6 -30 40 -30 q40 0 46 36 q30 2 30 30 q0 38 -40 38 Z" fill="#12233c"/>
      </g>
      <?php for($i=0;$i<8;$i++){ $x=250+$i*96; ?>
      <g>
        <rect x="<?=$x?>" y="46" width="70" height="58" rx="6" fill="#12233c" stroke="#2f6fc4"/>
        <rect x="<?=$x?>" y="46" width="34" height="12" rx="4" fill="#1a3252"/>
        <rect x="<?=$x+10?>" y="68" width="50" height="6" rx="3" fill="#1a3252"/>
        <rect x="<?=$x+10?>" y="80" width="38" height="6" rx="3" fill="#1a3252"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">☁️</div>
      <div><h1>DriveNest</h1><div class="tagline">your cloud drive · upload &amp; organise files</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('Overwrite the theme file the app loads on every request so your code runs, then read <code>/flags/traversal.flag</code>.')?>

    <div class="pathbox">
      <div class="row"><span class="k">You are here</span><span class="v">/u_traversal/ &nbsp;(server: <b>/var/www/html/u_traversal/</b>)</span></div>
      <div class="row"><span class="k">Uploads land in</span><span class="v">/var/www/html/u_traversal/<b>store/</b></span></div>
      <div class="row"><span class="k">Loaded every render</span><span class="v">/var/www/html/u_traversal/<b>theme/skin.php</b> &nbsp;←&nbsp; your target</span></div>
    </div>

    <form class="uform" method="post" enctype="multipart/form-data">
      <input type="file" name="doc" required>
      <input type="text" name="save_as" value="report.pdf" placeholder="save as… (filename)">
      <button class="btn">Upload to drive</button>
    </form>
    <?=$msg?>

    <?php if ($files): ?>
    <div class="files">
      <?php foreach($files as $f): ?>
      <div class="f"><span class="fi">📄</span><span class="fn"><?=htmlspecialchars($f)?></span><span class="fs">—</span></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?=hints_block([
      'Compare the two paths above: files are written under <code>store/</code>, but the app loads <code>theme/skin.php</code> on every render. The destination path is built straight from the <b>Save as</b> field.',
      'That field isn\'t sanitised. A value like <code>../theme/skin.php</code> walks out of <code>store/</code> and lands on the theme file, overwriting it.',
      'Upload PHP (<code>&lt;?php system($_GET["cmd"]); ?&gt;</code>) with <b>Save as</b> = <code>../theme/skin.php</code>, then reload <code>/u_traversal/?cmd=cat /flags/traversal.flag</code> — the overwritten theme runs on render.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>

    <?php @include __DIR__.'/theme/skin.php';   // loaded on every render — the overwrite target ?>
  </div>
</div>
<?php doc_close();
