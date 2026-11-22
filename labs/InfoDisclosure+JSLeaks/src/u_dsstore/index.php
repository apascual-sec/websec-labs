<?php
require __DIR__.'/../lib.php';
$slug = 'dsstore';
$css = ':root{--accent:#2dd4bf;--accent-d:#168f82}'
     . '.grid4{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:14px 0}'
     . '@media(max-width:620px){.grid4{grid-template-columns:repeat(2,1fr)}}'
     . '.tile{background:var(--code);border:1px solid var(--border);border-radius:10px;overflow:hidden}'
     . '.tile .thumb{height:78px;display:flex;align-items:center;justify-content:center;font-size:26px}'
     . '.tile .cap{padding:8px 10px;border-top:1px solid var(--border)}'
     . '.tile .cap .n{font-size:12px;color:var(--soft);font-family:ui-monospace,monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
     . '.tile .cap .s{font-size:10.5px;color:var(--muted)}'
     . '.sfbar{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:12px;margin-bottom:4px}'
     . '.sfbar .crumb{color:var(--soft)}';
doc_open('StudioFiles', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#06201d"/>
      <rect x="40" y="22" width="960" height="118" rx="10" fill="#0a2e2a" stroke="#168f82"/>
      <rect x="40" y="22" width="960" height="24" rx="10" fill="#0c3732"/>
      <circle cx="58" cy="34" r="4" fill="#2dd4bf"/><circle cx="72" cy="34" r="4" fill="#145249"/><circle cx="86" cy="34" r="4" fill="#145249"/>
      <?php for($i=0;$i<6;$i++){ $x=66+$i*154; ?>
      <g transform="translate(<?=$x?>,60)">
        <rect x="0" y="0" width="128" height="64" rx="6" fill="#0c3732" stroke="#145249"/>
        <path d="M14 52 L44 26 L62 42 L82 22 L114 52 Z" fill="#12423b"/>
        <circle cx="38" cy="22" r="7" fill="#2dd4bf" opacity=".6"/>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">🎨</div>
      <div><h1>StudioFiles</h1><div class="tagline">shared design assets · client deliverables</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('This folder lists only a few assets — but the directory kept an index of everything, including a file nobody linked. Find it and read the flag inside.')?>

    <div class="sfbar">📁 <span class="crumb">StudioFiles / clients / acme / deliverables</span> · 4 items</div>
    <div class="grid4">
      <div class="tile"><div class="thumb" style="background:linear-gradient(135deg,#0c3732,#12423b)">🖼️</div><div class="cap"><div class="n">logo.png</div><div class="s">240 KB</div></div></div>
      <div class="tile"><div class="thumb" style="background:linear-gradient(135deg,#123a44,#0c3732)">🖼️</div><div class="cap"><div class="n">hero-banner.jpg</div><div class="s">1.2 MB</div></div></div>
      <div class="tile"><div class="thumb" style="background:#0c3732">📁</div><div class="cap"><div class="n">assets/</div><div class="s">—</div></div></div>
      <div class="tile"><div class="thumb" style="background:linear-gradient(135deg,#2a1530,#1a0f22)">📄</div><div class="cap"><div class="n">brand-guidelines.pdf</div><div class="s">880 KB</div></div></div>
    </div>

    <?=hints_block([
      'macOS leaves a <code>.DS_Store</code> in shared folders. It records every filename in the directory — even ones not shown on the page.',
      'Grab and parse it: <code>curl -s http://127.0.0.1:8081/u_dsstore/.DS_Store -o DS_Store</code> then parse with a <code>.DS_Store</code> tool (ds_store_exp / python-dsstore).',
      'One listed name isn\'t in the grid above — a stray backup. Request it directly from <code>/u_dsstore/&lt;name&gt;</code> for the flag.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
