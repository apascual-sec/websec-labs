<?php
/** Slipway: every request that is not a file comes through here. */
declare(strict_types=1);

require '/srv/app/lib/bootstrap.php';
require '/srv/app/lib/api.php';
require '/srv/app/lib/site.php';

$path   = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (str_starts_with($path, '/api/')) {
    api($path, $method);
}
if (preg_match('#^/assets/([a-z]+\.min\.js(\.map)?)$#', $path, $found)) {
    asset($found[1]);
}
leftovers($path);

match ($path) {
    '/'       => home(),
    '/berths' => berths(),
    '/tides'  => tides_page(),
    '/crew'   => crew_page(),
    '/status' => status_page(),
    '/beta'   => beta(),
    '/office' => office($method),
    default   => not_found(),
};
