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

$css = ':root{--accent:#38bdf8;--accent-d:#1d6f9c}';
doc_open('PixelFrame', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 150" width="100%" height="150" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="150" fill="#0c1824"/>
      <g opacity=".9">
        <?php for($i=0;$i<8;$i++){ $x=40+$i*125; ?>
        <rect x="<?=$x?>" y="34" width="96" height="82" rx="7" fill="#0f2231" stroke="#1d6f9c"/>
        <rect x="<?=$x+8?>" y="42" width="80" height="50" rx="3" fill="#12314a"/>
        <circle cx="<?=$x+28?>" cy="60" r="9" fill="#38bdf8" opacity=".7"/>
        <path d="M<?=$x+12?> 92 L<?=$x+40?> 66 L<?=$x+60?> 84 L<?=$x+78?> 70 L<?=$x+88?> 92 Z" fill="#1d6f9c"/>
        <rect x="<?=$x+8?>" y="100" width="54" height="7" rx="3" fill="#143247"/>
        <?php } ?>
      </g>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">▣</div>
      <div><h1>PixelFrame</h1><div class="tagline">your photo gallery · drop a picture to add it</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('Only images are allowed — but is that checked where it matters? Get the server to run a command and read <code>/flags/clientside.flag</code>.')?>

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
