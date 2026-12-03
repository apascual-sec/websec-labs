<?php
require __DIR__.'/../lib.php';
$slug = 'sourcemap';
$css = ':root{--accent:#60a5fa;--accent-d:#2f6fc4}'
     . '.kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:14px 0}'
     . '.kpi{background:var(--code);border:1px solid var(--border);border-radius:10px;padding:12px 14px}'
     . '.kpi .l{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px}'
     . '.kpi .v{font-size:23px;font-weight:700;margin-top:3px;font-family:ui-monospace,monospace}'
     . '.kpi .d{font-size:11.5px;color:var(--accent);margin-top:2px}'
     . '.panel2b{background:var(--code);border:1px solid var(--border);border-radius:10px;padding:14px}'
     . '.panel2b .h{font-size:12px;color:var(--muted);margin-bottom:8px}';
doc_open('DashKit', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#0b1626"/>
      <!-- line panel -->
      <rect x="40" y="24" width="440" height="112" rx="9" fill="#12233c" stroke="#2f6fc4"/>
      <polyline points="60,118 110,92 160,104 210,70 260,86 310,54 360,74 410,46 460,62" fill="none" stroke="#60a5fa" stroke-width="2.5"/>
      <polyline points="60,126 110,118 160,120 210,104 260,112 310,96 360,108 410,92 460,100" fill="none" stroke="#2f6fc4" stroke-width="2" opacity=".7"/>
      <!-- bars panel -->
      <rect x="500" y="24" width="250" height="112" rx="9" fill="#12233c" stroke="#2f6fc4"/>
      <?php for($b=0;$b<7;$b++){ $h=[40,62,34,78,50,70,44][$b]; ?><rect x="<?=520+$b*30?>" y="<?=124-$h?>" width="18" height="<?=$h?>" rx="2" fill="#1d3a5c"/><?php } ?>
      <!-- donut panel -->
      <rect x="770" y="24" width="230" height="112" rx="9" fill="#12233c" stroke="#2f6fc4"/>
      <circle cx="885" cy="80" r="34" fill="none" stroke="#1d3a5c" stroke-width="12"/>
      <circle cx="885" cy="80" r="34" fill="none" stroke="#60a5fa" stroke-width="12" stroke-dasharray="150 214" transform="rotate(-90 885 80)"/>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">▦</div>
      <div><h1>DashKit</h1><div class="tagline">analytics dashboard · realtime metrics</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The build shipped its source map. Recover the original front-end source, find the internal route and key hidden in it, and read the flag.')?>

    <div class="kpis">
      <div class="kpi"><div class="l">Active users</div><div class="v">18,204</div><div class="d">▲ 12.4%</div></div>
      <div class="kpi"><div class="l">Revenue (MTD)</div><div class="v">$42.8k</div><div class="d">▲ 6.1%</div></div>
      <div class="kpi"><div class="l">Conversion</div><div class="v">3.9%</div><div class="d">▲ 0.4pt</div></div>
    </div>
    <div class="panel2b"><div class="h">Sessions · last 30 days</div>
      <svg viewBox="0 0 760 90" width="100%" height="90"><polyline points="0,70 70,52 140,60 210,38 280,48 350,28 420,44 490,22 560,36 630,16 700,30 760,20" fill="none" stroke="#60a5fa" stroke-width="2.5"/></svg>
    </div>

    <?=hints_block([
      'The bundle <code>/u_sourcemap/app.js</code> ends with a <code>//# sourceMappingURL=</code> comment. That <code>.map</code> can rebuild the original source.',
      'Pull it and read the original code: <code>curl -s .../app.js.map | jq -r \'.sourcesContent[]\'</code> (or <code>sourcemapper</code>). It contains an internal route and a key that aren\'t in the shipped bundle.',
      'Use them: <code>/u_sourcemap/report.php?key=rk_2e6b94c7</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<script src="/u_sourcemap/app.js"></script>
<?php doc_close();
