<?php require __DIR__.'/../lib.php';
$raw = $_GET['doc'] ?? 'home.php';
if (strpos($raw, '../') !== false) {
    $out = "Error: document path not allowed.";
} else {
    $d = urldecode($raw);
    $c = @file_get_contents(__DIR__.'/../pages/'.$d);
    $out = $c === false ? (error_get_last()['message'] ?? 'Document not found.') : $c;
}
$val = $_GET['doc'] ?? '';
$css = '
body{background:#0b0e13}
.reader{max-width:940px;margin:28px auto;padding:0 20px;display:grid;grid-template-columns:200px 1fr;gap:22px}
.toc{border:1px solid #1c2838;background:#0e141d;border-radius:12px;padding:14px 12px;height:max-content}
.toc .h{color:#56707f;font-size:11px;letter-spacing:.8px;text-transform:uppercase;margin:4px 8px 10px}
.toc a{display:block;padding:7px 9px;border-radius:7px;color:#9fb0c0;font-size:13px}
.toc a.on{background:#10251d;color:#2bd4a0}
.article h1{font-size:22px;margin:0 0 2px}
.article .path{font-family:ui-monospace,monospace;font-size:12px;color:#5f86a0;margin-bottom:16px;overflow-x:auto;white-space:nowrap}
.paper{border:1px solid #1c2838;background:#11161d;border-radius:14px;padding:22px 24px;white-space:pre-wrap;word-break:break-word;
  font-size:13.6px;line-height:1.7;color:#b7c4d1;max-height:460px;overflow:auto}
.tryf{margin:16px 0 0}
@media(max-width:680px){.reader{grid-template-columns:1fr}}
';
doc_open('Document Viewer', $css);
echo '<div class="reader">';
echo '<nav class="toc"><div class="h">Documents</div>';
foreach (['home'=>'Welcome','getting-started'=>'Getting started','security'=>'Security','changelog'=>'Changelog'] as $k=>$t)
    echo '<a class="'.($k==='home'?'on':'').'" href="?doc='.$k.'.php">'.$t.'</a>';
echo '</nav>';
echo '<main class="article"><h1>Document Viewer</h1><div class="path">'.current_url().'</div>';
echo '<div class="paper">'.htmlspecialchars($out).'</div>';
echo try_form('doc', $val, 'home.php');
echo hints_block([
  'A literal <code>../</code> is rejected — but notice the app decodes your input one extra time after the check.',
  'If the filter only sees the value PHP already decoded once, send the dots and slash still encoded.',
  'Double-encode <code>../</code> as <code>%252e%252e%252f</code>: the check sees <code>%2e%2e%2f</code>, then the app turns it back into <code>../</code>.',
]);
echo submit_form('docs');
echo '<a class="climb" href="/">← all challenges</a>';
echo '</main></div>';
doc_close();
