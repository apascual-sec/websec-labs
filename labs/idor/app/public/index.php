<?php
/** Pawprint front controller: one table of routes, one function per page or action. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/pages.php';
require __DIR__ . '/../lib/api.php';

$routes = [
    ['GET',  '#^/$#',                                      'page_landing'],
    ['GET',  '#^/account/login$#',                         'page_login'],
    ['POST', '#^/account/login$#',                         'post_login'],
    ['GET',  '#^/account/register$#',                      'page_register'],
    ['POST', '#^/account/register$#',                      'post_register'],
    ['POST', '#^/account/logout$#',                        'post_logout'],
    ['GET',  '#^/developers$#',                            'page_developers'],

    ['GET',  '#^/home$#',                                  'page_home'],
    ['POST', '#^/home/pet$#',                              'post_home_pet'],
    ['GET',  '#^/pets/(\d{1,9})$#',                        'page_pet'],
    ['POST', '#^/pets/(\d{1,9})/sitters$#',                'post_sitter_add'],
    ['POST', '#^/pets/(\d{1,9})/sitters/remove$#',         'post_sitter_remove'],

    ['GET',  '#^/invoices$#',                              'page_invoices'],
    ['GET',  '#^/invoices/(\d{1,9})$#',                    'page_invoice'],
    ['GET',  '#^/invoices/(\d{1,9})/print$#',              'page_invoice_print'],
    ['GET',  '#^/certificates$#',                          'page_certificates'],
    ['GET',  '#^/certificates/(PP-\d{4}-\d{4})\.txt$#',    'file_certificate'],
    ['GET',  '#^/results$#',                               'page_results'],
    ['GET',  '#^/results/view$#',                          'page_result'],
    ['GET',  '#^/prescriptions$#',                         'page_prescriptions'],
    ['GET',  '#^/prescriptions/(\d{1,9})$#',               'page_prescription'],
    ['GET',  '#^/prescriptions/(\d{1,9})/print$#',         'page_prescription_print'],
    ['GET',  '#^/visits$#',                                'page_visits'],
    ['GET',  '#^/statement$#',                             'page_statement'],
    ['GET',  '#^/card$#',                                  'page_card'],
    ['GET',  '#^/billing$#',                               'page_billing'],
    ['POST', '#^/billing/use$#',                           'post_billing_use'],
    ['POST', '#^/billing/save$#',                          'post_billing_save'],
    ['GET',  '#^/billing/profiles/(\d{1,9})$#',            'page_billing_profile'],

    ['GET',  '#^/api/v2/me$#',                             'api_me'],
    ['GET',  '#^/api/v2/spotlight$#',                      'api_spotlight'],
    ['GET',  '#^/api/v2/statement$#',                      'api_statement'],
    ['GET',  '#^/api/v2/visits$#',                         'api_visits'],
    ['GET',  '#^/api/v2/visits/([^/]{1,40})$#',            'api_visit'],
    ['GET',  '#^/api/v2/cards/([0-9a-fA-F-]{36})$#',       'api_card'],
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
