<?php require __DIR__.'/../lib.php';
$m = $_GET['module'] ?? 'pages/home.php';
if (strpos($m, '://') !== false) {
    $out = "Error: remote modules are disabled.";
} else {
    chdir('/var/www/html');
    ob_start();
    include($m);
    $out = ob_get_clean();
}
$val = $_GET['module'] ?? '';
$css = '
body{background:#07120d}
.mk{max-width:900px;margin:30px auto;padding:0 20px}
.mk h1{font-size:21px;margin:0 0 2px}.mk .sub{color:#6a8a7c;font-size:13px;margin-bottom:18px}
.plugins{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;margin-bottom:18px}
.plug{border:1px solid #14301f;background:#0a1a11;border-radius:12px;padding:13px 14px}
.plug .ic{width:30px;height:30px;border-radius:8px;background:linear-gradient(135deg,#2bd4a0,#17805a);margin-bottom:9px}
.plug .n{font-weight:600;font-size:13.5px}.plug .v{color:#6a8a7c;font-size:11.5px}
.plug .ins{margin-top:9px;font-size:11px;color:#2bd4a0;border:1px solid #1f8f5f;border-radius:6px;padding:4px 0;text-align:center}
.loader{display:flex;gap:8px;margin-bottom:14px}
.loader input{flex:1;background:#061009;border:1px solid #14301f;color:#bfe8d4;border-radius:8px;padding:9px 12px;font-family:ui-monospace,monospace;font-size:12.5px;outline:none}
.loader button{background:#0f2a1c;border:1px solid #1f8f5f;color:#2bd4a0;border-radius:8px;padding:9px 16px;cursor:pointer}
.url{font-family:ui-monospace,monospace;font-size:11.5px;color:#4e6a5c;margin-bottom:8px;overflow-x:auto;white-space:nowrap}
.mout{border:1px solid #14301f;background:#040a07;border-radius:10px;padding:14px 16px;font-family:ui-monospace,monospace;
  font-size:12.4px;color:#9fd0b8;white-space:pre-wrap;word-break:break-word;max-height:420px;overflow:auto}
.lbl{color:#6a8a7c;font-size:11.5px;letter-spacing:.6px;text-transform:uppercase;margin:0 0 7px}
.sf button{background:#2bd4a0;color:#06281d}
.climb{color:#6a8a7c}
';
doc_open('Plugin Loader', $css);
echo '<div class="mk"><h1>Plugin Marketplace</h1><div class="sub">Load a module into the running app.</div>';
echo '<div class="plugins">';
foreach (['analytics'=>'2.1','backup'=>'1.0','seo-kit'=>'3.4','cache'=>'0.9'] as $n=>$v)
    echo '<div class="plug"><div class="ic"></div><div class="n">'.$n.'</div><div class="v">v'.$v.'</div><div class="ins">installed</div></div>';
echo '</div>';
echo '<form method="get" class="loader"><input name="module" value="'.htmlspecialchars($val).'" placeholder="module name…" autocomplete="off"><button>Load module</button></form>';
echo '<div class="url">'.current_url().'</div>';
echo '<div class="lbl">Module output</div><div class="mout">'.htmlspecialchars($out).'</div>';
echo hints_block([
  'It executes whatever it includes, and stream wrappers are blocked — so you need a real file on disk that already holds your code.',
  'What does the server write on every single request, including a value you fully control? (think request headers)',
  'Put PHP in your User-Agent so it lands in the access log, then include <code>/var/log/apache2/access.log</code> and run commands with <code>&amp;c=</code>.',
]);
echo submit_form('plugins');
echo '<a class="climb" href="/">← all challenges</a>';
echo '</div>';
doc_close();
