<?php
require __DIR__.'/../lib.php';
$slug  = 'htaccess';
$store = lab_store(__DIR__);                 // /u_htaccess/store  (AllowOverride All here)
$msg   = '';

// --- upload handler: blacklist of SCRIPT extensions. It stops .php/.phtml/etc,
// but it happily accepts config files and plain images. The store dir honours
// per-directory Apache config (.htaccess). ------------------------------------------
$BLOCK = ['php','php3','php4','php5','php6','php7','php8','phps','pht','phtml','phtm','phar','pgif','inc','asp','aspx','jsp','jspx','cgi','pl'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['asset'])) {
    $name = basename($_FILES['asset']['name']);
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (in_array($ext, $BLOCK, true)) {
        $msg = reject_panel("Blocked: .$ext scripts can't be hosted here. Static assets only.");
    } elseif ($name === '' || $_FILES['asset']['error'] !== UPLOAD_ERR_OK) {
        $msg = reject_panel('Upload failed — choose an asset.');
    } else {
        $dest = $store.'/'.$name;
        move_uploaded_file($_FILES['asset']['tmp_name'], $dest);
        $msg = stored_panel('/u_htaccess/store/'.rawurlencode($name), 'Asset published to your site.');
    }
}

$css = ':root{--accent:#fb7185;--accent-d:#c2415a}'
     . '.sites{display:flex;flex-direction:column;gap:9px;margin:14px 0}'
     . '.site{display:flex;align-items:center;gap:11px;background:var(--code);border:1px solid var(--border);border-radius:10px;padding:11px 13px}'
     . '.site .dot{width:9px;height:9px;border-radius:50%;flex:none}'
     . '.site .d{font-family:ui-monospace,monospace;font-size:13px;color:var(--soft)}'
     . '.site .m{margin-left:auto;font-size:11.5px;color:var(--muted)}';
doc_open('HostBay', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#200d12"/>
      <?php for($i=0;$i<4;$i++){ $x=40+$i*244; $up=$i!=2; ?>
      <g transform="translate(<?=$x?>,24)">
        <rect x="0" y="0" width="220" height="112" rx="9" fill="#2b1118" stroke="#c2415a"/>
        <rect x="0" y="0" width="220" height="24" rx="9" fill="#361520"/>
        <circle cx="16" cy="12" r="3.5" fill="#fb7185"/><circle cx="28" cy="12" r="3.5" fill="#6b2531"/><circle cx="40" cy="12" r="3.5" fill="#6b2531"/>
        <rect x="120" y="7" width="86" height="10" rx="5" fill="#190a0e"/>
        <rect x="16" y="38" width="120" height="10" rx="3" fill="#fb7185" opacity=".6"/>
        <rect x="16" y="56" width="188" height="7" rx="3" fill="#3d1a24"/>
        <rect x="16" y="70" width="160" height="7" rx="3" fill="#301319"/>
        <rect x="16" y="88" width="60" height="16" rx="4" fill="<?=$up?'#1a3a24':'#3a1a14'?>"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">🌐</div>
      <div><h1>HostBay</h1><div class="tagline">static site hosting · upload your assets</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('Scripts are blocked, but you decide how the server treats other files in your folder. Get code execution and read <code>/flags/htaccess.flag</code>.')?>

    <div class="sites">
      <div class="site"><span class="dot" style="background:#2bd4a0"></span><span class="d">portfolio.hostbay.io</span><span class="m">● live · 12 MB</span></div>
      <div class="site"><span class="dot" style="background:#2bd4a0"></span><span class="d">blog.hostbay.io</span><span class="m">● live · 44 MB</span></div>
      <div class="site"><span class="dot" style="background:#e0a54a"></span><span class="d">staging.hostbay.io</span><span class="m">● building · 8 MB</span></div>
    </div>

    <form class="uform" method="post" enctype="multipart/form-data">
      <input type="file" name="asset" required>
      <button class="btn">Publish asset</button>
    </form>
    <?=$msg?>

    <?=hints_block([
      'The denylist is about script <em>extensions</em>. It doesn\'t stop you uploading Apache configuration or a plain image.',
      'Apache reads a per-directory <code>.htaccess</code>. <code>AddType application/x-httpd-php .jpg</code> makes every <code>.jpg</code> in that folder run as PHP.',
      'Upload a <code>.htaccess</code> with that line, then upload <code>shell.jpg</code> whose body is <code>&lt;?php system($_GET["cmd"]); ?&gt;</code>. Request <code>/u_htaccess/store/shell.jpg?cmd=cat /flags/htaccess.flag</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
