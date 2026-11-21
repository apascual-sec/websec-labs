<?php require __DIR__.'/../lib.php';
$f = $_GET['view'] ?? 'home.php';
$c = @file_get_contents(__DIR__.'/../pages/'.$f);
$out = $c === false ? (error_get_last()['message'] ?? 'Record not found.') : $c;
$val = $_GET['view'] ?? '';
$css = '
body{--accent:#e0665a;--accent-d:#b23c30;background:#0d0708}
.sec{max-width:920px;margin:26px auto;padding:0 20px}
.sechdr{display:flex;align-items:center;gap:13px;border:1px solid #3a1e1e;background:linear-gradient(180deg,#1c1011,#150b0c);
  border-radius:14px 14px 0 0;padding:15px 18px;border-bottom:0}
.sechdr h1{font-size:16px;margin:0;color:#f3dcd8;letter-spacing:.3px}
.sechdr .s{color:#b5726a;font-size:12px}
.sechdr .b{margin-left:auto;font-size:11px;color:#e0a59c;border:1px solid #5a2a26;border-radius:20px;padding:3px 11px;display:flex;align-items:center;gap:7px}
.sechdr .b::before{content:"";width:8px;height:8px;border-radius:50%;background:#e0665a;box-shadow:0 0 10px #e0665a}
.objwrap{border-left:1px solid #3a1e1e;border-right:1px solid #3a1e1e;background:#120b0c;padding:14px 18px 0}
.query{display:flex;gap:8px;border:1px solid #3a1e1e;background:#120b0c;padding:12px 18px}
.query input{flex:1;background:#0b0708;border:1px solid #3a1e1e;color:#f3dcd8;border-radius:7px;padding:9px 11px;font-family:ui-monospace,monospace;font-size:12.5px;outline:none}
.query input:focus{border-color:#b23c30}
.query button{background:#2a1413;border:1px solid #5a2a26;color:#e0a59c;border-radius:7px;padding:9px 15px;cursor:pointer}
.console{border:1px solid #3a1e1e;border-top:0;border-radius:0 0 14px 14px;background:#0b0708;padding:14px 18px;
  font-family:ui-monospace,monospace;font-size:12.4px;color:#cf9d97;white-space:pre-wrap;word-break:break-word;max-height:420px;overflow:auto}
.url{font-family:ui-monospace,monospace;font-size:11.5px;color:#7a4d48;margin:14px 0 0;overflow-x:auto;white-space:nowrap}
.climb{color:#7a4d48}
';
doc_open('Audit Log', $css);
echo '<div class="sec">';
echo '<div class="sechdr"><div class="fbadge">⎙</div><div><h1>Security · Audit Console</h1><div class="s">request &amp; access records</div></div><span class="b">restricted</span></div>';
echo '<div class="objwrap">'.objective('Recover the session token that leaked into this feature\'s Apache log.').'</div>';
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
