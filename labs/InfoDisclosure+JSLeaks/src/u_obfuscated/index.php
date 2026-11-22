<?php
require __DIR__.'/../lib.php';
$slug = 'obfuscated';
$css = ':root{--accent:#a3e635;--accent-d:#6a9417}'
     . '.tick{background:var(--code);border:1px solid var(--border);border-radius:12px;padding:16px 18px;margin:14px 0}'
     . '.tick .top{display:flex;align-items:center;gap:10px}'
     . '.tick .coin{width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent-d));display:flex;align-items:center;justify-content:center;color:#0a0e14;font-weight:800}'
     . '.tick .px{font-size:26px;font-weight:700;margin-left:auto;font-family:ui-monospace,monospace}'
     . '.tick .up{color:var(--accent);font-size:12.5px}'
     . '.row2{display:flex;justify-content:space-between;border-top:1px solid var(--border);padding:8px 0;font-size:12.5px;color:var(--soft)}'
     . '.row2:last-child{padding-bottom:0}.row2 .g{color:var(--accent)}.row2 .r{color:#f87171}';
doc_open('CryptoWidget', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#131a06"/>
      <?php foreach([20,60,100] as $gy) echo "<line x1=\"0\" y1=\"$gy\" x2=\"1040\" y2=\"$gy\" stroke=\"#1e2a0c\"/>"; ?>
      <?php
      // deterministic candlesticks
      $cx=[[40,70,110,30],[90,100,120,60],[140,55,80,20],[190,80,95,45],[240,40,65,10],[290,70,90,35],[340,30,50,8],[390,60,78,28],
           [440,45,70,18],[490,85,100,50],[540,35,58,12],[590,65,85,30],[640,25,45,6],[690,55,72,22],[740,40,62,14],[790,78,96,40],
           [840,30,52,10],[890,60,80,26],[940,22,42,5],[990,50,68,20]];
      foreach($cx as [$x,$o,$hi,$lo]){ $up=$o<$hi; $col=$up?'#a3e635':'#4a6418';
        $top=min($o,$hi-$lo); $bot=max($o,$hi-$lo);
        echo "<line x1=\"$x\" y1=\"".($hi-$lo-14)."\" x2=\"$x\" y2=\"".($hi+6)."\" stroke=\"$col\" stroke-width=\"1.2\"/>";
        echo "<rect x=\"".($x-5)."\" y=\"$o\" width=\"10\" height=\"".max(6,$hi-$o)."\" rx=\"1\" fill=\"$col\"/>"; }
      ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">◪</div>
      <div><h1>CryptoWidget</h1><div class="tagline">embeddable price ticker · live market data</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The widget pulls its data from an endpoint, but the code is obfuscated to hide it. Decode it, recover the endpoint and token, and read the flag.')?>

    <div class="tick">
      <div class="top"><div class="coin">฿</div><div><div style="font-size:14px;color:var(--text)">Bitcoin</div><div class="muted" style="font-size:11.5px">BTC / USD</div></div>
        <div class="px">$67,214<div class="up" style="text-align:right">▲ 2.41%</div></div></div>
      <div style="margin-top:10px">
        <svg viewBox="0 0 400 44" width="100%" height="44"><polyline points="0,34 40,28 80,30 120,18 160,24 200,12 240,20 280,8 320,16 360,6 400,12" fill="none" stroke="#a3e635" stroke-width="2"/></svg>
      </div>
      <div class="row2"><span>Ethereum · ETH</span><span>$3,489 <span class="g">▲ 1.2%</span></span></div>
      <div class="row2"><span>Solana · SOL</span><span>$182 <span class="r">▼ 0.8%</span></span></div>
    </div>

    <?=hints_block([
      'The page loads <code>/u_obfuscated/widget.js</code>. It\'s obfuscated, but obfuscation only hides strings — they\'re still recoverable.',
      'Look for <code>atob("…")</code> (base64) and <code>\\x</code> hex escapes, and for an array of strings referenced by index. Decode them: the base64 is the path, the hex is the token.',
      'Decoded it\'s <code>/u_obfuscated/data.php?t=wgt_9a3f12c8</code>. Request it for the flag.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<script src="/u_obfuscated/widget.js"></script>
<?php doc_close();
