<?php require __DIR__.'/../lib.php';
$raw   = $_GET['locale'] ?? 'en';
$clean = str_replace('../', '', $raw);
$c = @file_get_contents(__DIR__.'/../pages/'.$clean);
$out = $c === false ? (error_get_last()['message'] ?? 'Locale not found.') : $c;
$val = $_GET['locale'] ?? '';
$css = '
body{background:#120d07}
.set{max-width:720px;margin:36px auto;padding:0 20px}
.set h1{font-size:21px;margin:0 0 2px;color:#f0e2cf}.set .sub{color:#998872;font-size:13px;margin-bottom:20px}
.card{border:1px solid #3a2f1c;background:linear-gradient(180deg,#1a140b,#140f08);border-radius:16px;overflow:hidden}
.row{display:flex;align-items:center;gap:14px;padding:18px 20px;border-bottom:1px solid #2a2013}
.globe{width:40px;height:40px;border-radius:50%;background:radial-gradient(circle at 35% 30%,#e0a54a,#8a5f1c);flex:none}
.row .t{font-weight:600;color:#f0e2cf}.row .d{color:#998872;font-size:12.5px}
.row .field{margin-left:auto;min-width:220px}
.row .field input{width:100%;background:#0f0b06;border:1px solid #3a2f1c;color:#f0e2cf;border-radius:9px;padding:9px 12px;font-family:ui-monospace,monospace;font-size:13px;outline:none}
.pack{padding:18px 20px}
.lbl{color:#998872;font-size:11.5px;letter-spacing:.6px;text-transform:uppercase;margin:0 0 8px}
.out{border:1px solid #2a2013;background:#0f0b06;border-radius:10px;padding:14px 16px;white-space:pre-wrap;word-break:break-word;
  font-family:ui-monospace,monospace;font-size:12.6px;color:#c9b89a;max-height:420px;overflow:auto}
.tryf{display:none}
.sf button{background:#e0a54a;color:#2a1c06}
.sf .sol{color:#e0a54a;border-color:#6a4f1c;background:#231803}
.climb{color:#998872}
';
doc_open('Localization', $css);
echo '<div class="set"><h1>Preferences</h1><div class="sub">Language & region</div>';
echo '<div class="card"><form method="get"><div class="row"><div class="globe"></div>';
echo '<div><div class="t">Display language</div><div class="d">loads the matching language pack</div></div>';
echo '<div class="field"><input name="locale" value="'.htmlspecialchars($val).'" placeholder="en" autocomplete="off"></div></div></form>';
echo '<div class="pack"><div class="lbl">Loaded pack · '.current_url().'</div>';
echo '<div class="out">'.htmlspecialchars($out).'</div>';
echo hints_block([
  'The locale name is sanitised — it strips <code>../</code> from your input, but only once.',
  'If it deletes a <code>../</code> sitting in the middle of a longer sequence, what does the leftover collapse into?',
  '<code>....//</code> becomes <code>../</code> after one pass. Chain enough of them to climb to <code>/flags/</code>.',
]);
echo submit_form('lang');
echo '<a class="climb" href="/">← all challenges</a></div></div></div>';
doc_close();
