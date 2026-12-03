<?php
require __DIR__.'/../lib.php';
$slug = 'disablefunc';
$out = null;

// --- diagnostics console: evaluates a short PHP expression for the admin. That's PHP
// code execution. In this directory the OS-command functions (system/exec/shell_exec/
// passthru/popen) are disabled via php_admin_value (see docker/app.conf) — but not all
// of them. The flag only comes from running the setuid helper `flagd`. ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['expr']) && $_POST['expr'] !== '') {
    ob_start();
    try {
        eval($_POST['expr'].';');               // intentional PHP code injection
    } catch (\Throwable $e) {
        echo $e->getMessage();
    }
    $out = ob_get_clean();
}

$css = ':root{--accent:#e0665a;--accent-d:#b23d33}'
     . '.gauge{display:flex;gap:11px;margin:14px 0}'
     . '.gauge .g{flex:1;background:var(--code);border:1px solid var(--border);border-radius:11px;padding:13px 15px}'
     . '.gauge .g .l{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px}'
     . '.gauge .g .bar{height:7px;border-radius:4px;background:#241217;margin-top:8px;overflow:hidden}'
     . '.gauge .g .bar i{display:block;height:100%;background:linear-gradient(90deg,var(--accent),var(--accent-d))}'
     . '.gauge .g .v{font-size:12px;color:var(--soft);margin-top:6px;font-family:ui-monospace,monospace}';
doc_open('SysPanel', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#260f0d"/>
      <?php $v=[62,38,81,47,55]; $lab=['cpu','mem','disk','net','load']; foreach($v as $i=>$pv){ $x=70+$i*190; ?>
      <g transform="translate(<?=$x?>,30)">
        <path d="M0 80 A50 50 0 0 1 100 80" fill="none" stroke="#3a1c1a" stroke-width="10"/>
        <path d="M0 80 A50 50 0 0 1 100 80" fill="none" stroke="#e0665a" stroke-width="10"
          stroke-dasharray="157" stroke-dashoffset="<?=157-($pv/100*157)?>" stroke-linecap="round"/>
        <text x="50" y="74" text-anchor="middle" fill="#e0665a" font-family="monospace" font-size="15"><?=$pv?>%</text>
        <text x="50" y="98" text-anchor="middle" fill="#a85049" font-family="monospace" font-size="10"><?=$lab[$i]?></text>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">❖</div>
      <div><h1>SysPanel</h1><div class="tagline">server diagnostics · quick expression console</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('This console evaluates a PHP expression — that&#39;s code execution. But the OS-command functions are disabled here. Find one that isn&#39;t, run the helper <code>flagd</code>, and read its output (the flag for <code>/flags/disablefunc.flag</code>).')?>

    <div class="gauge">
      <div class="g"><div class="l">uptime</div><div class="bar"><i style="width:84%"></i></div><div class="v">37 days</div></div>
      <div class="g"><div class="l">php</div><div class="bar"><i style="width:60%"></i></div><div class="v">8.2.x (mod_php)</div></div>
      <div class="g"><div class="l">workers</div><div class="bar"><i style="width:45%"></i></div><div class="v">9 / 20</div></div>
    </div>

    <form class="uform" method="post">
      <textarea name="expr" placeholder="PHP expression — e.g. 2+2  ·  phpversion()"><?=htmlspecialchars($_POST['expr'] ?? '')?></textarea>
      <button class="btn">Evaluate</button>
    </form>

    <?php if ($out !== null) echo out_panel($out !== '' ? rtrim($out) : '(no output)', 'result'); ?>

    <?=hints_block([
      'You have PHP code execution. Check what&#39;s blocked first: <code>ini_get(&#39;disable_functions&#39;)</code> or <code>phpinfo()</code>. <code>system/exec/shell_exec/passthru/popen</code> are gone.',
      'They disabled a list, not everything — <code>proc_open()</code> is still callable. And the flag isn&#39;t a readable file; it only comes from running the setuid helper <code>flagd</code>.',
      'e.g. <code>$p=proc_open(&#39;flagd&#39;,[1=&gt;[&#39;pipe&#39;,&#39;w&#39;]],$pp);echo stream_get_contents($pp[1]);</code>',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
