<?php
/** Sawhorse front controller: one table of routes, one function per page or action. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
foreach (['front', 'catalogue', 'ledger', 'desk', 'keys', 'workshop', 'kiosk', 'treasurer', 'card', 'stock', 'reports', 'newsletter', 'committee'] as $room) {
    require __DIR__ . '/../rooms/' . $room . '.php';
}

$routes = [
    ['GET',   '/',                      'page_front'],
    ['GET',   '/about',                 'page_about'],

    ['GET',   '/catalogue',             'page_catalogue'],
    ['GET',   '/ledger',                'page_ledger'],

    ['GET',   '/desk',                  'page_desk'],
    ['POST',  '/desk',                  'post_desk'],
    ['POST',  '/desk/out',              'post_desk_out'],

    ['GET',   '/keys',                  'page_keys'],
    ['POST',  '/api/keys/open',         'api_keys_open'],

    ['GET',   '/workshop',              'page_workshop'],
    ['POST',  '/api/workshop/unlock',   'api_workshop_unlock'],
    ['POST',  '/workshop/out',          'post_workshop_out'],

    ['GET',   '/kiosk',                 'page_kiosk'],
    ['POST',  '/kiosk',                 'post_kiosk'],

    ['GET',   '/treasurer',             'page_treasurer'],
    ['POST',  '/treasurer',             'post_treasurer'],
    ['POST',  '/treasurer/out',         'post_treasurer_out'],
    ['GET',   '/treasurer/forgot',      'page_treasurer_forgot'],
    ['POST',  '/treasurer/forgot',      'post_treasurer_forgot'],
    ['GET',   '/treasurer/reset',       'page_treasurer_reset'],
    ['POST',  '/treasurer/reset',       'post_treasurer_reset'],

    ['GET',   '/card',                  'page_card'],
    ['POST',  '/card',                  'post_card'],
    ['POST',  '/card/out',              'post_card_out'],
    ['GET',   '/api/card',              'api_card'],
    ['PATCH', '/api/card',              'api_card_patch'],

    ['GET',   '/stock',                 'page_stock'],
    ['POST',  '/api/stock/search',      'api_stock_search'],

    ['GET',   '/reports',               'page_reports'],
    ['POST',  '/api/reports/run',       'api_reports_run'],

    ['GET',   '/newsletter',            'page_newsletter'],
    ['POST',  '/newsletter',            'post_newsletter'],

    ['GET',   '/committee',             'page_committee'],
    ['POST',  '/api/committee/login',   'api_committee_login'],
    ['POST',  '/api/committee/verify',  'api_committee_verify'],
    ['POST',  '/committee/out',         'post_committee_out'],
];

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

try {
    foreach ($routes as [$verb, $route, $handler]) {
        if ($verb === $method && $route === $path) {
            $handler();
            exit;
        }
    }
} catch (MongoDB\Driver\Exception\Exception $problem) {
    // the database is down or still starting: say so instead of a blank page
    error_log('sawhorse: ' . $problem->getMessage());
    if (str_starts_with($path, '/api/')) {
        json_out(['ok' => false, 'error' => 'The database is not answering. Try again in a moment.'], 503);
    }
    page('Closed for a moment', function () { ?>
<section class="sheet narrow">
  <p class="eyebrow">503</p>
  <h1>The records are locked away</h1>
  <p>The database is not answering. It may still be starting: try again in a moment.</p>
</section>
<?php }, 503);
}
if (str_starts_with($path, '/api/')) {
    json_out(['ok' => false, 'error' => 'No such endpoint.'], 404);
}
not_found();
