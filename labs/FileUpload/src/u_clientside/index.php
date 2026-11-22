<?php
require __DIR__.'/../lib.php';
$slug = 'clientside';
$store = lab_store(__DIR__);                 // /u_clientside/store
$msg = '';

// --- upload handler: the ONLY validation lives in the browser (see the <script>).
// The server trusts whatever arrives and saves it untouched. ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    $name = basename($_FILES['photo']['name']);          // no path tricks here, just the name
    if ($name === '' || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $msg = reject_panel('Upload failed — pick a file.');
    } else {
        $dest = $store.'/'.$name;
        move_uploaded_file($_FILES['photo']['tmp_name'], $dest);
        $msg = stored_panel('/u_clientside/store/'.rawurlencode($name),
                            'Added to your gallery.');
    }
}

$css = ':root{--accent:#38bdf8;--accent-d:#1d6f9c}'
     . '.gal{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:14px 0}'
     . '.gal .ph{aspect-ratio:4/3;border-radius:8px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:24px}'
     . '.galtitle{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px;margin:2px 0}';
doc_open('PixelFrame', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <defs><linearGradient id="phsky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2a6f96"/><stop offset="1" stop-color="#123049"/></linearGradient></defs>
      <rect width="1040" height="160" fill="#0c1824"/>
      <?php for($i=0;$i<6;$i++){ $x=46+$i*165; $sun=$x+40+($i%3)*22; ?>
      <g transform="translate(<?=$x?>,30)">
        <rect x="0" y="0" width="140" height="100" rx="7" fill="#0f2231" stroke="#1d6f9c"/>
        <rect x="10" y="10" width="120" height="80" rx="3" fill="url(#phsky)"/>
        <circle cx="<?=40+($i%3)*22?>" cy="34" r="10" fill="#9fdcff" opacity=".85"/>
        <path d="M10 90 L46 54 L70 76 L96 44 L130 90 Z" fill="#0d2033"/>
        <path d="M10 90 L40 66 L62 82 L88 60 L130 90 Z" fill="#163a55" opacity=".9"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">▣</div>
      <div><h1>PixelFrame</h1><div class="tagline">your photo gallery · drop a picture to add it</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('Only images are allowed — but is that checked where it matters? Get the server to run a command and read <code>/flags/clientside.flag</code>.')?>

    <div class="galtitle">Your gallery · 8 photos</div>
    <div class="gal">
      <?php $tiles=[['🏔️','#1b3a52'],['🌅','#3a2a1a'],['🌊','#143a4a'],['🌲','#133326'],['🏙️','#231a3a'],['🌸','#3a1a2e'],['🦌','#2a2414'],['🛶','#163048']];
      foreach($tiles as [$e,$bg]) echo "<div class=\"ph\" style=\"background:linear-gradient(135deg,$bg,#0c1824)\">$e</div>"; ?>
    </div>

    <div class="drop">
      <div class="ic">🖼️</div>
      <div class="big">Drag a photo here</div>
      <div class="small">JPG, PNG or GIF · max 5&nbsp;MB</div>
    </div>

    <form class="uform" method="post" enctype="multipart/form-data" id="pf">
      <input type="file" name="photo" id="photo" accept="image/png,image/jpeg,image/gif" required>
      <button class="btn">Add to gallery</button>
    </form>
    <?=$msg?>

    <?=hints_block([
      'The <code>accept=</code> attribute and the check that pops up only run in your browser. What does the server do when the request arrives anyway?',
      'Capture the POST in Burp (or build it with <code>curl -F</code>) and send a non-image. The server never re-validates it.',
      'Upload a small PHP web shell, then request it under <code>/u_clientside/store/&lt;name&gt;?cmd=cat%20/flags/clientside.flag</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>

<script>
// Client-side "validation" — cosmetic. The server does not repeat it.
document.getElementById('pf').addEventListener('submit', function(e){
  var f = document.getElementById('photo').files[0];
  if (f && !/^image\/(png|jpe?g|gif)$/.test(f.type)) {
    e.preventDefault();
    alert('Only image files are allowed.');
  }
});
</script>
<?php doc_close();
