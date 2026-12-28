<?php
/**
 * Callsheet front controller. In the story there are two programs here, one behind the other:
 * the gateway at the theatre's front door, and the crew portal it protects.
 */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/pages.php';
require __DIR__ . '/../lib/office.php';

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

// ==== the gateway ==========================================================================
header('Via: 1.1 lantern-gateway');

// Rule 12: nothing under /vault leaves the building.
if (preg_match('#^/vault(/|$)#i', $path)) {
    http_response_code(403);
    header('Content-Type: text/html');
    echo "<html>\n<head><title>403 Forbidden</title></head>\n<body>\n<center><h1>403 Forbidden</h1></center>\n",
         "<hr><center>lantern-gateway/1.4 (rule 12)</center>\n</body>\n</html>\n";
    exit;
}

// Rule 15: X-Forwarded-User is the gateway's to set, after single sign-on. Whatever a browser
// sends under that name is dropped before the request goes on.
$headers = [];
foreach (getallheaders() as $name => $value) {
    if (strcasecmp($name, 'X-Forwarded-User') === 0) {
        continue;
    }
    $headers[$name] = $value;
}
$GLOBALS['headers'] = $headers;

// ==== the crew portal ======================================================================
header('Vary: X-Original-URL');

// The portal used to live under a sub-path of the old intranet, whose proxy sent the address it
// had been asked for in this header. The portal still honours it.
foreach ($headers as $name => $value) {
    if (strcasecmp($name, 'X-Original-URL') === 0 && str_starts_with($value, '/')) {
        $path = '/' . trim(rawurldecode((string) parse_url($value, PHP_URL_PATH)), '/');
    }
}
$GLOBALS['path'] = $path;

$routes = [
    ['GET',  '#^/$#',                        'page_landing'],
    ['GET',  '#^/robots\.txt$#',             'page_robots'],
    ['GET',  '#^/login$#',                   'page_login'],
    ['POST', '#^/login$#',                   'post_login'],
    ['GET',  '#^/join$#',                    'page_join'],
    ['POST', '#^/join$#',                    'post_join'],
    ['POST', '#^/logout$#',                  'post_logout'],
    ['GET',  '#^/handbook$#',                'page_handbook'],

    ['GET',  '#^/callboard$#',               'page_callboard'],
    ['GET',  '#^/rota$#',                    'page_rota'],
    ['GET',  '#^/rota/manage$#',             'page_rota_manage'],
    ['GET',  '#^/props$#',                   'page_props'],
    ['GET',  '#^/profile$#',                 'page_profile'],
    ['GET',  '#^/lighting$#',                'page_lighting'],
    ['*',    '#^/lighting/override$#',       'any_lighting_override'],
    ['GET',  '#^/boxoffice$#',               'page_boxoffice'],
    ['GET',  '#^/boxoffice/till$#',          'page_till'],
    ['GET',  '#^/greenroom$#',               'page_greenroom'],
    ['GET',  '#^/members$#',                 'page_members'],
    ['GET',  '#^/crew/promote$#',            'page_promote'],
    ['GET',  '#^/crew/promote/confirm$#',    'page_promote_confirm'],
    ['POST', '#^/crew/promote/done$#',       'post_promote_done'],

    ['GET',  '#^/backstage/office-admin$#',  'page_office_admin'],
    ['GET',  '#^/payroll$#',                 'page_payroll'],
    ['GET',  '#^/vault/contracts$#',         'page_contracts'],
    ['GET',  '#^/office/season$#',           'page_season'],

    ['GET',  '#^/api/me$#',                  'api_me'],
    ['PATCH', '#^/api/me$#',                 'api_me_update'],
    ['GET',  '#^/api/v1/members$#',          'api_members_v1'],
    ['GET',  '#^/api/v2/members$#',          'api_members_v2'],
];

foreach ($routes as [$verb, $pattern, $handler]) {
    if (($verb === '*' || $verb === $method) && preg_match($pattern, $path, $found)) {
        $handler(...array_slice($found, 1));
        exit;
    }
}
if (str_starts_with($path, '/api/')) {
    json_out(['error' => 'No such endpoint.'], 404);
}
not_found();
