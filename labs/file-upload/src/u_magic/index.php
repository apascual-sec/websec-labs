<?php
require __DIR__.'/../lib.php';
$slug = 'magic';
$store = lab_store(__DIR__);
$msg = '';

// --- upload handler: checks the REAL leading bytes (magic signature), not the name
// or the declared type. Stronger... but a file can be a valid image AND valid PHP. ----
function looks_like_image(string $tmp): bool {
    $h = @file_get_contents($tmp, false, null, 0, 8);
    if ($h === false || $h === '') return false;
    return str_starts_with($h, "\xFF\xD8\xFF")            // JPEG
        || str_starts_with($h, "\x89PNG\r\n\x1a\n")       // PNG
        || str_starts_with($h, "GIF87a")                  // GIF
        || str_starts_with($h, "GIF89a");                 // GIF
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['snap'])) {
    $name = basename($_FILES['snap']['name']);
    if (!looks_like_image($_FILES['snap']['tmp_name'])) {
        $msg = reject_panel('That is not a real image — the file signature check failed.');
    } elseif ($name === '' || $_FILES['snap']['error'] !== UPLOAD_ERR_OK) {
        $msg = reject_panel('Upload failed — take a photo.');
    } else {
        $dest = $store.'/'.$name;                         // keeps your filename as-is
        move_uploaded_file($_FILES['snap']['tmp_name'], $dest);
        $msg = stored_panel('/u_magic/store/'.rawurlencode($name),
                            'Photo accepted — signature verified.');
    }
}

$css = ':root{--accent:#fbbf24;--accent-d:#b4870f}'
     . '.idcard{display:grid;grid-template-columns:110px 1fr;gap:16px;background:var(--code);border:1px solid var(--border);border-radius:12px;padding:16px;margin:14px 0}'
     . '.idcard .photo{height:130px;border-radius:8px;background:linear-gradient(135deg,#3a2e0a,#2b2207);display:flex;align-items:center;justify-content:center;font-size:44px}'
     . '.idcard .f{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:12.5px}'
     . '.idcard .f:last-child{border:0}.idcard .f .k{color:var(--muted)}.idcard .f .v{color:var(--soft);font-family:ui-monospace,monospace}'
     . '.idcard .chk{color:#2bd4a0;font-size:11.5px}';
doc_open('SnapID', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#1f1803"/>
      <?php for($i=0;$i<8;$i++){ $x=40+$i*126; ?>
      <g transform="translate(<?=$x?>,24)">
        <rect x="0" y="0" width="98" height="112" rx="6" fill="#2b2207" stroke="#b4870f"/>
        <rect x="10" y="8" width="78" height="76" rx="3" fill="#3a2e0a"/>
        <circle cx="49" cy="40" r="19" fill="#4a3a0d"/>
        <path d="M22 84 q27 -26 54 0" fill="#4a3a0d"/>
        <rect x="10" y="90" width="78" height="7" rx="2" fill="#4a3a0d"/>
        <rect x="10" y="101" width="50" height="6" rx="2" fill="#4a3a0d"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">📸</div>
      <div><h1>SnapID</h1><div class="tagline">passport &amp; ID photos · signature-verified uploads</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('This booth inspects the real file signature, not the name. Get past it with something that is still executable, and read <code>/flags/magic.flag</code>.')?>

    <div class="idcard">
      <div class="photo">🧑</div>
      <div>
        <div class="f"><span class="k">Full name</span><span class="v">J. DOE</span></div>
        <div class="f"><span class="k">Date of birth</span><span class="v">1998-04-12</span></div>
        <div class="f"><span class="k">Document no.</span><span class="v">ID-7741-X</span></div>
        <div class="f"><span class="k">Photo check</span><span class="v chk">✓ signature verified</span></div>
      </div>
    </div>

    <form class="uform" method="post" enctype="multipart/form-data">
      <input type="file" name="snap" required>
      <button class="btn">Upload photo</button>
    </form>
    <?=$msg?>

    <?=hints_block([
      'Faking the <code>Content-Type</code> header won\'t help — it reads the first bytes of the file. But those bytes don\'t have to be the whole file.',
      'A file can start with a valid image header and still contain code. The filename is kept as-is, so give it an extension that executes.',
      'Build a polyglot: content <code>GIF89a;&lt;?php system($_GET["cmd"]);?&gt;</code> saved as <code>snap.php</code>. It passes the GIF signature check and runs. Then <code>?cmd=cat /flags/magic.flag</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
