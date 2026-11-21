<?php require __DIR__.'/../lib.php';
$f = $_GET['view'] ?? 'home.php';
$c = @file_get_contents(__DIR__.'/../pages/'.$f);
$out = $c === false ? (error_get_last()['message'] ?? 'Record not found.') : $c;
$val = $_GET['view'] ?? '';
$css = '
body{background:#0d0809}
.sec{max-width:900px;margin:28px auto;padding:0 20px}
.sechdr{display:flex;align-items:center;gap:12px;border:1px solid #3a1e1e;background:linear-gradient(180deg,#1a0f10,#140b0c);border-radius:12px 12px 0 0;padding:14px 18px;border-bottom:0}
.dot{width:9px;height:9px;border-radius:50%;background:#e0665a;box-shadow:0 0 10px #e0665a}
.sechdr h1{font-size:16px;margin:0;color:#f0d6d2;letter-spacing:.3px}
.sechdr .b{margin-left:auto;font-size:11px;color:#b5726a;border:1px solid #3a1e1e;border-radius:20px;padding:3px 10px}
.query{display:flex;gap:8px;border:1px solid #3a1e1e;background:#120b0c;padding:12px 18px}
.query input{flex:1;background:#0a0607;border:1px solid #3a1e1e;color:#f0d6d2;border-radius:7px;padding:8px 11px;font-family:ui-monospace,monospace;font-size:12.5px;outline:none}
.query button{background:#2a1413;border:1px solid #3a1e1e;color:#e0a59c;border-radius:7px;padding:8px 14px;cursor:pointer}
.console{border:1px solid #3a1e1e;border-top:0;border-radius:0 0 12px 12px;background:#0a0607;padding:14px 18px;
  font-family:ui-monospace,monospace;font-size:12.4px;color:#c99;white-space:pre-wrap;word-break:break-word;max-height:440px;overflow:auto}
.url{font-family:ui-monospace,monospace;font-size:11.5px;color:#7a4d48;margin:14px 0 0;overflow-x:auto;white-space:nowrap}
.sf button{background:#e0665a;color:#2a0d0a}.sf .sol{color:#e0a59c;border-color:#5a2a26;background:#1a0f10}
.climb{color:#7a4d48}
';
doc_open('Audit Log', $css);
echo '<div class="sec">';
echo '<div class="sechdr"><span class="dot"></span><h1>Security · Audit Console</h1><span class="b">restricted</span></div>';
echo '<form method="get" class="query"><input name="view" value="'.htmlspecialchars($val).'" placeholder="record name…" autocomplete="off"><button>View</button></form>';
echo '<div class="console">'.htmlspecialchars($out).'</div>';
echo '<div class="url">'.current_url().'</div>';
echo hints_block([
  'You can read any file through this — <code>/etc/passwd</code> works, but it is not the goal.',
  'Someone logged in with their token in the URL. Where does a web server record every request?',
  'Read this feature\'s Apache log under <code>/var/log/apache2/</code> and look for the leaked token.',
]);
echo submit_form('audit');
echo '<a class="climb" href="/">← all challenges</a>';
echo '</div>';
doc_close();
