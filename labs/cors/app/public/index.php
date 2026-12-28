<?php
/** Pigeonpost front controller: the dashboard and the customer API. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/visitors.php';
require __DIR__ . '/../lib/pages.php';
require __DIR__ . '/../lib/api.php';

$routes = [
    ['GET',     '#^/$#',                       'page_home'],
    ['GET',     '#^/docs$#',                   'page_docs'],
    ['GET',     '#^/login$#',                  'page_login'],
    ['POST',    '#^/login$#',                  'post_login'],
    ['GET',     '#^/register$#',               'page_register'],
    ['POST',    '#^/register$#',               'post_register'],
    ['POST',    '#^/logout$#',                 'post_logout'],
    ['GET',     '#^/auth/visit$#',             'page_ticket'],
    ['GET',     '#^/team$#',                   'page_team'],
    ['GET',     '#^/settings$#',               'page_settings'],
    ['POST',    '#^/settings/export$#',        'post_export'],

    ['GET',     '#^/api/v1/account$#',         'api_account'],
    ['GET',     '#^/api/v1/usage$#',           'api_usage'],
    ['GET',     '#^/api/v1/billing$#',         'api_billing'],
    ['GET',     '#^/api/v2/domains$#',         'api_domains'],
    ['GET',     '#^/api/v1/team/members$#',    'api_team_list'],
    ['PUT',     '#^/api/v1/team/members$#',    'api_team_add'],
    ['OPTIONS', '#^/api/v1/team/members$#',    'cors_preflight'],
    ['GET',     '#^/api/v1/admin/master$#',    'api_admin_master'],
];

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

foreach ($routes as [$verb, $pattern, $handler]) {
    if ($verb === $method && preg_match($pattern, $path, $found)) {
        $handler(...array_slice($found, 1));
        exit;
    }
}
str_starts_with($path, '/api/') ? json_out(['error' => 'no such endpoint'], 404) : not_found();
