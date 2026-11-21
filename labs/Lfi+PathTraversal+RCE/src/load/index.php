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
body{background:#05080c}
.term{max-width:860px;margin:30px auto;padding:0 20px}
.term h1{font-family:ui-monospace,monospace;font-size:16px;color:#2bd4a0;margin:0 0 3px}
.term .meta{color:#4e6a5c;font-family:ui-monospace,monospace;font-size:12px;margin-bottom:16px}
.win{border:1px solid #14301f;border-radius:10px;background:#040a07;overflow:hidden;box-shadow:0 12px 44px rgba(0,0,0,.55)}
.win .bar{background:#07120c;border-bottom:1px solid #14301f;padding:9px 13px;font-family:ui-monospace,monospace;font-size:12px;color:#4e6a5c;overflow-x:auto;white-space:nowrap}
.win .body{padding:16px}
.prompt{color:#2bd4a0;font-family:ui-monospace,monospace;font-size:12.6px;margin-bottom:8px}
.prompt .d{color:#4e6a5c}
.stdout{white-space:pre-wrap;word-break:break-word;color:#8fbfa8;font-family:ui-monospace,monospace;font-size:12.6px;margin-top:12px;max-height:460px;overflow:auto;border-top:1px dashed #14301f;padding-top:12px}
.tryf input{background:#061009;border-color:#14301f;color:#9fe8c7}
.tryf button{background:#0a1a10;border-color:#14301f;color:#9fe8c7}
.sf input[name=flag]{background:#061009;border-color:#14301f}
.climb{color:#4e6a5c}
';
doc_open('Page Loader', $css);
echo '<div class="term"><h1>loader</h1><div class="meta">internal page include service · v1.4</div>';
echo '<div class="win"><div class="bar">'.current_url().'</div><div class="body">';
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
