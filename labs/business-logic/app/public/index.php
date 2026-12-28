<?php
/** Saturday Market front controller: one table of routes, one function per page or action. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/market.php';

$routes = [
    ['GET',  '#^/$#',                                 'page_square'],
    ['GET',  '#^/login$#',                            'page_login'],
    ['POST', '#^/login$#',                            'post_login'],
    ['GET',  '#^/join$#',                             'page_join'],
    ['POST', '#^/join$#',                             'post_join'],
    ['POST', '#^/logout$#',                           'post_logout'],
    ['GET',  '#^/orders$#',                           'page_orders'],
    ['GET',  '#^/order/(\d{1,9})$#',                  'page_order'],

    ['POST', '#^/stall/(coupon|giftcard)/coupon$#',   'post_coupon'],
    ['POST', '#^/stall/rounding/tea$#',               'post_tea'],
    ['POST', '#^/stall/rounding/return$#',            'post_tea_return'],
    ['POST', '#^/stall/giftcard/redeem$#',            'post_giftcard_redeem'],
    ['GET',  '#^/stall/workflow/pay$#',               'page_workflow_pay'],
    ['POST', '#^/stall/workflow/pay$#',               'post_workflow_pay'],
    ['GET',  '#^/stall/workflow/confirm$#',           'page_workflow_confirm'],
    ['GET',  '#^/stall/callback/pay$#',               'page_callback_pay'],
    ['POST', '#^/marketpay/pay$#',                    'post_marketpay'],
    ['POST', '#^/stall/callback/ipn$#',               'post_callback_ipn'],
    ['POST', '#^/stall/voucher/redeem$#',             'post_voucher_redeem'],
    ['POST', '#^/stall/loyalty/refund$#',             'post_loyalty_refund'],
    ['POST', '#^/stall/loyalty/convert$#',            'post_loyalty_convert'],

    ['GET',  '#^/stall/([a-z]{3,12})$#',              'page_stall'],
    ['POST', '#^/stall/([a-z]{3,12})/basket$#',       'post_basket'],
    ['POST', '#^/stall/([a-z]{3,12})/checkout$#',     'post_checkout'],
    ['POST', '#^/stall/([a-z]{3,12})/buy$#',          'post_buy'],
    ['POST', '#^/stall/([a-z]{3,12})/reset$#',        'post_reset'],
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
