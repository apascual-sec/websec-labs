<?php
/** The Ferryman front controller: one table of routes, one function per page or action. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/doors.php';

$routes = [
    ['GET',  '#^/$#',                              'page_lobby'],
    ['GET',  '#^/team$#',                          'page_team'],
    ['GET',  '#^/door/wifi/manual$#',              'page_manual'],
    ['GET',  '#^/door/lounge/members$#',           'page_members'],
    ['GET',  '#^/door/bookings/mail$#',            'page_mail'],
    ['GET',  '#^/door/office/forgot$#',            'page_office_forgot'],
    ['POST', '#^/door/office/forgot$#',            'post_office_forgot'],
    ['GET',  '#^/door/office/question$#',          'page_office_question'],
    ['POST', '#^/door/office/question$#',          'post_office_question'],
    ['GET',  '#^/door/office/newpass$#',           'page_office_newpass'],
    ['POST', '#^/door/office/newpass$#',           'post_office_newpass'],
    ['GET',  '#^/door/(frontdesk|safe)/code$#',    'page_code'],
    ['POST', '#^/door/(frontdesk|safe)/code$#',    'post_code'],
    ['GET',  '#^/door/([a-z]{3,14})/register$#',   'page_register'],
    ['POST', '#^/door/([a-z]{3,14})/register$#',   'post_register'],
    ['GET',  '#^/door/(bookings|payroll)/forgot$#', 'page_forgot'],
    ['POST', '#^/door/(bookings|payroll)/forgot$#', 'post_forgot'],
    ['GET',  '#^/door/(bookings|payroll)/reset$#', 'page_reset'],
    ['POST', '#^/door/(bookings|payroll)/reset$#', 'post_reset'],
    ['GET',  '#^/door/([a-z]{3,14})$#',            'page_door'],
    ['POST', '#^/door/([a-z]{3,14})/login$#',      'post_login'],
    ['GET',  '#^/door/([a-z]{3,14})/inside$#',     'page_inside'],
    ['POST', '#^/door/([a-z]{3,14})/logout$#',     'post_logout'],
];

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

foreach ($routes as [$verb, $pattern, $handler]) {
    if ($verb === $method && preg_match($pattern, $path, $found)) {
        $handler(...array_slice($found, 1));
        exit;
    }
}
not_found();
