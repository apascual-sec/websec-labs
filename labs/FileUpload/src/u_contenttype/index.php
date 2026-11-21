<?php
require __DIR__.'/../lib.php';
$slug = 'contenttype';
$store = lab_store(__DIR__);
$msg = '';

// --- upload handler: trusts the client-declared Content-Type of the file part.
// Whatever the browser (or curl) claims the MIME type is, that's what we believe. ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $name = basename($_FILES['file']['name']);
    $type = $_FILES['file']['type'] ?? '';            // <-- attacker-controlled header
    if (strpos($type, 'image/') !== 0) {
        $msg = reject_panel("Rejected: '$type' is not an image. Only image uploads are allowed.");
    } elseif ($name === '' || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $msg = reject_panel('Upload failed — pick a file.');
    } else {
        $dest = $store.'/'.$name;
        move_uploaded_file($_FILES['file']['tmp_name'], $dest);
        $msg = stored_panel('/u_contenttype/store/'.rawurlencode($name),
                            'Template uploaded. Share it!');
    }
}

$css = ':root{--accent:#a78bfa;--accent-d:#6d4bc7}';
doc_open('MemeForge', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 150" width="100%" height="150" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="150" fill="#15102a"/>
      <?php for($i=0;$i<6;$i++){ $x=46+$i*166; ?>
      <g>
        <rect x="<?=$x?>" y="28" width="140" height="94" rx="8" fill="#1d1640" stroke="#6d4bc7"/>
        <rect x="<?=$x+12?>" y="36" width="116" height="16" rx="3" fill="#2a2055"/>
        <circle cx="<?=$x+70?>" cy="82" r="22" fill="#2a2055"/>
        <circle cx="<?=$x+62?>" cy="78" r="3.5" fill="#a78bfa"/><circle cx="<?=$x+78?>" cy="78" r="3.5" fill="#a78bfa"/>
        <path d="M<?=$x+60?> 88 q10 8 20 0" stroke="#a78bfa" fill="none" stroke-width="2.5"/>
        <rect x="<?=$x+12?>" y="100" width="116" height="14" rx="3" fill="#2a2055"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">😂</div>
      <div><h1>MemeForge</h1><div class="tagline">upload a template · make it a meme</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The server only takes images. Slip an executable file past that check, run a command and read <code>/flags/contenttype.flag</code>.')?>

    <form class="uform" method="post" enctype="multipart/form-data">
      <input type="file" name="file" required>
      <button class="btn">Upload template</button>
    </form>
    <?=$msg?>

    <?=hints_block([
      'The rejection message quotes a MIME type. Where does that value come from — the file itself, or something the client sends?',
      'In the multipart body each part carries its own <code>Content-Type</code> header. The server reads that, not the real bytes. Set it to <code>image/png</code> on a PHP file.',
      'curl: <code>curl -F \'file=@shell.php;type=image/png\' http://127.0.0.1:8080/u_contenttype/</code>, then hit <code>/u_contenttype/store/shell.php?cmd=cat%20/flags/contenttype.flag</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
