<?php require __DIR__.'/../lib.php';
$file = $_GET['file'] ?? 'home';
$path = __DIR__.'/../pages/'.$file.'.php';          // a fixed .php suffix is appended
if (($z = strpos($path, "\0")) !== false)           // emulate legacy PHP (<5.3.4) null-byte truncation
    $path = substr($path, 0, $z);
$out = @file_get_contents($path);
lab_header('Null byte', 'The viewer loads a page from pages/ and always appends .php. That fixed suffix is the only thing keeping you inside.', 'read-only · legacy');
show_sink("\$path = __DIR__.'/../pages/'.\$_GET['file'].'.php';\n// legacy PHP (<5.3.4) truncated the path at a null byte\nreadfile(\$path);", $out === false ? "[could not read: $path]" : $out);
echo '<form class="inline" method="get"><input type="text" name="file" value="'.htmlspecialchars($file).'"><button>load</button></form>';
echo '<p class="hint">Normal use: <code>?file=home</code> &rarr; <code>pages/home.php</code>. The flag has no <code>.php</code> extension and sits outside <code>pages/</code>. You need to climb out <em>and</em> drop the suffix.</p>';
lab_footer();
