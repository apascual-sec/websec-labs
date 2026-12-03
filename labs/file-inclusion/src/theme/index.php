<?php require __DIR__.'/../lib.php';
$s = $_GET['src'] ?? 'pages/home.php';
chdir('/var/www/html');
ob_start();
include($s);
$out = ob_get_clean();
$val = $_GET['src'] ?? '';

// Theme palette — each swatch is a real two-tone theme the page can switch to.
$themes = [
  ['#e05aa8','#8b5cf6','#b23a80'],  // rose
  ['#8b5cf6','#6366f1','#6d28d9'],  // violet
  ['#2dd4bf','#22d3ee','#0e8d82'],  // teal
  ['#4a9eff','#60a5fa','#2f6fc4'],  // blue
  ['#fbbf24','#f59e0b','#b4870f'],  // amber
];

$css = '
:root{--t1:#e05aa8;--t2:#8b5cf6;--td:#b23a80}
body{--accent:var(--t1);--accent-d:var(--td);background:#120813}
.ts{max-width:880px;margin:30px auto;padding:0 20px}
.thead{display:flex;align-items:center;gap:13px;margin-bottom:16px}
.thead .fbadge{background:linear-gradient(135deg,var(--t1),var(--t2));color:#1a0612}
.thead h1{font-size:21px;margin:0;background:linear-gradient(90deg,var(--t1),var(--t2));-webkit-background-clip:text;background-clip:text;color:transparent}
.thead .s{color:#9a7a92;font-size:12.5px}
.swatches{display:flex;gap:12px;margin-bottom:18px}
.sw{width:56px;height:56px;border-radius:14px;border:1px solid #3a2436;box-shadow:0 8px 20px rgba(0,0,0,.35);cursor:pointer;transition:transform .15s,box-shadow .15s;position:relative}
.sw:hover{transform:translateY(-3px)}
.sw.on{outline:2px solid #fff;outline-offset:2px}
.sw.on::after{content:"\2713";position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:18px;text-shadow:0 1px 3px rgba(0,0,0,.6)}
.panel2{border:1px solid #3a2436;border-radius:16px;background:linear-gradient(180deg,#1d101b,#140a13);padding:18px 20px;box-shadow:0 14px 40px rgba(0,0,0,.4)}
.src{display:flex;gap:8px;margin-bottom:14px}
.src input{flex:1;background:#0f0810;border:1px solid #3a2436;color:#f3daec;border-radius:9px;padding:10px 12px;font-family:ui-monospace,monospace;font-size:12.5px;outline:none;transition:.15s}
.src input:focus{border-color:var(--td);box-shadow:0 0 0 3px #ffffff12}
.src button{background:linear-gradient(90deg,var(--t1),var(--t2));color:#1a0612;border:0;border-radius:9px;padding:10px 17px;font-weight:700;cursor:pointer;transition:.15s}
.src button:hover{filter:brightness(1.08)}
.url{font-family:ui-monospace,monospace;font-size:11.5px;color:#7a5870;margin-bottom:8px;overflow-x:auto;white-space:nowrap}
.lbl{color:#9a7a92;font-size:11.5px;letter-spacing:.6px;text-transform:uppercase;margin:0 0 7px}
.pv{border:1px solid #3a2436;background:#0f0810;border-radius:10px;padding:14px 16px;font-family:ui-monospace,monospace;
  font-size:12.4px;color:#d7b4cc;white-space:pre-wrap;word-break:break-word;max-height:400px;overflow:auto}
.climb{color:#7a5870}
';
doc_open('Theme Proxy', $css);
echo '<div class="ts">';
echo '<div class="thead"><div class="fbadge">✦</div><div><h1>Theme Store</h1><div class="s">Pick a theme below, or apply one from a source</div></div></div>';
echo objective('Get command execution and read the <code>RFI_FLAG</code> environment variable.');
echo '<div class="swatches">';
foreach ($themes as $i => [$a,$b,$d])
    echo '<div class="sw'.($i===0?' on':'').'" data-t1="'.$a.'" data-t2="'.$b.'" data-td="'.$d.'" '
        .'style="background:linear-gradient(135deg,'.$a.','.$b.')"></div>';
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
echo '<script>
document.querySelectorAll(".sw").forEach(function(s){
  s.addEventListener("click",function(){
    var r=document.documentElement.style;
    r.setProperty("--t1",s.dataset.t1);
    r.setProperty("--t2",s.dataset.t2);
    r.setProperty("--td",s.dataset.td);
    document.querySelectorAll(".sw").forEach(function(x){x.classList.remove("on");});
    s.classList.add("on");
  });
});
</script>';
doc_close();
