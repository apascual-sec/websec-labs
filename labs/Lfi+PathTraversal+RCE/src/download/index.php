<?php require __DIR__.'/../lib.php';
$f = $_GET['file'] ?? 'home';
$path = __DIR__.'/../pages/'.$f.'.php';
if (($z = strpos($path, "\0")) !== false) $path = substr($path, 0, $z);
$c = @file_get_contents($path);
$out = $c === false ? (error_get_last()['message'] ?? 'File not found.') : $c;
$val = $_GET['file'] ?? '';
$size = $c === false ? '—' : number_format(strlen($c)).' B';
$css = '
body{--accent:#4a9eff;--accent-d:#1769c0;background:#070b12}
.dl{max-width:780px;margin:30px auto;padding:0 20px}
.dhead{display:flex;align-items:center;gap:13px;margin-bottom:16px}
.dhead h1{font-size:21px;margin:0}.dhead .s{color:#6b7a8c;font-size:12.5px}
.urlmini{font-family:ui-monospace,monospace;font-size:12px;color:#5a86b8;margin:0 0 16px;overflow-x:auto;white-space:nowrap}
.filecard{display:flex;align-items:center;gap:15px;border:1px solid #1b2a3c;background:linear-gradient(180deg,#101a28,#0b1220);
  border-radius:14px;padding:16px 18px;margin-bottom:16px;box-shadow:0 10px 30px rgba(0,0,0,.35)}
.fi{width:50px;height:50px;border-radius:12px;background:linear-gradient(135deg,#4a9eff,#0f3f78);display:flex;align-items:center;
  justify-content:center;font-weight:800;color:#eaf3ff;font-size:11px;flex:none;box-shadow:0 6px 16px rgba(23,105,192,.4)}
.fname{font-weight:600}.fmeta{color:#6b7a8c;font-size:12.5px}
.prog{height:5px;border-radius:4px;background:#14233a;margin-top:8px;overflow:hidden}
.prog i{display:block;height:100%;width:100%;background:linear-gradient(90deg,#4a9eff,#1769c0)}
.dlbtn{margin-left:auto;background:#1769c0;color:#eaf3ff;border:0;border-radius:9px;padding:10px 18px;font-weight:600;align-self:center}
.lbl{color:#6b7a8c;font-size:11.5px;letter-spacing:.6px;text-transform:uppercase;margin:0 0 7px}
.body-out{border:1px solid #1b2a3c;background:#060b13;border-radius:12px;padding:14px 16px;white-space:pre-wrap;word-break:break-word;
  font-family:ui-monospace,monospace;font-size:12.6px;color:#9fb0c0;max-height:420px;overflow:auto}
.climb{color:#6b7a8c}
';
doc_open('File Download', $css);
echo '<div class="dl">';
echo '<div class="dhead"><div class="fbadge">⇩</div><div><h1>Downloads</h1><div class="s">Grab a file from the downloads area</div></div></div>';
echo objective('Read the flag at <code>/flags/download.flag</code> — it lives outside the downloads folder and has no <code>.php</code> extension.');
echo '<div class="urlmini">'.current_url().'</div>';
echo '<div class="filecard"><div class="fi">FILE</div>';
echo '<div style="flex:1"><div class="fname">'.htmlspecialchars(($val ?: 'home').'.php').'</div><div class="fmeta">downloads · '.$size.'</div><div class="prog"><i></i></div></div>';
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
