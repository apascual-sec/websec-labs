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

$css = ':root{--accent:#a78bfa;--accent-d:#6d4bc7}'
     . '.memes{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:14px 0}'
     . '.meme{background:var(--code);border:1px solid var(--border);border-radius:10px;overflow:hidden}'
     . '.meme .img{height:92px;display:flex;align-items:center;justify-content:center;font-size:40px;background:linear-gradient(135deg,#241b4d,#15102a);position:relative}'
     . '.meme .img .cap{position:absolute;left:0;right:0;text-align:center;color:#fff;font-weight:800;font-size:12px;text-shadow:0 1px 2px #000;text-transform:uppercase}'
     . '.meme .img .top{top:6px}.meme .img .bot{bottom:6px}'
     . '.meme .st{display:flex;justify-content:space-between;padding:7px 10px;font-size:11px;color:var(--muted)}';
doc_open('MemeForge', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#15102a"/>
      <?php for($i=0;$i<6;$i++){ $x=46+$i*166; ?>
      <g transform="translate(<?=$x?>,26)">
        <rect x="0" y="0" width="140" height="108" rx="9" fill="#1d1640" stroke="#6d4bc7"/>
        <rect x="12" y="10" width="116" height="14" rx="3" fill="#2a2055"/>
        <circle cx="70" cy="60" r="22" fill="#2a2055"/>
        <circle cx="62" cy="56" r="3.5" fill="#a78bfa"/><circle cx="78" cy="56" r="3.5" fill="#a78bfa"/>
        <path d="M60 66 q10 8 20 0" stroke="#a78bfa" fill="none" stroke-width="2.5"/>
        <rect x="12" y="86" width="116" height="14" rx="3" fill="#2a2055"/>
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

    <div class="memes">
      <?php $m=[['😼','one does not simply','upload a meme','4.2k'],['🧠','big brain','time','3.1k'],['🔥','this is fine','','2.8k'],['🙃','it works','on my machine','5.6k'],['🤔','why not','both?','1.9k'],['🚀','to the moon','','7.3k']];
      foreach($m as [$e,$t,$b,$v]) echo "<div class=\"meme\"><div class=\"img\"><span class=\"cap top\">$t</span>$e<span class=\"cap bot\">$b</span></div><div class=\"st\"><span>▲ $v</span><span>share</span></div></div>"; ?>
    </div>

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
