<?php
require __DIR__.'/../lib.php';
$slug  = 'redirect';
$store = __DIR__.'/store';
@mkdir($store, 0777, true);
$built = false;

// --- report builder: runs a shell step for the named project, but the command's
// output is thrown away — the UI only says "done". The store dir IS web-served. ---
if (isset($_GET['project']) && $_GET['project'] !== '') {
    $p = $_GET['project'];
    run_sh("echo build ".$p." 2>&1");   // return value never shown = blind
    $built = true;
}

$css = ':root{--accent:#2bd4a0;--accent-d:#148f6a}'
     . '.rg{display:grid;grid-template-columns:1fr 1fr;gap:11px;margin:14px 0}'
     . '.rg .m{background:var(--code);border:1px solid var(--border);border-radius:11px;padding:13px 15px}'
     . '.rg .m .n{font-size:22px;font-weight:800;color:var(--text)}.rg .m .l{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px;margin-top:3px}'
     . '.bars{display:flex;align-items:flex-end;gap:6px;height:46px;margin-top:10px}'
     . '.bars i{flex:1;background:linear-gradient(180deg,var(--accent),var(--accent-d));border-radius:3px 3px 0 0;opacity:.85}';
doc_open('ReportGen', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#0a1f18"/>
      <g transform="translate(70,24)">
        <rect x="0" y="0" width="150" height="112" rx="9" fill="#0d2a20" stroke="#148f6a"/>
        <?php for($i=0;$i<4;$i++){ ?><rect x="16" y="<?=18+$i*20?>" width="<?=118-$i*16?>" height="7" rx="3" fill="#1c6b52"/><?php } ?>
      </g>
      <?php $hs=[40,66,52,88,72,100,84,120,96,70,110,58]; for($i=0;$i<12;$i++){ $x=300+$i*52; ?>
      <rect x="<?=$x?>" y="<?=140-$hs[$i]?>" width="32" height="<?=$hs[$i]?>" rx="4" fill="#2bd4a0" opacity=".85"/>
      <?php } ?>
      <polyline points="316,100 368,78 420,86 472,56 524,66 576,40 628,52 680,30 732,44 784,24 836,36 888,20"
        fill="none" stroke="#d8fff0" stroke-width="2.4"/>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">▦</div>
      <div><h1>ReportGen</h1><div class="tagline">build &amp; export project reports</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The build step runs a command but discards its output. Redirect the output you want somewhere you <em>can</em> read, then read it, to get <code>/flags/redirect.flag</code>.')?>

    <div class="rg">
      <div class="m"><div class="n">1,284</div><div class="l">rows processed</div><div class="bars"><?php for($i=0;$i<9;$i++)echo '<i style="height:'.(30+($i*7)%70).'%"></i>';?></div></div>
      <div class="m"><div class="n">37</div><div class="l">exports this week</div><div class="bars"><?php for($i=0;$i<9;$i++)echo '<i style="height:'.(25+($i*11)%75).'%"></i>';?></div></div>
    </div>

    <form class="uform" method="get">
      <input type="text" name="project" placeholder="project name — e.g. q4-metrics"
             value="<?=htmlspecialchars($_GET['project'] ?? '')?>">
      <button class="btn">Build report</button>
    </form>

    <?php if ($built): ?>
      <div class="result ok"><div class="muted">Status</div>Report built. Output written to the reports directory.</div>
    <?php endif; ?>

    <div class="pathbox">
      <div class="row"><span class="k">reports dir</span><span class="v"><b><?=htmlspecialchars($store)?></b>/</span></div>
      <div class="row"><span class="k">served at</span><span class="v">/u_redirect/store/</span></div>
    </div>

    <?=hints_block([
      'You can&#39;t see the command output — but you can write it to a file, and the reports directory above is served over HTTP.',
      'Redirect with <code>&gt;</code>: send the flag into a file under the served directory, then open it in the browser.',
      'e.g. <code>project=x; cat /flags/redirect.flag &gt; '.htmlspecialchars($store).'/out.txt</code> then GET <code>/u_redirect/store/out.txt</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
