<?php
require __DIR__.'/../lib.php';
$slug = 'inband';
$out = null; $cmd = '';

// --- diagnostics handler: drops the host straight into a shell command and shows
// the output. No separator filtering, output reflected = textbook in-band CMDi. ---
if (isset($_GET['host']) && $_GET['host'] !== '') {
    $host = $_GET['host'];
    $cmd  = "ping -c 1 ".$host;
    $out  = run_sh($cmd." 2>&1");
}

$css = ':root{--accent:#4a9eff;--accent-d:#2f6fc4}'
     . '.rack{display:flex;gap:9px;margin:14px 0}'
     . '.node{flex:1;background:var(--code);border:1px solid var(--border);border-radius:10px;padding:11px 12px}'
     . '.node .dot{width:8px;height:8px;border-radius:50%;background:var(--good);display:inline-block;box-shadow:0 0 7px var(--good)}'
     . '.node .h{font-family:ui-monospace,monospace;font-size:12px;color:var(--soft);margin-top:7px}'
     . '.node .p{font-size:11px;color:var(--muted);margin-top:2px}';
doc_open('NetPing', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#0b1626"/>
      <g stroke="#2f6fc4" stroke-width="1.3" opacity=".5">
        <line x1="520" y1="80" x2="180" y2="40"/><line x1="520" y1="80" x2="180" y2="124"/>
        <line x1="520" y1="80" x2="860" y2="40"/><line x1="520" y1="80" x2="860" y2="124"/>
        <line x1="520" y1="80" x2="360" y2="130"/><line x1="520" y1="80" x2="680" y2="30"/>
      </g>
      <?php foreach([[180,40],[180,124],[860,40],[860,124],[360,130],[680,30]] as [$x,$y]){ ?>
      <circle cx="<?=$x?>" cy="<?=$y?>" r="9" fill="#13233c" stroke="#4a9eff" stroke-width="1.6"/>
      <circle cx="<?=$x?>" cy="<?=$y?>" r="3.3" fill="#4a9eff"/>
      <?php } ?>
      <circle cx="520" cy="80" r="26" fill="#102a4a" stroke="#4a9eff" stroke-width="2"/>
      <circle cx="520" cy="80" r="40" fill="none" stroke="#4a9eff" stroke-width="1.2" opacity=".5"/>
      <circle cx="520" cy="80" r="56" fill="none" stroke="#4a9eff" stroke-width="1" opacity=".28"/>
      <path d="M509 80h22M520 69v22" stroke="#9fd0ff" stroke-width="2.4"/>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">◎</div>
      <div><h1>NetPing</h1><div class="tagline">host reachability · network diagnostics</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('This tool pings whatever host you give it and prints the result. Turn that into command execution and read <code>/flags/inband.flag</code>.')?>

    <div class="rack">
      <div class="node"><span class="dot"></span><div class="h">gw-01.lan</div><div class="p">10.0.0.1 · 0.4 ms</div></div>
      <div class="node"><span class="dot"></span><div class="h">db-primary</div><div class="p">10.0.0.12 · 0.9 ms</div></div>
      <div class="node"><span class="dot"></span><div class="h">cache-02</div><div class="p">10.0.0.23 · 1.1 ms</div></div>
    </div>

    <form class="uform" method="get">
      <input type="text" name="host" placeholder="host or IP to ping — e.g. 10.0.0.1"
             value="<?=htmlspecialchars($_GET['host'] ?? '')?>">
      <button class="btn">Ping</button>
    </form>

    <?php if ($out !== null) echo term($cmd, rtrim((string)$out)); ?>

    <?=hints_block([
      'The host you type is dropped straight into a shell command. What happens if you add a second command after it?',
      'Chain with <code>;</code>, <code>&amp;&amp;</code> or <code>|</code>. The output comes right back in the response, so you can read files directly.',
      'Try <code>host=127.0.0.1; cat /flags/inband.flag</code> (URL-encode it). The flag prints under the ping output.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
