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
$cur = $val ?: 'home.php';
$css = '
body{--accent:#35c4c4;--accent-d:#1f8f8f;background:#070f10}
.reader{max-width:960px;margin:26px auto;padding:0 20px;display:grid;grid-template-columns:210px 1fr;gap:22px}
.side{border:1px solid #16302f;background:#0b1718;border-radius:14px;padding:16px 13px;height:max-content}
.side .brandrow{display:flex;align-items:center;gap:9px;margin:2px 6px 14px}
.side .brandrow .fbadge{width:28px;height:28px;border-radius:8px;font-size:12px}
.side .brandrow b{color:#dff5f4;font-size:13.5px}
.side .h{color:#4e7a79;font-size:10.5px;letter-spacing:.9px;text-transform:uppercase;margin:4px 8px 8px}
.side a{display:block;padding:8px 10px;border-radius:8px;color:#9fc4c3;font-size:13px}
.side a.on{background:#0e2524;color:#35c4c4}
.article h1{font-size:23px;margin:0 0 3px;color:#eafcfb}
.article .path{font-family:ui-monospace,monospace;font-size:12px;color:#4e8a89;margin-bottom:14px;overflow-x:auto;white-space:nowrap}
.paper{border:1px solid #16302f;background:#0c1a1b;border-radius:14px;padding:22px 24px;white-space:pre-wrap;word-break:break-word;
  font-size:14px;line-height:1.75;color:#bfe0df;max-height:440px;overflow:auto;box-shadow:inset 0 1px 0 rgba(255,255,255,.03)}
.tryf{margin-top:16px}
@media(max-width:680px){.reader{grid-template-columns:1fr}}
.climb{color:#4e8a89}
';
doc_open('Document Viewer', $css);
echo '<div class="reader">';
echo '<nav class="side"><div class="brandrow"><div class="fbadge">¶</div><b>Docs</b></div><div class="h">Documents</div>';
foreach (['home.php'=>'Welcome','getting-started.php'=>'Getting started','security.php'=>'Security','changelog.php'=>'Changelog'] as $k=>$t)
    echo '<a class="'.($k===$cur?'on':'').'" href="?doc='.$k.'">'.$t.'</a>';
echo '</nav>';
echo '<main class="article"><h1>Document Viewer</h1><div class="path">'.current_url().'</div>';
echo objective('Read the file at <code>/flags/docs.flag</code>.');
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
