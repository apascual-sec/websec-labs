<?php
/** Gatefold front controller: one table of routes, one function per page or action. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/jwt.php';
require __DIR__ . '/../lib/rooms.php';
require __DIR__ . '/../lib/pages.php';

$routes = [
    ['GET',  '#^/$#',                              'page_landing'],
    ['GET',  '#^/login$#',                         'page_login'],
    ['POST', '#^/login$#',                         'post_login'],
    ['GET',  '#^/join$#',                          'page_join'],
    ['POST', '#^/join$#',                          'post_join'],
    ['POST', '#^/logout$#',                        'post_logout'],
    ['GET',  '#^/lobby$#',                         'page_lobby'],
    ['GET',  '#^/room/boxoffice/public\.pem$#',    'file_boxoffice_pem'],
    ['GET',  '#^/room/tourbus/jwks\.json$#',       'file_tourbus_jwks'],
    ['GET',  '#^/\.well-known/jwks\.json$#',       'file_club_jwks'],
    ['GET',  '#^/room/([a-z]{3,12})$#',            'page_room'],
    ['POST', '#^/room/([a-z]{3,12})/pass$#',       'post_pass'],
    ['GET',  '#^/room/([a-z]{3,12})/staff$#',      'page_staff'],
    ['GET',  '#^/api/([a-z]{3,12})/staff$#',       'api_staff'],
    ['GET',  '#^/fanclub$#',                       'page_fanclub'],
    ['POST', '#^/fanclub/badge$#',                 'post_badge'],
];

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

foreach ($routes as [$verb, $pattern, $handler]) {
    if ($verb === $method && preg_match($pattern, $path, $found)) {
        $handler(...array_slice($found, 1));
        exit;
    }
}
if (str_starts_with($path, '/api/')) {
    json_out(['error' => 'No such endpoint.'], 404);
}
not_found();
