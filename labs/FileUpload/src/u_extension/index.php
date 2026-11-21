<?php
require __DIR__.'/../lib.php';
$slug = 'extension';
$store = lab_store(__DIR__);
$msg = '';

// --- upload handler: extension BLACKLIST. Blocks the obvious executable ones,
// but the list is never complete. (.phtml runs as PHP here — see the Apache config.) --
$BLOCK = ['php','php2','php3','php4','php5','php6','php7','php8','phps','pht','phar','phpt','pgif','phtm','inc'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['cv'])) {
    $name = basename($_FILES['cv']['name']);
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (in_array($ext, $BLOCK, true)) {
        $msg = reject_panel("Blocked extension: .$ext — executable files are not allowed.");
    } elseif ($name === '' || $_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
        $msg = reject_panel('Upload failed — attach your CV.');
    } else {
        $dest = $store.'/'.$name;
        move_uploaded_file($_FILES['cv']['tmp_name'], $dest);
        $msg = stored_panel('/u_extension/store/'.rawurlencode($name),
                            'CV received. Recruiters can view it now.');
    }
}

$css = ':root{--accent:#34d399;--accent-d:#1c8c66}';
doc_open('CareerDrop', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 150" width="100%" height="150" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="150" fill="#0c1f18"/>
      <?php for($i=0;$i<7;$i++){ $x=40+$i*142; ?>
      <g>
        <rect x="<?=$x?>" y="26" width="104" height="100" rx="6" fill="#0f2a20" stroke="#1c8c66"/>
        <circle cx="<?=$x+26?>" cy="50" r="12" fill="#1c8c66"/>
        <rect x="<?=$x+46?>" y="42" width="48" height="7" rx="3" fill="#174034"/>
        <rect x="<?=$x+46?>" y="54" width="34" height="6" rx="3" fill="#143329"/>
        <rect x="<?=$x+14?>" y="74" width="76" height="6" rx="3" fill="#143329"/>
        <rect x="<?=$x+14?>" y="86" width="76" height="6" rx="3" fill="#143329"/>
        <rect x="<?=$x+14?>" y="98" width="52" height="6" rx="3" fill="#143329"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">📄</div>
      <div><h1>CareerDrop</h1><div class="tagline">upload your CV · get matched to jobs</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The portal blocks executable file types. Find one it forgot, get code execution and read <code>/flags/extension.flag</code>.')?>

    <form class="uform" method="post" enctype="multipart/form-data">
      <input type="file" name="cv" required>
      <button class="btn">Upload CV</button>
    </form>
    <?=$msg?>

    <?=hints_block([
      'A denylist only blocks the extensions someone remembered to add. PHP runs under more names than just <code>.php</code>.',
      'Fuzz the extension with a wordlist — PayloadsAllTheThings <code>Extension PHP/extensions.lst</code> is perfect here. Drive it from Burp Intruder or ffuf against this endpoint.',
      'One variant slips through and still executes. Try <code>.phtml</code>. Upload <code>cv.phtml</code>, then request it under <code>/u_extension/store/</code> with <code>?cmd=cat /flags/extension.flag</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
