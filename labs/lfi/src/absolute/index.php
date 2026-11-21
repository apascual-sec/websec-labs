<?php require __DIR__.'/../lib.php';
$file = $_GET['file'] ?? '/var/www/html/pages/home.php';
$blocked = (strpos($file, '..') !== false);           // naive: just ban traversal sequences
$out = $blocked ? '[blocked: ".." is not allowed]' : (@file_get_contents($file) ?: "[could not read: $file]");
lab_header('Absolute path', 'This download endpoint bans traversal sequences. No more ../ games — but it never pins you to a base directory.', 'read-only');
show_sink("\$f = \$_GET['file'];\nif (strpos(\$f, '..') !== false) die('blocked');\nreadfile(\$f);", $out);
echo '<form class="inline" method="get"><input type="text" name="file" value="'.htmlspecialchars($file).'"><button>load</button></form>';
echo '<p class="hint">Normal use: <code>?file=/var/www/html/pages/home.php</code>. The <code>..</code> ban is pointless when there is no base folder — reach the flag at an absolute path (it lives under <code>/flags/</code>).</p>';
lab_footer();
