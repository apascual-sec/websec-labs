<?php require __DIR__.'/../lib.php';
$file = $_GET['file'] ?? 'home.php';
$out = @file_get_contents(__DIR__.'/../pages/'.$file) ?: "[could not read: pages/$file]";
lab_header('Read the access log', 'A page viewer with full traversal. Reading /etc/passwd confirms the LFI, but the real loot is what the server wrote to disk about other users.', 'read-only');
show_sink("readfile('pages/'.\$_GET['file']);   // full traversal, no filter", $out);
echo '<form class="inline" method="get"><input type="text" name="file" value="'.htmlspecialchars($file).'"><button>load</button></form>';
echo '<p class="hint">Normal use: <code>?file=home.php</code>. Earlier, someone logged in with their token in the URL — and the server logged it. Traverse to the Apache access log for this lab and read the leaked token. (Apache logs live under <code>/var/log/apache2/</code>.)</p>';
lab_footer();
