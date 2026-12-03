<?php
require __DIR__.'/../lib.php';
$slug = 'arginject';
$out = null;

// --- backup tool: archives a comma-separated list of paths with tar, run through
// proc_open as an ARGV ARRAY (no shell). Separators like ; | won't work — but every
// comma-separated token becomes its own tar argument, and tar has argument sinks. ---
if (isset($_GET['paths']) && $_GET['paths'] !== '') {
    $parts = array_map('trim', explode(',', $_GET['paths']));
    $parts = array_values(array_filter($parts, fn($p) => $p !== ''));
    $args  = array_merge(['tar', '-czf', '/tmp/backup.tgz'], $parts);
    $d = [1 => ['pipe','w'], 2 => ['pipe','w']];
    $p = proc_open($args, $d, $pipes);           // no shell: argv array
    if (is_resource($p)) {
        $out = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
    }
}

$css = ':root{--accent:#f59e0b;--accent-d:#b4760a}'
     . '.arc{display:flex;flex-direction:column;gap:8px;margin:14px 0}'
     . '.arc .r{display:flex;align-items:center;gap:11px;background:var(--code);border:1px solid var(--border);border-radius:10px;padding:10px 13px;font-size:13px}'
     . '.arc .r .ic{color:var(--accent)}.arc .r .nm{font-family:ui-monospace,monospace;color:var(--soft)}'
     . '.arc .r .sz{margin-left:auto;color:var(--muted);font-size:12px}';
doc_open('BackupTool', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#241a06"/>
      <?php for($i=0;$i<5;$i++){ $x=70+$i*120; ?>
      <g transform="translate(<?=$x?>,40)">
        <rect x="0" y="0" width="80" height="80" rx="8" fill="#2e2209" stroke="#b4760a"/>
        <rect x="0" y="0" width="80" height="20" rx="8" fill="#3a2b0b"/>
        <path d="M30 40 h20 M40 30 v20" stroke="#f59e0b" stroke-width="3"/>
      </g>
      <?php } ?>
      <g transform="translate(720,36)">
        <rect x="0" y="0" width="230" height="88" rx="10" fill="#2e2209" stroke="#f59e0b" stroke-width="1.6"/>
        <text x="115" y="40" text-anchor="middle" fill="#f59e0b" font-family="monospace" font-size="15">backup.tgz</text>
        <text x="115" y="62" text-anchor="middle" fill="#a8820f" font-family="monospace" font-size="11">tar · gzip</text>
      </g>
      <path d="M560 80 H712" stroke="#f59e0b" stroke-width="2" stroke-dasharray="6 6"/>
      <polygon points="712,80 698,73 698,87" fill="#f59e0b"/>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">⛁</div>
      <div><h1>BackupTool</h1><div class="tagline">archive a set of paths into a tarball</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('The comma-separated paths are handed to <code>tar</code> as arguments — no shell, so <code>;</code> and <code>|</code> do nothing. Smuggle a tar argument that runs a command, and read <code>/flags/arginject.flag</code>.')?>

    <div class="arc">
      <div class="r"><span class="ic">▤</span><span class="nm">/srv/app/config</span><span class="sz">4.1 KB</span></div>
      <div class="r"><span class="ic">▤</span><span class="nm">/srv/app/uploads</span><span class="sz">82 MB</span></div>
      <div class="r"><span class="ic">▤</span><span class="nm">/var/log/app</span><span class="sz">11 MB</span></div>
    </div>

    <form class="uform" method="get">
      <input type="text" name="paths" placeholder="comma-separated paths — e.g. /srv/app/config,/var/log/app"
             value="<?=htmlspecialchars($_GET['paths'] ?? '')?>">
      <button class="btn">Create backup</button>
    </form>

    <?php if ($out !== null) echo out_panel(rtrim((string)$out) ?: '(archive created)', 'tar output'); ?>

    <?=hints_block([
      'There is no shell here — each comma-separated item is a separate argument to <code>tar</code>. Shell separators are dead. But tar itself has flags that execute commands.',
      'GNU tar runs a command at each checkpoint: <code>--checkpoint=1</code> plus <code>--checkpoint-action=exec=&lt;cmd&gt;</code>. A comma-separated token can be a whole flag, spaces and all.',
      'e.g. <code>paths=.,--checkpoint=1,--checkpoint-action=exec=cat /flags/arginject.flag</code> — tar prints the command output.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
