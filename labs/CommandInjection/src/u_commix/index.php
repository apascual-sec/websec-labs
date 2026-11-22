<?php
require __DIR__.'/../lib.php';
$slug = 'commix';
$out = null; $cmd = '';

// --- maintenance utility: a textbook injection point in the `host` field (POST), output
// reflected, no filtering. Built to be detected and exploited by commix --os-shell, or
// by hand with a plain separator. ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['host']) && $_POST['host'] !== '') {
    $host = $_POST['host'];
    $cmd  = "ping -c 1 ".$host;
    $out  = run_sh($cmd." 2>&1");
}

$css = ':root{--accent:#84cc16;--accent-d:#5c8f0e}'
     . '.tools{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin:14px 0}'
     . '.tools .t{display:flex;align-items:center;gap:11px;background:var(--code);border:1px solid var(--border);border-radius:10px;padding:11px 13px;font-size:13px;color:var(--soft)}'
     . '.tools .t .ic{width:26px;height:26px;border-radius:7px;display:flex;align-items:center;justify-content:center;background:var(--tint);color:var(--accent)}';
doc_open('ServerTools', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#16220a"/>
      <g transform="translate(90,34)">
        <rect x="0" y="0" width="420" height="92" rx="9" fill="#0f1a06" stroke="#5c8f0e"/>
        <circle cx="18" cy="16" r="4" fill="#e0665a"/><circle cx="34" cy="16" r="4" fill="#e0a54a"/><circle cx="50" cy="16" r="4" fill="#84cc16"/>
        <text x="16" y="44" fill="#84cc16" font-family="monospace" font-size="12">$ ping -c 1 $HOST</text>
        <text x="16" y="66" fill="#6f9c2a" font-family="monospace" font-size="12">PING ... 64 bytes · 0.3 ms</text>
      </g>
      <g transform="translate(560,34)" opacity=".9">
        <?php for($i=0;$i<3;$i++){ for($j=0;$j<6;$j++){ ?>
        <rect x="<?=$j*64?>" y="<?=$i*32?>" width="56" height="24" rx="5" fill="#13200a" stroke="#355207"/>
        <?php }} ?>
        <text x="190" y="18" text-anchor="middle" fill="#84cc16" font-family="monospace" font-size="11">maintenance</text>
      </g>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">⚙</div>
      <div><h1>ServerTools</h1><div class="tagline">quick server maintenance utilities</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('A classic, unfiltered injection point in the host field (POST), output reflected. Let <b>commix</b> find and exploit it automatically, then read <code>/flags/commix.flag</code>.')?>

    <div class="tools">
      <div class="t"><span class="ic">◷</span> cron status</div>
      <div class="t"><span class="ic">⟲</span> flush cache</div>
      <div class="t"><span class="ic">◉</span> ping host</div>
      <div class="t"><span class="ic">▭</span> disk usage</div>
    </div>

    <form class="uform" method="post">
      <input type="text" name="host" placeholder="host to ping — e.g. 127.0.0.1"
             value="<?=htmlspecialchars($_POST['host'] ?? '')?>">
      <button class="btn">Run</button>
    </form>

    <?php if ($out !== null) echo term($cmd, rtrim((string)$out)); ?>

    <?=hints_block([
      'The host goes straight into a shell command with the output reflected — the easiest kind of injection point. This one is for practising the tool.',
      'Point commix at the POST parameter: <code>commix --url=&quot;http://127.0.0.1:8080/u_commix/&quot; --data=&quot;host=127.0.0.1&quot; --os-shell</code>.',
      'From the commix shell, <code>cat /flags/commix.flag</code>. (By hand: <code>host=127.0.0.1;cat /flags/commix.flag</code>.)',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
