<?php require __DIR__.'/../lib.php';
$f = $_GET['file'] ?? 'home';
$path = __DIR__.'/../pages/'.$f.'.php';
if (($z = strpos($path, "\0")) !== false) $path = substr($path, 0, $z);
$c = @file_get_contents($path);
$out = $c === false ? (error_get_last()['message'] ?? 'File not found.') : $c;
$val = $_GET['file'] ?? '';
$size = $c === false ? '—' : number_format(strlen($c)).' B';
$css = '
body{background:#0a0f17}
.dl{max-width:760px;margin:34px auto;padding:0 20px}
.dl h1{font-size:21px;margin:0 0 2px}.dl .sub{color:#6b7a8c;font-size:13px;margin-bottom:18px}
.urlmini{font-family:ui-monospace,monospace;font-size:12px;color:#5a86b8;margin-bottom:14px;overflow-x:auto;white-space:nowrap}
.filecard{display:flex;align-items:center;gap:15px;border:1px solid #1b2a3c;background:linear-gradient(180deg,#0f1826,#0b1220);border-radius:14px;padding:16px 18px;margin-bottom:16px}
.fi{width:48px;height:48px;border-radius:11px;background:linear-gradient(135deg,#1769c0,#0f3f78);display:flex;align-items:center;justify-content:center;font-weight:800;color:#bcd9ff;font-size:12px;flex:none}
.fname{font-weight:600}.fmeta{color:#6b7a8c;font-size:12.5px}
.dlbtn{margin-left:auto;background:#1769c0;color:#eaf3ff;border:0;border-radius:9px;padding:9px 16px;font-weight:600}
.body-out{border:1px solid #1b2a3c;background:#070c14;border-radius:12px;padding:14px 16px;white-space:pre-wrap;word-break:break-word;
  font-family:ui-monospace,monospace;font-size:12.6px;color:#9fb0c0;max-height:440px;overflow:auto}
.lbl{color:#6b7a8c;font-size:11.5px;letter-spacing:.6px;text-transform:uppercase;margin:0 0 7px}
.sf button{background:#1769c0;color:#eaf3ff}
.climb{color:#6b7a8c}
';
doc_open('File Download', $css);
echo '<div class="dl"><h1>Downloads</h1><div class="sub">Grab a file from the downloads area.</div>';
echo '<div class="urlmini">'.current_url().'</div>';
echo '<div class="filecard"><div class="fi">FILE</div>';
echo '<div><div class="fname">'.htmlspecialchars(($val ?: 'home').'.php').'</div><div class="fmeta">downloads · '.$size.'</div></div>';
echo '<button class="dlbtn" type="button">Download</button></div>';
echo try_form('file', $val, 'home');
echo '<div class="lbl" style="margin-top:16px">Preview</div><div class="body-out">'.htmlspecialchars($out).'</div>';
echo hints_block([
  'Whatever name you pass, the app always sticks a fixed extension on the end.',
  'The flag file does not end in that extension. How could you make the app ignore everything after your real target?',
  'On legacy PHP a null byte <code>%00</code> truncates the path. The flag is a <code>.flag</code> file a few folders up.',
]);
echo submit_form('download');
echo '<a class="climb" href="/">← all challenges</a>';
echo '</div>';
doc_close();
