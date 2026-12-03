<?php
require __DIR__.'/../lib.php';
$slug = 'verbose';
$css = ':root{--accent:#f87171;--accent-d:#bf4444}'
     . '.pd{display:grid;grid-template-columns:150px 1fr;gap:16px;margin:14px 0}'
     . '@media(max-width:620px){.pd{grid-template-columns:1fr}}'
     . '.pimg{height:150px;border-radius:10px;background:linear-gradient(135deg,#2b1111,#3a1717);display:flex;align-items:center;justify-content:center;font-size:44px}'
     . '.pd h3{margin:0 0 4px;font-size:17px;color:var(--text)}'
     . '.pd .price{font-size:22px;font-weight:700;color:var(--accent);font-family:ui-monospace,monospace}'
     . '.pd .stars{color:var(--accent);font-size:13px;margin:4px 0}'
     . '.pd .stk{color:#2bd4a0;font-size:12px;margin:6px 0 12px}'
     . '.rel{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:6px}'
     . '.rel .r{background:var(--code);border:1px solid var(--border);border-radius:8px;height:60px;display:flex;align-items:center;justify-content:center;font-size:22px}';
doc_open('ShopCart', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#1f0d0d"/>
      <?php $emo=['🖱️','⌨️','🎧','🖥️','🔌','📷']; for($i=0;$i<6;$i++){ $x=40+$i*166; ?>
      <g transform="translate(<?=$x?>,24)">
        <rect x="0" y="0" width="146" height="112" rx="9" fill="#2b1111" stroke="#bf4444"/>
        <rect x="14" y="14" width="118" height="56" rx="6" fill="#3a1717"/>
        <rect x="14" y="80" width="80" height="8" rx="3" fill="#4a1d1d"/>
        <rect x="14" y="94" width="40" height="10" rx="3" fill="#f87171" opacity=".7"/>
        <rect x="104" y="90" width="28" height="16" rx="4" fill="#bf4444"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">🛒</div>
      <div><h1>ShopCart</h1><div class="tagline">everyday deals · product catalog</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The product API handles the happy path fine. Break its input until it spills a debug dump, then follow the internal wiring it leaks to the flag.')?>

    <div class="pd">
      <div class="pimg">🖱️</div>
      <div>
        <h3>Wireless Mouse</h3>
        <div class="stars">★★★★☆ <span class="muted" style="font-size:12px">(214)</span></div>
        <div class="price">$19.99</div>
        <div class="stk">● In stock — 42 left</div>
        <button class="btn">Add to cart</button>
      </div>
    </div>
    <div class="pathbox">
      <div class="row"><span class="k">Product API</span><span class="v">/u_verbose/api.php?<b>id=1</b> &nbsp;(the page fetches product details from here)</span></div>
    </div>
    <div class="rel"><div class="r">⌨️</div><div class="r">🎧</div><div class="r">🖥️</div><div class="r">🔌</div></div>

    <?=hints_block([
      'Feed the API something it doesn\'t expect. A quote, or an array: <code>/u_verbose/api.php?id[]=1</code>.',
      'In this staging deploy, errors print a debug context — it includes an internal endpoint and a token the UI never exposes.',
      'Call the leaked endpoint with the leaked token: <code>/u_verbose/internal.php?key=dbg_7c19aa</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
