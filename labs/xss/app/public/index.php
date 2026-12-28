<?php
/** Staplebound front controller: one table of routes, one function per page. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/visitors.php';
require __DIR__ . '/../lib/art.php';
require __DIR__ . '/../lib/pages.php';
require __DIR__ . '/../lib/account.php';
require __DIR__ . '/../lib/staff.php';

$routes = [
    ['GET',  '#^/$#',                         'page_home'],
    ['GET',  '#^/shelf$#',                    'page_shelf'],
    ['GET',  '#^/search$#',                   'page_search'],
    ['GET',  '#^/zine/(\d+)$#',               'page_zine'],
    ['POST', '#^/zine/(\d+)/letters$#',       'post_letter'],
    ['POST', '#^/zine/(\d+)/feature$#',       'post_feature'],
    ['GET',  '#^/member/([a-z0-9_]{3,20})$#', 'page_member'],
    ['GET',  '#^/members$#',                  'page_members'],
    ['GET',  '#^/board$#',                    'page_board'],
    ['POST', '#^/board$#',                    'post_board'],
    ['GET',  '#^/meets$#',                    'page_meets'],
    ['GET',  '#^/badge$#',                    'page_badge'],
    ['GET',  '#^/widget$#',                   'page_widget'],
    ['GET',  '#^/support$#',                  'page_support'],
    ['POST', '#^/support$#',                  'post_support'],
    ['GET',  '#^/report$#',                   'page_report'],
    ['POST', '#^/report$#',                   'post_report'],
    ['GET',  '#^/api/zines$#',                'api_zines'],

    ['GET',  '#^/account$#',                  'page_account'],
    ['GET',  '#^/account/login$#',            'page_login'],
    ['POST', '#^/account/login$#',            'post_login'],
    ['GET',  '#^/account/register$#',         'page_register'],
    ['POST', '#^/account/register$#',         'post_register'],
    ['POST', '#^/account/logout$#',           'post_logout'],
    ['POST', '#^/account/profile$#',          'post_profile'],
    ['POST', '#^/account/verify$#',           'post_verify'],
    ['POST', '#^/account/maker-request$#',    'post_maker_request'],
    ['POST', '#^/account/zines$#',            'post_zine'],

    ['GET',  '#^/backroom$#',                 'page_backroom'],
    ['GET',  '#^/backroom/login$#',           'page_backroom_login'],
    ['POST', '#^/backroom/login$#',           'post_backroom_login'],
    ['GET',  '#^/backroom/inbox$#',           'page_inbox'],
    ['GET',  '#^/backroom/lockers$#',         'page_lockers'],
    ['GET',  '#^/console$#',                  'page_console'],
    ['GET',  '#^/console/login$#',            'page_console_login'],
    ['POST', '#^/console/login$#',            'post_console_login'],
    ['GET',  '#^/console/requests$#',         'page_requests'],
    ['GET',  '#^/console/settings$#',         'page_settings'],
];

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

foreach ($routes as [$verb, $pattern, $handler]) {
    if ($verb === $method && preg_match($pattern, $path, $found)) {
        $handler(...array_slice($found, 1));
        exit;
    }
}
not_found();
