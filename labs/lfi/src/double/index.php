<?php require __DIR__.'/../lib.php';
$raw = $_GET['file'] ?? 'home.php';
if (strpos($raw, '../') !== false) {                 // filter runs BEFORE the app decodes again
    $out = '[blocked: ../ detected]';
    $decoded = $raw;
} else {
    $decoded = urldecode($raw);                      // the app helpfully decodes one more time
    $out = @file_get_contents(__DIR__.'/../pages/'.$decoded) ?: "[could not read: pages/$decoded]";
}
lab_header('Double URL encode', 'The filter rejects a literal ../ — but the app runs one extra urldecode() after the check. PHP already decoded once for you.', 'read-only');
show_sink("\$raw = \$_GET['file'];\nif (strpos(\$raw, '../') !== false) die('blocked');\n\$f = urldecode(\$raw);              // second decode, after the check\nreadfile('pages/'.\$f);", $out);
echo '<form class="inline" method="get"><input type="text" name="file" value="'.htmlspecialchars($raw).'"><button>load</button></form>';
echo '<p class="hint">Normal use: <code>?file=home.php</code>. Single <code>%2e%2e%2f</code> becomes <code>../</code> after PHP decodes it and gets caught. Encode the dots and slash <em>twice</em> so the check sees <code>%2e%2e%2f</code> and the app decodes it to <code>../</code>.</p>';
lab_footer();
