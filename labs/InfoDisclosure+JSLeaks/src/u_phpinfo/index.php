<?php
require __DIR__.'/../lib.php';
$slug = 'phpinfo';
$css = ':root{--accent:#818cf8;--accent-d:#4c54c0}'
     . '.gauges{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:14px 0}'
     . '.ga{background:var(--code);border:1px solid var(--border);border-radius:10px;padding:12px 14px}'
     . '.ga .l{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px}'
     . '.ga .v{font-size:22px;font-weight:700;margin:3px 0;font-family:ui-monospace,monospace}'
     . '.ga .bar{height:6px;border-radius:3px;background:#1a1d44;overflow:hidden}'
     . '.ga .bar i{display:block;height:100%;background:linear-gradient(90deg,var(--accent),var(--accent-d))}'
     . '.panel2b{background:var(--code);border:1px solid var(--border);border-radius:10px;padding:14px}'
     . '.panel2b .h{font-size:12px;color:var(--muted);margin-bottom:8px}';
doc_open('OpsHub', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#0f1030"/>
      <rect x="40" y="24" width="560" height="112" rx="9" fill="#171a44" stroke="#4c54c0"/>
      <?php foreach([54,84,114] as $gy) echo "<line x1=\"60\" y1=\"$gy\" x2=\"580\" y2=\"$gy\" stroke=\"#222659\"/>"; ?>
      <polyline points="60,110 120,84 180,96 240,62 300,80 360,50 420,70 480,42 540,60 580,48" fill="none" stroke="#818cf8" stroke-width="2.5"/>
      <polyline points="60,120 120,106 180,112 240,92 300,104 360,86 420,98 480,80 540,94 580,84" fill="none" stroke="#4c54c0" stroke-width="2" opacity=".6"/>
      <?php for($i=0;$i<3;$i++){ $x=700+$i*110; $pct=[70,45,88][$i]; ?>
      <g transform="translate(<?=$x?>,80)">
        <circle r="34" fill="none" stroke="#222659" stroke-width="8"/>
        <circle r="34" fill="none" stroke="#818cf8" stroke-width="8" stroke-dasharray="<?=round(214*$pct/100)?> 214" transform="rotate(-90)"/>
        <text y="5" text-anchor="middle" font-size="15" fill="#c9d4df" font-family="monospace"><?=$pct?>%</text>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">📊</div>
      <div><h1>OpsHub</h1><div class="tagline">server monitoring · uptime &amp; metrics</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('A developer left a diagnostics page public. It leaks the server environment, including an internal token. Use it to reach the internal metrics endpoint and read the flag.')?>

    <div class="gauges">
      <div class="ga"><div class="l">CPU load</div><div class="v">38%</div><div class="bar"><i style="width:38%"></i></div></div>
      <div class="ga"><div class="l">Memory</div><div class="v">6.1 / 16 GB</div><div class="bar"><i style="width:38%"></i></div></div>
      <div class="ga"><div class="l">Uptime</div><div class="v">42d 06h</div><div class="bar"><i style="width:92%"></i></div></div>
    </div>
    <div class="files">
      <div class="f"><span class="fi">🟢</span><span class="fn">web-01</span><span class="fs">up · 42d · 38% cpu</span></div>
      <div class="f"><span class="fi">🟢</span><span class="fn">db-01</span><span class="fs">up · 42d · 51% cpu</span></div>
      <div class="f"><span class="fi">🟡</span><span class="fn">cache-01</span><span class="fs">degraded · high memory</span></div>
    </div>

    <?=hints_block([
      'Diagnostics pages hide under predictable names. Try <code>/u_phpinfo/info.php</code> (also <code>phpinfo.php</code>, <code>test.php</code>).',
      'In the phpinfo output, scroll to the Environment / <code>$_ENV</code> section. One variable is an internal API token (<code>OPS_INTERNAL_TOKEN</code>).',
      'Use it: <code>/u_phpinfo/internal.php?token=&lt;value&gt;</code> for the flag.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
