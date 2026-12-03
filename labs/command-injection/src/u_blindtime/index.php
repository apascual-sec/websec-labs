<?php
require __DIR__.'/../lib.php';
$slug = 'blindtime';
$verdict = null;

// --- availability check: runs a DNS lookup on the domain but NEVER shows its output.
// The command still executes — only a boolean verdict comes back. Classic blind CMDi. ---
if (isset($_GET['domain']) && $_GET['domain'] !== '') {
    $d = $_GET['domain'];
    run_sh("host ".$d." 2>&1 >/dev/null");       // output discarded on purpose
    $verdict = (crc32($d) % 3 === 0) ? 'taken' : 'available';   // cosmetic, not the command output
}

$css = ':root{--accent:#e0a54a;--accent-d:#b4830f}'
     . '.sb{display:flex;gap:9px;align-items:center;margin:14px 0}'
     . '.sb .dom{flex:1;display:flex;align-items:center;background:var(--code);border:1px solid var(--border);border-radius:11px;padding:0 6px 0 14px}'
     . '.sb .dom input{flex:1;background:none;border:0;color:var(--text);padding:12px 8px;font-family:ui-monospace,monospace;font-size:14px;outline:none}'
     . '.sb .dom .tld{color:var(--muted);font-size:13px;padding-right:6px}'
     . '.vd{display:flex;align-items:center;gap:10px;border:1px solid var(--border);border-radius:11px;padding:13px 16px;margin-top:14px;font-size:14px}'
     . '.vd.av{color:var(--good);border-color:#1f8f5f;background:#0e2119}.vd.tk{color:var(--red);border-color:#4a2420;background:#1f1310}'
     . '.vd b{font-family:ui-monospace,monospace}'
     . '.sugg{display:flex;flex-wrap:wrap;gap:7px;margin-top:14px}'
     . '.sugg span{font-size:11.5px;color:var(--muted);border:1px solid var(--border);border-radius:16px;padding:4px 11px}';
doc_open('DomainCheck', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#1c160a"/>
      <circle cx="520" cy="80" r="46" fill="none" stroke="#e0a54a" stroke-width="2.4"/>
      <line x1="553" y1="113" x2="610" y2="140" stroke="#e0a54a" stroke-width="6" stroke-linecap="round"/>
      <g stroke="#b4830f" stroke-width="1.5" opacity=".6">
        <circle cx="520" cy="80" r="30" fill="none"/><line x1="490" y1="80" x2="550" y2="80"/><line x1="520" y1="50" x2="520" y2="110"/>
      </g>
      <?php foreach([[150,44],[250,120],[820,52],[900,118],[360,36]] as [$x,$y]){ ?>
      <g transform="translate(<?=$x?>,<?=$y?>)" opacity=".8">
        <rect x="-26" y="-11" width="52" height="22" rx="6" fill="#241c0c" stroke="#b4830f"/>
        <text x="0" y="4" text-anchor="middle" fill="#e0a54a" font-family="monospace" font-size="10">.com</text>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">⌕</div>
      <div><h1>DomainCheck</h1><div class="tagline">is that domain still available?</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The lookup runs server-side but only returns <b>available</b> or <b>taken</b> — never the command output. Confirm execution and exfiltrate <code>/flags/blindtime.flag</code> through response timing.')?>

    <form class="sb" method="get">
      <div class="dom">
        <input type="text" name="domain" placeholder="mycoolstartup"
               value="<?=htmlspecialchars($_GET['domain'] ?? '')?>">
        <span class="tld">.com</span>
      </div>
      <button class="btn">Check</button>
    </form>

    <?php if ($verdict !== null): ?>
      <div class="vd <?=$verdict==='available'?'av':'tk'?>">
        <b><?=htmlspecialchars($_GET['domain'])?>.com</b> — <?=$verdict?>
      </div>
    <?php endif; ?>

    <div class="sugg"><span>whois</span><span>DNS: A / MX / TXT</span><span>price: $12.99/yr</span><span>transfer</span></div>

    <?=hints_block([
      'Nothing from the command is reflected — but the command still runs. If you can&#39;t see output, can you <em>feel</em> it?',
      'Make the server pause: <code>domain=x; sleep 5</code>. If the response takes ~5s longer, you have blind execution.',
      'Leak the flag one byte at a time with a conditional sleep, e.g. <code>x; if [ "$(cut -c1 /flags/blindtime.flag)" = "F" ]; then sleep 3; fi</code>. Delay = correct guess. Script it character by character.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
