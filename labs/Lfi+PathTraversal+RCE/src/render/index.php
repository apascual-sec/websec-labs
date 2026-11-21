<?php require __DIR__.'/../lib.php';
chdir(__DIR__);
$tpl = $_GET['template'] ?? 'home.php';
ob_start();
include($tpl);
$out = ob_get_clean();
$val = $_GET['template'] ?? '';
$cur = $val ?: 'home.php';
$css = '
body{--accent:#a78bfa;--accent-d:#7c5cf0;background:#0b0912}
.gal{max-width:920px;margin:28px auto;padding:0 20px}
.ghead{display:flex;align-items:center;gap:13px;margin-bottom:16px}
.ghead h1{font-size:21px;margin:0}.ghead .s{color:#8a80a6;font-size:12.5px}
.thumbs{display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap}
.thumb{width:124px;height:80px;border-radius:12px;border:1px solid #2a2340;background:linear-gradient(135deg,#1b1434,#271b4c);
  display:flex;align-items:flex-end;padding:9px;color:#c4b8e6;font-size:11.5px;position:relative;overflow:hidden}
.thumb::before{content:"";position:absolute;top:10px;left:10px;right:10px;height:30px;border-radius:6px;background:rgba(167,139,250,.18)}
.thumb.on{border-color:#a78bfa;box-shadow:0 0 0 1px #a78bfa}
.frame{border:1px solid #2a2340;border-radius:14px;overflow:hidden;background:#100b1c;box-shadow:0 14px 40px rgba(0,0,0,.4)}
.frame .bar{display:flex;align-items:center;gap:8px;background:#140e24;border-bottom:1px solid #2a2340;padding:9px 13px}
.frame .bar .d{width:10px;height:10px;border-radius:50%}
.frame .bar .u{margin-left:4px;color:#8a80a6;font-family:ui-monospace,monospace;font-size:12px;overflow-x:auto;white-space:nowrap}
.preview{padding:18px 20px;white-space:pre-wrap;word-break:break-word;font-family:ui-monospace,monospace;font-size:12.6px;color:#c9bdf0;max-height:420px;overflow:auto}
.tryf{margin-top:16px}.tryf input{border-color:#2a2340}.tryf button{border-color:#2a2340}
.climb{color:#8a80a6}
';
doc_open('Template Gallery', $css);
echo '<div class="gal">';
echo '<div class="ghead"><div class="fbadge">▦</div><div><h1>Template Gallery</h1><div class="s">Pick a template and it renders live</div></div></div>';
echo objective('Leak the flag from the source of <code>config.php</code> — it\'s a value in the file that is never printed.');
echo '<div class="thumbs">';
foreach (['home.php'=>'Default','hero.php'=>'Hero','grid.php'=>'Grid','invoice.php'=>'Invoice'] as $k=>$t)
    echo '<a class="thumb '.($k===$cur?'on':'').'" href="?template='.$k.'">'.$t.'</a>';
echo '</div>';
echo '<div class="frame"><div class="bar"><span class="d" style="background:#e0665a"></span><span class="d" style="background:#e0a54a"></span><span class="d" style="background:#a78bfa"></span><span class="u">'.current_url().'</span></div>';
echo '<div class="preview">'.htmlspecialchars($out).'</div></div>';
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
