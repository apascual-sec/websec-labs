<?php
require __DIR__.'/../lib.php';
$slug = 'backups';
require __DIR__.'/config.php';   // $APP
$css = ':root{--accent:#fb7185;--accent-d:#c2415a}'
     . '.intra{display:grid;grid-template-columns:180px 1fr;gap:16px;margin:14px 0}'
     . '@media(max-width:620px){.intra{grid-template-columns:1fr}}'
     . '.modnav{background:var(--code);border:1px solid var(--border);border-radius:10px;padding:8px}'
     . '.modnav a{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:7px;color:var(--soft);font-size:13px}'
     . '.modnav a.on{background:#2b1118;color:var(--accent)}'
     . '.loginbox{background:var(--code);border:1px solid var(--border);border-radius:10px;padding:16px}'
     . '.loginbox h3{margin:0 0 2px;font-size:15px;color:var(--text)}'
     . '.loginbox p{margin:0 0 12px;color:var(--muted);font-size:12px}';
doc_open('LegacyPortal', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#200d12"/>
      <rect x="40" y="22" width="960" height="118" rx="8" fill="#2b1118" stroke="#c2415a"/>
      <rect x="40" y="22" width="960" height="26" rx="8" fill="#381620"/>
      <text x="58" y="39" font-family="monospace" font-size="12" fill="#fb7185">LegacyPortal — Employee Intranet v2.1</text>
      <rect x="56" y="62" width="150" height="62" rx="5" fill="#190a0e"/>
      <?php for($k=0;$k<4;$k++){ ?><rect x="68" y="<?=72+$k*13?>" width="120" height="7" rx="3" fill="#3d1a24"/><?php } ?>
      <rect x="224" y="62" width="760" height="62" rx="5" fill="#190a0e"/>
      <?php for($k=0;$k<3;$k++){ ?><rect x="240" y="<?=74+$k*16?>" width="<?=700-($k*90)?>" height="8" rx="3" fill="#301319"/><?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">🏛️</div>
      <div><h1><?=htmlspecialchars($APP['name'])?></h1><div class="tagline">employee intranet · v2.1 · please sign in</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('An old PHP site like this often has editor backups of its config lying around, served as plain text. Find one and read the secret in the source.')?>

    <div class="intra">
      <nav class="modnav">
        <a class="on">🏠 Home</a>
        <a>💰 Payroll</a>
        <a>👥 Directory</a>
        <a>🛠️ IT Helpdesk</a>
        <a>📄 Documents</a>
      </nav>
      <div class="loginbox">
        <h3>Sign in</h3><p>Use your corporate credentials.</p>
        <div class="field"><label>Username</label><input placeholder="jdoe"></div>
        <div class="field"><label>Password</label><input type="password" placeholder="••••••••"></div>
        <button class="btn">Sign in</button>
      </div>
    </div>

    <?=hints_block([
      'The app runs <code>config.php</code>. Editors and deploys leave copies next to it: <code>.bak</code>, <code>~</code>, <code>.old</code>, <code>.save</code>, <code>.swp</code>.',
      'Fuzz for them: <code>ffuf -u http://127.0.0.1:8080/u_backups/config.phpFUZZ -w ext.txt</code> (ext.txt: <code>.bak ~ .old .save .swp</code>). A backup is served as text, so it leaks the PHP source.',
      'Open the backup in the browser and read the hardcoded credential — that\'s the flag.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
