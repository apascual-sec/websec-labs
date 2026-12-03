<?php
// WebDAV-style PUT handler: writes the request body to files/<name>, unrestricted.
$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);   // /u_putdav/files/shell.php
$name = basename((string)$uri);
if ($name === '' || $name === 'files' || $name === '_put.php') {
    http_response_code(400); echo 'bad path'; exit;
}
$dir = __DIR__.'/files';
if (!is_dir($dir)) @mkdir($dir, 0777, true);
$body = file_get_contents('php://input');
file_put_contents($dir.'/'.$name, $body);
http_response_code(201);
header('Content-Type: text/plain');
echo "201 Created: files/$name (".strlen($body)." bytes)";
