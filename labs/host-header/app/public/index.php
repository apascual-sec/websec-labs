<?php
/** Gantry front controller. The Host header picks the site; the path picks the page. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/portals.php';
require __DIR__ . '/../lib/sites.php';

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');
// The name the visitor asked for. A balancer in front passes it in X-Forwarded-Host, and this server believes it.
$asked  = header_in('X-Forwarded-Host') !== '' ? header_in('X-Forwarded-Host') : header_in('Host');
$name   = strtolower((string) preg_replace('/:\d+$/', '', $asked));

// ---- which site? ----------------------------------------------------------------------------
if ($name === 'staging.' . DOMAIN) {
    staging_site();
}
if ($name === 'intranet.' . DOMAIN) {
    intranet_site($method, $path);
}
if (str_ends_with($name, '.' . DOMAIN) && $name !== 'www.' . DOMAIN) {
    $site = row('SELECT * FROM tenants WHERE name = ?', [substr($name, 0, -strlen('.' . DOMAIN))]);
    if ($site) {
        tenant_site($site, $path);
    }
    refuse(404, 'No such site', 'Nothing called ' . $name . ' is hosted here.');
}
// a name that is not ours may be a parked domain, and a parked domain has one page
if ($path === '/' && !in_array($name, ['127.0.0.1', 'localhost', 'www.' . DOMAIN, DOMAIN], true)) {
    parked_site($name);
}

// ---- www.gantry.test, and every name this server does not know ---------------------------------
if (str_starts_with($path, '/internal/')) {
    page_internal($path);
}
foreach (['panel', 'billing', 'desk', 'webmail'] as $portal) {
    if ($path === '/' . $portal || str_starts_with($path, '/' . $portal . '/')) {
        // billing and the desk know their own names and refuse to be called anything else
        if (in_array($portal, ['billing', 'desk'], true) && !known_host(header_in('Host'))) {
            refuse(400, 'Unknown site', 'There is no ' . PORTALS[$portal][0] . ' at ' . header_in('Host') . '.');
        }
        portal_route($portal, $method, $path);
    }
}
$pages = [
    'GET /'             => 'page_home',
    'GET /about'        => 'page_about',
    'GET /control'      => 'page_control',
    'GET /uptime'       => 'page_uptime',
    'POST /uptime'      => 'page_uptime',
    'GET /builder'      => 'page_builder',
    'POST /builder'     => 'page_builder',
    'POST /builder/out' => function (): never {
        pass_drop('owner');
        go('/builder');
    },
];
if (isset($pages["$method $path"])) {
    $pages["$method $path"]();
}
refuse(404, 'Not found', 'There is no such page on www.' . DOMAIN . '.');
