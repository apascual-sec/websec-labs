<?php
/** Longwave front controller: three GraphQL APIs and the pages that use them. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

$path = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

$apis = ['/graphql' => 'public', '/archive/graphql' => 'archive', '/studio/graphql' => 'studio'];
if (isset($apis[$path])) {
    require __DIR__ . '/../lib/graphql.php';
    require __DIR__ . '/../lib/api-' . $apis[$path] . '.php';
    try {
        ('serve_' . $apis[$path])();
    } catch (Throwable $problem) {
        error_log('longwave: ' . $problem->getMessage());
        gql_fail(500, 'The API could not answer.');
    }
}

require __DIR__ . '/../lib/pages.php';
$pages = [
    '/'           => 'page_home',
    '/show'       => 'page_show',
    '/episode'    => 'page_episode',
    '/presenters' => 'page_presenters',
    '/club'       => 'page_club',
    '/club/visit' => 'page_club_visit',
    '/archive'    => 'page_archive',
    '/studio'     => 'page_studio',
    '/console'    => 'page_console',
    '/about'      => 'page_about',
];
if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true) && isset($pages[$path])) {
    $pages[$path]();
}
not_found();
