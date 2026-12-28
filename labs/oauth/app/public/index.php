<?php
/** Fieldbook front controller: one table of routes, one function per page or action. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/areas.php';

$here   = cfg('app_url');
$out    = fn (string $app, string $to): Closure => function () use ($app, $to): never {
    pass_drop($app);
    go($to);
};
$routes = [
    'GET /'                        => 'page_front',
    'GET /team'                    => 'page_team',
    'GET /about'                   => 'page_about',
    'GET /out'                     => 'page_out',

    'GET /kiosk'                   => 'page_kiosk',
    'GET /assets/kiosk.js'         => 'asset_kiosk',
    'GET /lite'                    => 'page_lite',
    'GET /gallery'                 => 'page_gallery',
    'GET /sync'                    => 'page_sync',
    'GET /sync/code'               => 'page_sync_code',

    'GET /m'                       => 'page_m',
    'POST /m/authenticate'         => 'post_m_authenticate',
    'POST /m/out'                  => $out('m', '/m'),

    'GET /web'                     => 'page_web',
    'GET /web/login'               => fn () => oauth_start('web', 'fieldbook-web', $here . '/web/callback', 'openid email profile'),
    'GET /web/callback'            => 'page_web_callback',
    'POST /web/out'                => $out('web', '/web'),

    'GET /club'                    => 'page_club',
    'GET /club/login'              => fn () => oauth_start('club', 'fieldbook-club', $here . '/club/callback', 'openid email'),
    'GET /club/callback'           => 'page_club_callback',
    'POST /club/out'               => $out('club', '/club'),

    'GET /connect'                 => 'page_connect',
    'POST /connect/join'           => 'post_connect_join',
    'POST /connect/login'          => 'post_connect_login',
    'POST /connect/out'            => $out('connect', '/connect'),
    // linking sends no state, so nothing ties the answer to the browser that asked
    'GET /connect/link'            => fn () => oauth_start('connect', 'fieldbook-connect', $here . '/connect/callback', 'openid', false),
    'GET /connect/callback'        => 'page_connect_callback',
    'GET /connect/signin'          => fn () => oauth_start('connect', 'fieldbook-connect', $here . '/connect/signin/callback', 'openid'),
    'GET /connect/signin/callback' => 'page_connect_signin_callback',
    'GET /connect/visit'           => 'page_connect_visit',

    'GET /partners'                => 'page_partners',
    'GET /partners/login'          => 'page_partners_login',
    'GET /partners/callback'       => 'page_partners_callback',
    'POST /partners/out'           => $out('partners', '/partners'),

    'GET /console'                 => 'page_console',
    'POST /console/authenticate'   => 'post_console_authenticate',
    'POST /console/out'            => $out('console', '/console'),
];

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');
if (isset($routes["$method $path"])) {
    $routes["$method $path"]();
}
problem('Not found', 'There is no such page.', 404);
