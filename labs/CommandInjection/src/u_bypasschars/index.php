<?php
require __DIR__.'/../lib.php';
$slug = 'bypasschars';
$out = null; $rejected = false;

// --- status monitor: curls the target and reflects the HTTP code. A regex blocks the
// usual separators ; | & — but not a newline, which also starts a new command. ---
if (isset($_GET['target']) && $_GET['target'] !== '') {
    $t = $_GET['target'];
    if (preg_match('/[;|&]/', $t)) {
        $rejected = true;                        // blocked: ; | &
    } else {
        $out = run_sh("curl -s -m 3 -o /dev/null -w 'HTTP %{http_code}' ".$t." 2>&1");
    }
}

$css = ':root{--accent:#22d3ee;--accent-d:#0e8d9c}'
     . '.mon{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:14px 0}'
     . '.mon .s{background:var(--code);border:1px solid var(--border);border-radius:11px;padding:12px 13px}'
     . '.mon .s .u{font-family:ui-monospace,monospace;font-size:12px;color:var(--soft)}'
     . '.mon .s .b{display:inline-block;margin-top:7px;font-size:11px;padding:2px 9px;border-radius:12px;color:var(--good);border:1px solid #1f8f5f;background:#0e2119}'
     . '.mon .s .b.down{color:var(--red);border-color:#4a2420;background:#1f1310}';
doc_open('StatusBot', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#06222a"/>
      <polyline points="0,120 90,118 100,60 112,120 260,120 270,40 284,120 520,120 530,86 544,120 780,120 792,54 806,120 1040,120"
        fill="none" stroke="#22d3ee" stroke-width="2.4"/>
      <polyline points="0,120 90,118 100,60 112,120 260,120 270,40 284,120 520,120 530,86 544,120 780,120 792,54 806,120 1040,120"
        fill="#22d3ee" opacity=".08"/>
      <?php foreach([[150,70,'up'],[400,88,'up'],[650,60,'up'],[900,104,'down']] as [$x,$y,$st]){ ?>
      <circle cx="<?=$x?>" cy="<?=$y?>" r="6" fill="<?=$st==='up'?'#22d3ee':'#e0665a'?>"/>
      <?php } ?>
      <text x="40" y="34" fill="#5fcfe0" font-family="monospace" font-size="13">uptime · 99.94%</text>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">▲</div>
      <div><h1>StatusBot</h1><div class="tagline">is your endpoint up? check its status code</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The target is curled and its HTTP code reflected, but the separators <code>; | &amp;</code> are filtered. Start a second command another way and read <code>/flags/bypasschars.flag</code>.')?>

    <div class="mon">
      <?php foreach([['api.lan','up'],['cdn.lan','up'],['auth.lan','up'],['pay.lan','down']] as [$u,$st]){ ?>
      <div class="s"><div class="u"><?=$u?></div><span class="b <?=$st==='down'?'down':''?>"><?=$st==='down'?'503':'200'?></span></div>
      <?php } ?>
    </div>

    <form class="uform" method="get">
      <input type="text" name="target" placeholder="host or URL to check — e.g. api.lan"
             value="<?=htmlspecialchars($_GET['target'] ?? '')?>">
      <button class="btn">Check status</button>
    </form>

    <?php if ($rejected): ?>
      <div class="result bad">Blocked: <code>;</code>, <code>|</code> and <code>&amp;</code> are not allowed in the target.</div>
    <?php elseif ($out !== null): ?>
      <?=out_panel(rtrim((string)$out), 'status')?>
    <?php endif; ?>

    <?=hints_block([
      'Only <code>; | &amp;</code> are filtered. What other character does a shell treat as the end of a command?',
      'A newline (<code>%0a</code>) separates commands too, and the regex here never looks for it.',
      'e.g. <code>target=127.0.0.1%0acat /flags/bypasschars.flag</code> — the second line runs after the curl.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
