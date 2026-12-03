<?php
require __DIR__.'/../lib.php';
$slug = 'bypasswords';
$out = null; $rejected = false;

// --- word counter: runs `wc -w samples/<file>` and reflects the output. A naive filter
// strips requests containing spaces or a few blacklisted words. Reflected output + a
// weak denylist = a filter-bypass exercise. ---
if (isset($_GET['file']) && $_GET['file'] !== '') {
    $f = $_GET['file'];
    if (preg_match('/[ \t]|cat|flag|etc|bin|passwd/i', $f)) {
        $rejected = true;                       // blocked: space/tab or a banned word
    } else {
        $out = run_sh("wc -w samples/".$f." 2>&1");
    }
}

$css = ':root{--accent:#a378ff;--accent-d:#7b4fd8}'
     . '.stat{display:flex;gap:11px;margin:14px 0}'
     . '.stat .c{flex:1;background:var(--code);border:1px solid var(--border);border-radius:11px;padding:13px 15px;text-align:center}'
     . '.stat .c .n{font-size:24px;font-weight:800}.stat .c .l{font-size:11px;color:var(--muted);margin-top:2px}'
     . '.deny{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}'
     . '.deny span{font-size:11px;font-family:ui-monospace,monospace;color:var(--red);border:1px solid #4a2420;background:#1f1310;border-radius:6px;padding:3px 9px}';
doc_open('WordCount', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#140e24"/>
      <g transform="translate(60,26)">
        <rect x="0" y="0" width="150" height="112" rx="9" fill="#1a1234" stroke="#7b4fd8"/>
        <?php for($i=0;$i<6;$i++){ ?><rect x="15" y="<?=14+$i*15?>" width="<?=120-($i*13)%70?>" height="6" rx="3" fill="#3a2a66"/><?php } ?>
      </g>
      <?php $words=['summary','revenue','regions','churn','stable','growth','export','tokens','cost','docs'];
      foreach($words as $i=>$w){ $x=270+($i%5)*150; $y=40+intdiv($i,5)*60; $s=11+($i*3)%9; ?>
      <text x="<?=$x?>" y="<?=$y?>" fill="#a378ff" font-family="monospace" font-size="<?=$s+9?>" opacity="<?=0.5+($i%4)*0.12?>"><?=$w?></text>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">#</div>
      <div><h1>WordCount</h1><div class="tagline">quick word stats for a sample file</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The filename is dropped into <code>wc -w samples/&lt;file&gt;</code> and the output comes back. A filter strips spaces and some words — get past it and read <code>/flags/bypasswords.flag</code>.')?>

    <div class="stat">
      <div class="c"><div class="n">5</div><div class="l">files</div></div>
      <div class="c"><div class="n">18</div><div class="l">words</div></div>
      <div class="c"><div class="n">112</div><div class="l">chars</div></div>
    </div>

    <form class="uform" method="get">
      <input type="text" name="file" placeholder="file in samples/ — e.g. report.txt"
             value="<?=htmlspecialchars($_GET['file'] ?? '')?>">
      <button class="btn">Count</button>
    </form>

    <?php if ($rejected): ?>
      <div class="result bad">Blocked: input contains a space or a disallowed word.
        <div class="deny"><span>space</span><span>tab</span><span>cat</span><span>flag</span><span>etc</span><span>bin</span><span>passwd</span></div>
      </div>
    <?php elseif ($out !== null): ?>
      <?=out_panel(rtrim((string)$out), 'wc output')?>
    <?php endif; ?>

    <?=hints_block([
      'No spaces allowed and words like <code>cat</code> / <code>flag</code> are banned — but only as literal strings. Both limits have well-known shell workarounds.',
      'Replace the space with <code>${IFS}</code> and split the banned words so the literal never appears: <code>c\at</code>, or read the path with wildcards (<code>?</code> matches one char).',
      'e.g. <code>file=x;c\at${IFS}/f???s/bypasswords.f?ag</code> — no space, no literal "cat" or "flag".',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
