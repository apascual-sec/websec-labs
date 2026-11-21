<?php require __DIR__.'/../lib.php';
$s = $_GET['src'] ?? 'pages/home.php';
chdir('/var/www/html');
ob_start();
include($s);
$out = ob_get_clean();
$val = $_GET['src'] ?? '';
$css = '
body{--accent:#e05aa8;--accent-d:#b23a80;background:#120813}
.ts{max-width:880px;margin:30px auto;padding:0 20px}
.thead{display:flex;align-items:center;gap:13px;margin-bottom:16px}
.thead .fbadge{background:linear-gradient(135deg,#e05aa8,#8b5cf6);color:#1a0612}
.thead h1{font-size:21px;margin:0;background:linear-gradient(90deg,#e05aa8,#8b5cf6);-webkit-background-clip:text;background-clip:text;color:transparent}
.thead .s{color:#9a7a92;font-size:12.5px}
.swatches{display:flex;gap:10px;margin-bottom:18px}
.sw{width:56px;height:56px;border-radius:13px;border:1px solid #3a2436;box-shadow:0 8px 20px rgba(0,0,0,.35)}
.panel2{border:1px solid #3a2436;border-radius:16px;background:linear-gradient(180deg,#1d101b,#140a13);padding:18px 20px;box-shadow:0 14px 40px rgba(0,0,0,.4)}
.src{display:flex;gap:8px;margin-bottom:14px}
.src input{flex:1;background:#0f0810;border:1px solid #3a2436;color:#f3daec;border-radius:9px;padding:10px 12px;font-family:ui-monospace,monospace;font-size:12.5px;outline:none}
.src input:focus{border-color:#b23a80}
.src button{background:linear-gradient(90deg,#e05aa8,#8b5cf6);color:#1a0612;border:0;border-radius:9px;padding:10px 17px;font-weight:700;cursor:pointer}
.url{font-family:ui-monospace,monospace;font-size:11.5px;color:#7a5870;margin-bottom:8px;overflow-x:auto;white-space:nowrap}
.lbl{color:#9a7a92;font-size:11.5px;letter-spacing:.6px;text-transform:uppercase;margin:0 0 7px}
.pv{border:1px solid #3a2436;background:#0f0810;border-radius:10px;padding:14px 16px;font-family:ui-monospace,monospace;
  font-size:12.4px;color:#d7b4cc;white-space:pre-wrap;word-break:break-word;max-height:400px;overflow:auto}
.climb{color:#7a5870}
';
doc_open('Theme Proxy', $css);
echo '<div class="ts">';
echo '<div class="thead"><div class="fbadge">✦</div><div><h1>Theme Store</h1><div class="s">Apply a theme by loading it from a source</div></div></div>';
echo objective('Get command execution and read the <code>RFI_FLAG</code> environment variable.');
echo '<div class="swatches">';
foreach (['#e05aa8','#8b5cf6','#35c4c4','#4a9eff','#e0a54a'] as $col)
    echo '<div class="sw" style="background:linear-gradient(135deg,'.$col.',#00000040)"></div>';
echo '</div>';
echo '<div class="panel2"><form method="get" class="src"><input name="src" value="'.htmlspecialchars($val).'" placeholder="theme source…" autocomplete="off"><button>Apply</button></form>';
echo '<div class="url">'.current_url().'</div>';
echo '<div class="lbl">Preview</div><div class="pv">'.htmlspecialchars($out).'</div>';
echo hints_block([
  'It executes what it loads, and remote sources are allowed (<code>allow_url_include</code>).',
  'You do not even need to host a file — a wrapper can carry your PHP inline.',
  'Use <code>data://text/plain;base64,&lt;payload&gt;</code> where the payload runs <code>$_GET[&#39;c&#39;]</code>, then pass your command via <code>&amp;c=</code>. The flag is in the environment.',
]);
echo submit_form('theme');
echo '<a class="climb" href="/">← all challenges</a></div></div>';
doc_close();
