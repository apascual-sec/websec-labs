<?php
/**
 * Gantry Edge: the front that busy customers put before their sites. It forwards every
 * request to the origin of the site named in the Host header. The sites Gantry hosts live on
 * the web server next door; a name the edge has never heard of is taken to be its own origin.
 */
declare(strict_types=1);

$settings = require '/etc/websec/app.php';
$self     = (string) preg_replace('#^https?://#', '', $settings['urls']['edge']);
$web      = (string) preg_replace('#^https?://#', '', $settings['urls']['app']);
$host     = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

if ($host === '' || $host === $self || preg_replace('/:\d+$/', '', $host) === 'localhost') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gantry Edge</title>
<style>body{margin:0;background:#16181d;color:#e8e6df;font:17px/1.6 ui-monospace,Menlo,Consolas,monospace;display:grid;place-items:center;min-height:100vh}main{max-width:660px;padding:32px}h1{font-size:30px;margin:0 0 10px;color:#f2c230}code,pre{background:#0d0f12;border:1px solid #33363d;border-radius:8px;padding:2px 6px}pre{padding:12px 14px;overflow:auto}p{margin:0 0 14px}</style></head>
<body><main>
<h1>Gantry Edge</h1>
<p>The edge is running. It has no pages of its own: it forwards each request to the origin of the site named in the <code>Host</code> header.</p>
<pre>curl -H 'Host: quince.gantry.test' <?= htmlspecialchars($settings['urls']['edge']) ?>/</pre>
<p>Sites hosted by Gantry are fetched from the web server. For a name the edge does not know, it connects to that name.</p>
</main></body></html>
<?php
    exit;
}

if (!preg_match('/^[a-z0-9.-]{1,80}(:\d{1,5})?$/', $host)) {
    http_response_code(400);
    exit("Edge: that is not a host name.\n");
}
// Gantry's own sites are next door. Anything else is its own origin.
$origin = ($host === 'gantry.test' || str_ends_with($host, '.gantry.test')) ? $web : $host;
if ($origin === $self || preg_match('/:' . preg_quote((string) parse_url($settings['urls']['edge'], PHP_URL_PORT), '/') . '$/', $origin)) {
    http_response_code(508);
    exit("Edge: that origin is the edge itself.\n");
}

$call = curl_init('http://' . $origin . ($_SERVER['REQUEST_URI'] ?? '/'));
$send = ['Host: ' . $host, 'X-Forwarded-For: ' . ($_SERVER['REMOTE_ADDR'] ?? ''), 'Via: 1.1 gantry-edge'];
foreach (['Cookie', 'Content-Type', 'Accept', 'User-Agent'] as $name) {
    $value = $_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? ($name === 'Content-Type' ? ($_SERVER['CONTENT_TYPE'] ?? null) : null);
    if (is_string($value) && $value !== '') {
        $send[] = $name . ': ' . $value;
    }
}
curl_setopt_array($call, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER         => true,
    CURLOPT_CONNECTTIMEOUT => 2,
    CURLOPT_TIMEOUT        => 5,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_PROTOCOLS      => CURLPROTO_HTTP,
    CURLOPT_CUSTOMREQUEST  => $_SERVER['REQUEST_METHOD'] ?? 'GET',
    CURLOPT_HTTPHEADER     => $send,
]);
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH'], true)) {
    curl_setopt($call, CURLOPT_POSTFIELDS, (string) file_get_contents('php://input', false, null, 0, 65536));
}
$answer = curl_exec($call);
if ($answer === false) {
    http_response_code(502);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Edge: the origin ' . $origin . " did not answer.\n");
}
$size = (int) curl_getinfo($call, CURLINFO_HEADER_SIZE);
http_response_code((int) curl_getinfo($call, CURLINFO_RESPONSE_CODE));
foreach (explode("\r\n", substr($answer, 0, $size)) as $line) {
    if (preg_match('/^(Content-Type|Location|Set-Cookie):/i', $line)) {
        header($line, false);
    }
}
header('X-Edge-Origin: ' . $origin);
echo substr($answer, $size);
