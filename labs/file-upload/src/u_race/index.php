<?php
require __DIR__.'/../lib.php';
$slug  = 'race';
$store = lab_store(__DIR__);
$msg = '';

// --- upload handler: the file is written immediately, THEN an async "AV scan"
// deletes it ~2s later if it isn't a real image. It exists during that window. --------
function is_image_file(string $tmp): bool {
    $h = @file_get_contents($tmp, false, null, 0, 8);
    return $h !== false && (
        str_starts_with($h, "\xFF\xD8\xFF") || str_starts_with($h, "\x89PNG\r\n\x1a\n")
        || str_starts_with($h, "GIF87a") || str_starts_with($h, "GIF89a"));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['doc'])) {
    $name = basename($_FILES['doc']['name']);
    if ($name === '' || $_FILES['doc']['error'] !== UPLOAD_ERR_OK) {
        $msg = reject_panel('Upload failed — choose a file.');
    } else {
        $dest = $store.'/'.$name;
        move_uploaded_file($_FILES['doc']['tmp_name'], $dest);   // written NOW
        if (!is_image_file($dest)) {
            // schedule deletion in the background — the file lives for ~2 seconds
            @exec('(sleep 2; rm -f '.escapeshellarg($dest).') >/dev/null 2>&1 &');
            $msg = stored_panel('/u_race/store/'.rawurlencode($name),
                                'Uploaded. Antivirus is scanning — non-image files are removed.');
        } else {
            $msg = stored_panel('/u_race/store/'.rawurlencode($name), 'Image stored in your vault.');
        }
    }
}

$css = ':root{--accent:#f87171;--accent-d:#bf4444}'
     . '.scanq{display:flex;flex-direction:column;gap:8px;margin:14px 0}'
     . '.scanq .q{display:flex;align-items:center;gap:11px;background:var(--code);border:1px solid var(--border);border-radius:9px;padding:10px 13px;font-size:13px}'
     . '.scanq .q .fn{font-family:ui-monospace,monospace;color:var(--soft)}'
     . '.scanq .q .st{margin-left:auto;font-size:11px;padding:2px 10px;border-radius:20px}'
     . '.scanq .q .clean{color:#2bd4a0;background:#0e2119;border:1px solid #1f8f5f}'
     . '.scanq .q .scan{color:var(--accent);background:#2b1111;border:1px solid #bf4444}';
doc_open('SafeVault', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#1f0d0d"/>
      <g transform="translate(70,36)">
        <rect x="0" y="16" width="110" height="96" rx="10" fill="#2b1111" stroke="#bf4444" stroke-width="2"/>
        <rect x="26" y="0" width="58" height="30" rx="14" fill="none" stroke="#bf4444" stroke-width="5"/>
        <circle cx="55" cy="60" r="20" fill="none" stroke="#f87171" stroke-width="5"/>
        <circle cx="55" cy="60" r="7" fill="#f87171"/><rect x="50" y="60" width="10" height="22" fill="#f87171"/>
      </g>
      <?php for($i=0;$i<6;$i++){ $x=240+$i*126; $scan=$i>=4; ?>
      <g transform="translate(<?=$x?>,40)">
        <rect x="0" y="0" width="92" height="80" rx="6" fill="#2b1111" stroke="<?=$scan?'#f87171':'#5a2626'?>"/>
        <rect x="12" y="12" width="68" height="38" rx="4" fill="#3a1717"/>
        <rect x="12" y="58" width="50" height="7" rx="3" fill="#4a1d1d"/>
        <?php if($scan){ ?><line x1="6" y1="40" x2="86" y2="40" stroke="#f87171" stroke-width="2" opacity=".9"/><?php } else { ?><circle cx="74" cy="64" r="8" fill="#0e2119" stroke="#1f8f5f"/><path d="M70 64 l3 3 l5 -6" stroke="#2bd4a0" fill="none" stroke-width="2"/><?php } ?>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">🛡️</div>
      <div><h1>SafeVault</h1><div class="tagline">secure document vault · every upload is AV-scanned</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('Non-image uploads are deleted moments after they land. Run your code in that window and read <code>/flags/race.flag</code>.')?>

    <div class="scanq">
      <div class="q"><span>🖼️</span><span class="fn">q3-report.png</span><span class="st clean">✓ clean</span></div>
      <div class="q"><span>🖼️</span><span class="fn">headshot.jpg</span><span class="st clean">✓ clean</span></div>
      <div class="q"><span>📄</span><span class="fn">notes.txt</span><span class="st scan">⟳ scanning…</span></div>
    </div>

    <form class="uform" method="post" enctype="multipart/form-data">
      <input type="file" name="doc" required>
      <button class="btn">Upload to vault</button>
    </form>
    <?=$msg?>

    <?=hints_block([
      'The file is written straight away and only removed a couple of seconds later. For those seconds it is live and reachable.',
      'Upload a PHP web shell, then hammer its URL in a tight loop so you hit it before the scan deletes it.',
      'e.g. <code>while true; do curl -s "http://127.0.0.1:8080/u_race/store/shell.php?cmd=cat+/flags/race.flag"; done</code> — fire it right after (or during) the upload.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
