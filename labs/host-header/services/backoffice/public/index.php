<?php
/** The back office: accounts, contracts and the keys to the rack. It listens on loopback and nowhere else. */
declare(strict_types=1);

$settings = require '/etc/websec/app.php';
$path     = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
header('Content-Type: text/html; charset=utf-8');
if ($path !== '/') {
    http_response_code(404);
    exit('<!doctype html><title>Back office</title><p>Back office: there is only the front page.</p>');
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Gantry back office</title></head>
<body>
<h1>Gantry back office</h1>
<p>Contracts, renewals and the rack. This site listens on 127.0.0.1 only: if you can read it, you are sitting at the server.</p>
<table>
  <tr><th>Rack</th><td>Unit 4, Mill Road data room</td></tr>
  <tr><th>Door code</th><td><?= htmlspecialchars($settings['flags']['routing']) ?></td></tr>
  <tr><th>Renewals due</th><td>quince, parish-council, cinema</td></tr>
</table>
</body>
</html>
