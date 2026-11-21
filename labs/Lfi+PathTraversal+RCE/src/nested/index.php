<?php require __DIR__.'/../lib.php';
$raw = $_GET['file'] ?? 'home.php';
$clean = str_replace('../', '', $raw);               // strips ../ exactly once, non-recursively
$out = @file_get_contents(__DIR__.'/../pages/'.$clean) ?: "[could not read: pages/$clean]";
lab_header('Nested ....//', 'The filter deletes ../ from your input. Once. It never loops — so what does it leave behind?', 'read-only');
show_sink("\$f = str_replace('../', '', \$_GET['file']);  // one pass only\nreadfile('pages/'.\$f);", $out);
echo '<form class="inline" method="get"><input type="text" name="file" value="'.htmlspecialchars($raw).'"><button>load</button></form>';
echo '<p class="hint">Normal use: <code>?file=home.php</code>. If <code>....//</code> loses its inner <code>../</code>, what is left? Chain enough of them to climb to <code>/flags/</code>.</p>';
lab_footer();
