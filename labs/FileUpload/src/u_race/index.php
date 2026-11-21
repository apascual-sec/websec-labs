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

$css = ':root{--accent:#f87171;--accent-d:#bf4444}';
doc_open('SafeVault', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 150" width="100%" height="150" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="150" fill="#1f0d0d"/>
      <?php for($i=0;$i<9;$i++){ $x=40+$i*112; ?>
      <g transform="translate(<?=$x?>,30)">
        <rect x="0" y="12" width="78" height="82" rx="8" fill="#2b1111" stroke="#bf4444"/>
        <circle cx="39" cy="50" r="18" fill="none" stroke="#f87171" stroke-width="4"/>
        <circle cx="39" cy="50" r="6" fill="#f87171"/>
        <rect x="35" y="50" width="8" height="18" fill="#f87171"/>
        <rect x="18" y="0" width="42" height="20" rx="10" fill="none" stroke="#bf4444" stroke-width="4"/>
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
