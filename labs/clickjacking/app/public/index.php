<?php
/** Quorum front controller: which page, and what each part of the site says about frames. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/pages.php';

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

// ---- who may put a page in a frame ----------------------------------------------------------
// Most of the members' site says nothing: the association's public website frames it.
if ($path === '/minutes' || str_starts_with($path, '/minutes/')) {
    // the secretary asked for the minutes to be framed by this site only
    header('X-Frame-Options: ALLOW-FROM ' . cfg('app_url') . '/');
}
if ($path === '/address-book' || str_starts_with($path, '/address-book/')) {
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: frame-ancestors 'none'");
}
if ($path === '/office' || str_starts_with($path, '/office/')) {
    if ($path === '/office/delegate') {
        header('X-Frame-Options: DENY');
        header("Content-Security-Policy: frame-ancestors 'none'");
    } else {
        header('X-Frame-Options: SAMEORIGIN');
    }
}

if ($method === 'GET' && preg_match('#^/notices/(\d{1,9})$#', $path, $found)) {
    page_notice((int) $found[1]);
}
$pages = [
    '/'                      => ['GET' => 'page_home'],
    '/about'                 => ['GET' => 'page_about'],
    '/join'                  => ['GET' => 'page_join', 'POST' => 'page_join'],
    '/signin'                => ['GET' => 'page_signin', 'POST' => 'page_signin'],
    '/me'                    => ['GET' => 'page_me'],
    '/mail'                  => ['GET' => 'page_mail'],
    '/keys'                  => ['GET' => 'page_keys'],
    '/keys/lend'             => ['GET' => 'page_keys_lend', 'POST' => 'page_keys_lend'],
    '/minutes'               => ['GET' => 'page_minutes'],
    '/minutes/share'         => ['GET' => 'page_minutes_share', 'POST' => 'page_minutes_share'],
    '/bulletin'              => ['GET' => 'page_bulletin'],
    '/bulletin/list'         => ['GET' => 'page_bulletin_list', 'POST' => 'page_bulletin_list'],
    '/committee'             => ['GET' => 'page_committee'],
    '/committee/roles'       => ['GET' => 'page_committee_roles', 'POST' => 'page_committee_roles'],
    '/claims'                => ['GET' => 'page_claims', 'POST' => 'page_claims'],
    '/claims/approve'        => ['GET' => 'page_claims_approve', 'POST' => 'page_claims_approve'],
    '/address-book'          => ['GET' => 'page_address_book', 'POST' => 'page_address_book'],
    '/address-book/share'    => ['GET' => 'page_address_book_share', 'POST' => 'page_address_book_share'],
    '/m/address-book'        => ['GET' => fn () => page_address_book(true), 'POST' => fn () => page_address_book(true)],
    '/m/address-book/share'  => ['GET' => fn () => page_address_book_share(true), 'POST' => fn () => page_address_book_share(true)],
    '/bookings'              => ['GET' => 'page_bookings', 'POST' => 'page_bookings'],
    '/bookings/approve'      => ['GET' => 'page_bookings_approve', 'POST' => 'page_bookings_approve'],
    '/notices'               => ['GET' => 'page_notices'],
    '/notices/new'           => ['GET' => 'page_notices_new', 'POST' => 'page_notices_new'],
    '/office'                => ['GET' => 'page_office'],
    '/office/observers'      => ['GET' => 'page_office_observers', 'POST' => 'page_office_observers'],
    '/office/delegate'       => ['GET' => 'page_office_delegate', 'POST' => 'page_office_delegate'],
    '/visit'                 => ['GET' => 'page_visit'],
    '/signout'               => ['GET' => function (): never {
        sign_out();
        go('/');
    }],
];
if (isset($pages[$path][$method])) {
    $pages[$path][$method]();
}
refuse(isset($pages[$path]) ? 405 : 404, isset($pages[$path]) ? 'Not that way' : 'Not found', isset($pages[$path]) ? 'This page does not take that kind of request.' : 'There is no such page on Quorum.');
