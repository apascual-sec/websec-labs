<?php
/** Tenner front controller: one table of routes, one function per page or action. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/visitors.php';
require __DIR__ . '/../lib/pages.php';
require __DIR__ . '/../lib/actions.php';

$routes = [
    ['GET',  '#^/$#',                                   'page_home'],
    ['GET',  '#^/done$#',                               'page_done'],
    ['GET',  '#^/robots\.txt$#',                        'page_robots'],
    ['GET',  '#^/account/login$#',                      'page_login'],
    ['POST', '#^/account/login$#',                      'post_login'],
    ['GET',  '#^/account/register$#',                   'page_register'],
    ['POST', '#^/account/register$#',                   'post_register'],
    ['POST', '#^/account/logout$#',                     'post_logout'],
    ['GET',  '#^/auth/visit$#',                         'page_ticket'],

    ['GET',  '#^/account$#',                            'page_account'],
    ['GET',  '#^/account/session\.js$#',                'page_session_js'],
    ['POST', '#^/account/profile$#',                    'post_profile'],
    ['POST', '#^/account/note$#',                       'post_note'],
    ['POST', '#^/account/payout$#',                     'post_payout'],
    ['POST', '#^/account/security/password$#',          'post_password'],
    ['POST', '#^/account/webhook$#',                    'post_webhook'],
    ['GET',  '#^/legacy/settings$#',                    'page_legacy'],
    ['POST', '#^/legacy/settings/password$#',           'post_legacy_password'],

    ['GET',  '#^/contacts$#',                           'page_contacts'],
    ['GET',  '#^/contacts/add$#',                       'get_contact_add'],
    ['POST', '#^/contacts/remove$#',                    'post_contact_remove'],
    ['POST', '#^/api/v1/contacts$#',                    'api_contacts'],
    ['GET',  '#^/statement$#',                          'page_statement'],
    ['GET',  '#^/statement/([a-z0-9_]{3,20})$#',        'page_statement'],
    ['POST', '#^/statement/send$#',                     'post_statement_send'],
    ['GET',  '#^/inbox$#',                              'page_inbox'],

    ['GET',  '#^/houses$#',                             'page_houses'],
    ['GET',  '#^/house/(\d+)$#',                        'page_house'],
    ['POST', '#^/house/(\d+)/join$#',                   'post_house_join'],
    ['POST', '#^/house/(\d+)/requests/(\d+)/approve$#', 'post_house_approve'],
    ['POST', '#^/house/(\d+)/owner$#',                  'post_house_owner'],

    ['GET',  '#^/pay$#',                                'page_pay'],
    ['POST', '#^/pay/send$#',                           'post_pay_send'],
    ['POST', '#^/pay/memo$#',                           'post_pay_memo'],

    ['GET',  '#^/admin$#',                              'page_admin'],
    ['GET',  '#^/admin/members/role$#',                 'get_admin_role'],
];

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

// Tenner Pay runs on a newer router that lets a client name the method it means, for the ones
// that can only send GET and POST: /pay/thing?_method=DELETE
if (str_starts_with($path, '/pay/') && isset($_GET['_method']) && is_string($_GET['_method'])) {
    $method = strtoupper($_GET['_method']);
    $_POST  = $_POST + $_GET;
}

foreach ($routes as [$verb, $pattern, $handler]) {
    if ($verb === $method && preg_match($pattern, $path, $found)) {
        $handler(...array_slice($found, 1));
        exit;
    }
}
not_found();
