<?php require __DIR__.'/../lib.php';
chdir(__DIR__);                                  // so a relative resource= resolves next to this page
$page = $_GET['page'] ?? 'home.php';
ob_start();
include($page);                                  // executes PHP — source stays hidden
$out = ob_get_clean();
lab_header('php://filter — source disclosure', 'A template loader that include()s your page. Because it runs the file, reading config.php just executes it and prints nothing. Grab the source instead.', 'executes PHP');
show_sink("include(\$_GET['page']);   // runs the file, so you never see its source", $out);
echo '<form class="inline" method="get"><input type="text" name="page" value="'.htmlspecialchars($page).'"><button>load</button></form>';
echo '<p class="hint">Normal use: <code>?page=home.php</code>. There is a <code>config.php</code> next to this page with a secret in it, but include() executes it — the value never reaches the output. Wrap it so you read the source as text (think base64), then decode it.</p>';
lab_footer();
