<?php require __DIR__.'/../lib.php';
$page = $_GET['page'] ?? 'pages/home.php';
if (strpos($page, '://') !== false) {                // no wrappers here — forces a real poison
    lab_header('Log poisoning → RCE', 'include() on local paths only. Wrappers are blocked, so data:// is off the table.', 'executes PHP');
    show_sink("if (strpos(\$page,'://') !== false) die();   // wrappers blocked\ninclude(\$_GET['page']);", '[wrappers are blocked here — no :// allowed]');
    lab_footer(); exit;
}
chdir('/var/www/html');
ob_start();
include($page);                                      // executes whatever PHP ends up in the file
$out = ob_get_clean();
lab_header('Log poisoning → RCE', 'include() on local paths only. Wrappers are blocked, so data:// is off the table. Reading files is not enough — you need code to actually run.', 'executes PHP');
show_sink("if (strpos(\$page,'://') !== false) die();   // wrappers blocked\ninclude(\$_GET['page']);        // runs the file as PHP", $out);
echo '<form class="inline" method="get"><input type="text" name="page" value="'.htmlspecialchars($page).'"><button>load</button></form>';
echo '<p class="hint">Normal use: <code>?page=pages/home.php</code>. You can include any local file, but a flag file would only be <em>read</em>, not run — and the flag here only exists in the process environment. Make the server log some PHP you control (its User-Agent lands in the access log), include that log, and run your command via <code>?c=</code>.</p>';
lab_footer();
