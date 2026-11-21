<?php require __DIR__.'/../lib.php';
$page = $_GET['page'] ?? 'pages/home.php';
chdir('/var/www/html');
ob_start();
include($page);                                      // allow_url_include = On (see php.ini)
$out = ob_get_clean();
lab_header('RFI / wrapper → RCE', 'include() with allow_url_include = On. The server runs whatever you point it at — remote URL or an inline wrapper. No log, no upload needed.', 'executes PHP · allow_url_include');
show_sink("// php.ini: allow_url_include = On\ninclude(\$_GET['page']);", $out);
echo '<form class="inline" method="get"><input type="text" name="page" value="'.htmlspecialchars($page).'"><button>load</button></form>';
echo '<p class="hint">Normal use: <code>?page=pages/home.php</code>. A hosted <code>http://</code> payload works, but you do not even need to host anything — a <code>data://</code> or <code>php://input</code> wrapper carries your PHP inline. Run your command with <code>?c=</code>; the flag is in the server environment.</p>';
lab_footer();
