<?php require __DIR__.'/../lib.php';
$p = $_GET['page'] ?? 'home.php';
if (strpos($p, '..') !== false) {
    $out = "Error: invalid page reference.";
} else {
    $path = ($p !== '' && $p[0] === '/') ? $p : __DIR__.'/../pages/'.$p;  // absolute or from pages/
    $c = @file_get_contents($path);
    $out = $c === false ? (error_get_last()['message'] ?? 'Page not found.') : $c;
}
$val = $_GET['page'] ?? 'home.php';
$css = '
body{--accent:#3ddc84;--accent-d:#1f8f5f;background:#05080c}
.term{max-width:880px;margin:28px auto;padding:0 20px}
.thead{display:flex;align-items:center;gap:13px;margin-bottom:16px}
.thead h1{font-family:ui-monospace,monospace;font-size:17px;color:#eafff3;margin:0}
.thead .m{color:#4e6a5c;font-family:ui-monospace,monospace;font-size:12px}
.win{border:1px solid #14301f;border-radius:12px;background:#040a07;overflow:hidden;box-shadow:0 16px 50px rgba(0,0,0,.55)}
.win .bar{display:flex;align-items:center;gap:8px;background:#07120c;border-bottom:1px solid #14301f;padding:9px 13px}
.win .bar .d{width:11px;height:11px;border-radius:50%}
.win .bar .u{margin-left:6px;color:#4e6a5c;font-family:ui-monospace,monospace;font-size:12px;overflow-x:auto;white-space:nowrap}
.win .body{padding:16px 18px}
.prompt{color:#3ddc84;font-family:ui-monospace,monospace;font-size:12.6px;margin-bottom:10px}
.prompt .d{color:#4e6a5c}
.stdout{white-space:pre-wrap;word-break:break-word;color:#8fbfa8;font-family:ui-monospace,monospace;font-size:12.6px;
  margin-top:12px;max-height:440px;overflow:auto;border-top:1px dashed #14301f;padding-top:12px}
.tryf input{background:#061009;border-color:#14301f;color:#bfe8d4}
.tryf button{background:#0a1a10;border-color:#14301f;color:#bfe8d4}
.climb{color:#4e6a5c}
';
doc_open('Page Loader', $css);
echo '<div class="term">';
echo '<div class="thead"><div class="fbadge">&gt;_</div><div><h1>loader</h1><div class="m">internal page include service · v1.4</div></div></div>';
echo objective('Read the file at <code>/flags/load.flag</code>.');
echo '<div class="win"><div class="bar"><span class="d" style="background:#e0665a"></span><span class="d" style="background:#e0a54a"></span><span class="d" style="background:#3ddc84"></span><span class="u">'.current_url().'</span></div><div class="body">';
echo '<div class="prompt"><span class="d">loader $</span> include --page</div>';
echo try_form('page', $val, 'home.php');
echo '<div class="stdout">'.htmlspecialchars($out).'</div>';
echo hints_block([
  'This feature reads a page for you. What if you hand it a full path from the filesystem root instead of a page name?',
  'It refuses anything containing <code>..</code>, but it never pins you to a base folder.',
  'Point it at an absolute path — <code>/etc/passwd</code> proves it works. The flag sits under <code>/flags/</code>.',
]);
echo submit_form('load');
echo '<a class="climb" href="/">← all challenges</a>';
echo '</div></div></div>';
doc_close();
