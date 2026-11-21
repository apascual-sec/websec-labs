<?php require __DIR__.'/../lib.php';
chdir(__DIR__);
$tpl = $_GET['template'] ?? 'home.php';
ob_start();
include($tpl);
$out = ob_get_clean();
$val = $_GET['template'] ?? '';
$css = '
body{background:#0c0a14}
.gal{max-width:900px;margin:30px auto;padding:0 20px}
.gal h1{font-size:21px;margin:0 0 2px}.gal .sub{color:#8a80a6;font-size:13px;margin-bottom:18px}
.thumbs{display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap}
.thumb{width:110px;height:72px;border-radius:10px;border:1px solid #2a2340;background:linear-gradient(135deg,#1a1430,#241a44);
  display:flex;align-items:flex-end;padding:8px;color:#b9a9e6;font-size:11.5px}
.thumb.on{border-color:#8b5cf6;box-shadow:0 0 0 1px #8b5cf6}
.frame{border:1px solid #2a2340;border-radius:14px;overflow:hidden;background:#0f0b1a}
.frame .bar{background:#120d20;border-bottom:1px solid #2a2340;padding:9px 13px;font-family:ui-monospace,monospace;font-size:12px;color:#8a80a6;overflow-x:auto;white-space:nowrap}
.preview{padding:18px 20px;white-space:pre-wrap;word-break:break-word;font-family:ui-monospace,monospace;font-size:12.6px;color:#c4b8e6;max-height:440px;overflow:auto}
.tryf{margin-top:16px}.tryf input{border-color:#2a2340}.tryf button{border-color:#2a2340}
.sf button{background:#8b5cf6;color:#140a2a}.sf .sol{color:#b9a9e6;border-color:#4a3a7a;background:#1a1430}
.climb{color:#8a80a6}
';
doc_open('Template Gallery', $css);
echo '<div class="gal"><h1>Template Gallery</h1><div class="sub">Pick a template and it renders live in the preview.</div>';
echo '<div class="thumbs">';
foreach (['home.php'=>'Default','hero.php'=>'Hero','grid.php'=>'Grid','invoice.php'=>'Invoice'] as $k=>$t)
    echo '<a class="thumb '.($k==='home.php'?'on':'').'" href="?template='.$k.'">'.$t.'</a>';
echo '</div>';
echo '<div class="frame"><div class="bar">'.current_url().'</div><div class="preview">'.htmlspecialchars($out).'</div></div>';
echo try_form('template', $val, 'home.php');
echo hints_block([
  'This feature executes the file instead of printing it.',
  'There is a <code>config.php</code> next to the page, but including it just runs it and nothing shows — you want its source, not its execution.',
  'Read the source as text with <code>php://filter/convert.base64-encode/resource=config.php</code>, then base64-decode it.',
]);
echo submit_form('render');
echo '<a class="climb" href="/">← all challenges</a>';
echo '</div>';
doc_close();
