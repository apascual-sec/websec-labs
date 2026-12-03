<?php
require __DIR__.'/../lib.php';
$slug = 'capstone';
$out = null; $err = null;
$allowed = ['web','api','worker','cache'];

// --- deploy console: the visible field (service) is allowlisted and safe. The real sink
// is a SECOND parameter that isn't in the form — `tag` — which reaches the shell. Its
// only "sanitising" is stripping spaces, so ${IFS} walks right past it. Fuzz to find it. ---
if (isset($_GET['svc']) && $_GET['svc'] !== '') {
    $svc = $_GET['svc'];
    if (!in_array($svc, $allowed, true)) {
        $err = "unknown service: ".$svc;
    } else {
        $tag = str_replace(' ', '', $_GET['tag'] ?? 'latest');   // naive: strips spaces only
        $out = run_sh("echo deploying ".$svc." tag=".$tag." 2>&1");
    }
}

$css = ':root{--accent:#6366f1;--accent-d:#4338ca}'
     . '.pipe{display:flex;align-items:center;gap:0;margin:16px 0}'
     . '.pipe .st{flex:1;text-align:center;font-size:12px;color:var(--soft);padding:9px 6px;border:1px solid var(--border);background:var(--code);position:relative}'
     . '.pipe .st:first-child{border-radius:9px 0 0 9px}.pipe .st:last-child{border-radius:0 9px 9px 0}'
     . '.pipe .st.on{color:var(--accent);border-color:var(--accent-d);background:linear-gradient(180deg,var(--tint),transparent)}'
     . '.pipe .st .d{display:block;font-size:10px;color:var(--muted);margin-top:2px}'
     . '.svc{display:flex;gap:9px;align-items:center;margin-top:12px}'
     . '.svc select{background:var(--code);border:1px solid var(--border);color:var(--text);border-radius:9px;padding:10px 13px;font-size:13px;font-family:ui-monospace,monospace}';
doc_open('OpsConsole', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#10112e"/>
      <?php $steps=['commit','build','test','stage','deploy']; foreach($steps as $i=>$s){ $x=110+$i*200; ?>
      <g transform="translate(<?=$x?>,80)">
        <circle r="26" fill="#1a1b3e" stroke="#4338ca" stroke-width="2"/>
        <circle r="26" fill="none" stroke="#6366f1" stroke-width="2" stroke-dasharray="<?=($i<3?163:0)?> 163"/>
        <text y="4" text-anchor="middle" fill="#8b8ff5" font-family="monospace" font-size="10"><?=$s?></text>
      </g>
      <?php if($i<4){ ?><line x1="<?=$x+26?>" y1="80" x2="<?=$x+174?>" y2="80" stroke="#4338ca" stroke-width="2"/><?php } ?>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">⟳</div>
      <div><h1>OpsConsole</h1><div class="tagline">internal deploy console</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The service field is locked to an allowlist — poking it gets you nowhere. Something else this endpoint accepts reaches the shell. Find it, beat its filter, and read <code>/flags/capstone.flag</code>.')?>

    <div class="pipe">
      <div class="st on">commit<span class="d">#a1f content</span></div>
      <div class="st on">build<span class="d">ok</span></div>
      <div class="st on">test<span class="d">142 pass</span></div>
      <div class="st">stage<span class="d">pending</span></div>
      <div class="st">deploy<span class="d">—</span></div>
    </div>

    <form class="svc" method="get">
      <select name="svc">
        <?php foreach($allowed as $a) echo "<option".(($_GET['svc']??'')===$a?' selected':'').">$a</option>"; ?>
      </select>
      <button class="btn">Deploy</button>
    </form>

    <?php if ($err !== null): ?>
      <div class="result bad"><?=htmlspecialchars($err)?></div>
    <?php elseif ($out !== null): ?>
      <?=out_panel(rtrim((string)$out), 'deploy log')?>
    <?php endif; ?>

    <?=hints_block([
      'The <code>svc</code> field is allowlisted — dead end. But a deploy takes more than a service name. What other parameter might this endpoint read that isn&#39;t in the form? Fuzz common names (<code>tag</code>, <code>ref</code>, <code>env</code>, <code>branch</code>…).',
      'The hidden parameter reaches the shell, and its only filter strips spaces. A space isn&#39;t the only way to separate words.',
      'With a valid <code>svc</code>, add <code>&amp;tag=;cat${IFS}/flags/capstone.flag</code> — <code>${IFS}</code> replaces the stripped space.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
