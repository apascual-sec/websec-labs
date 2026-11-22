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

$css = ':root{--accent:#34d399;--accent-d:#1c8c66}'
     . '.jobs{display:flex;flex-direction:column;gap:9px;margin:14px 0}'
     . '.job{display:flex;align-items:center;gap:12px;background:var(--code);border:1px solid var(--border);border-radius:10px;padding:11px 13px}'
     . '.job .ic{width:34px;height:34px;border-radius:8px;background:#0f2a20;display:flex;align-items:center;justify-content:center;font-size:16px;flex:none}'
     . '.job .r{font-size:13.5px;color:var(--soft)}.job .c{font-size:11.5px;color:var(--muted)}'
     . '.job .st{margin-left:auto;font-size:11px;padding:3px 10px;border-radius:20px;border:1px solid var(--border)}'
     . '.job .st.rev{color:var(--amber);border-color:#4a3a1c;background:#1b150d}'
     . '.job .st.new{color:var(--accent);border-color:#1c8c66;background:#0e2119}';
doc_open('CareerDrop', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#0c1f18"/>
      <?php for($i=0;$i<6;$i++){ $x=46+$i*166; $pct=[92,78,85,64,88,73][$i]; ?>
      <g transform="translate(<?=$x?>,24)">
        <rect x="0" y="0" width="140" height="112" rx="7" fill="#0f2a20" stroke="#1c8c66"/>
        <circle cx="26" cy="26" r="13" fill="#1c8c66"/>
        <rect x="48" y="18" width="62" height="8" rx="3" fill="#174034"/>
        <rect x="48" y="32" width="44" height="6" rx="3" fill="#143329"/>
        <?php for($k=0;$k<4;$k++){ ?><rect x="16" y="<?=56+$k*12?>" width="<?=108-($k*10)?>" height="6" rx="3" fill="#143329"/><?php } ?>
        <rect x="96" y="92" width="30" height="16" rx="8" fill="#0e2119" stroke="#1c8c66"/><text x="111" y="104" text-anchor="middle" font-size="9" fill="#34d399"><?=$pct?>%</text>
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

    <div class="jobs">
      <div class="job"><div class="ic">💼</div><div><div class="r">Security Analyst</div><div class="c">Nimbus Labs · Remote</div></div><span class="st rev">in review</span></div>
      <div class="job"><div class="ic">💻</div><div><div class="r">Backend Engineer</div><div class="c">Forge &amp; Co · Barcelona</div></div><span class="st new">92% match</span></div>
      <div class="job"><div class="ic">🛡️</div><div><div class="r">Pentester (Junior)</div><div class="c">RedPath · Hybrid</div></div><span class="st new">88% match</span></div>
    </div>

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
