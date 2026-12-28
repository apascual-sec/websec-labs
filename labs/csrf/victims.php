<?php
/**
 * Who can be sent to a page on the exploit server. Each of them is signed in to Tenner in the
 * same browser when they open your page. Loaded by the exploit server.
 */
require_once '/srv/app/lib/bootstrap.php';
require_once '/srv/app/lib/visitors.php';

$visitor = fn(string $username, string $label, ?callable $after = null): array => [
    'label' => $label,
    'visit' => fn(string $url): array => [[], visit_steps($username, $url, $after ? $after() : [])],
];

return [
    'noor'   => $visitor('noor',   'Noor · with Tenner since 2016'),
    'ravi'   => $visitor('ravi',   'Ravi · Hartley Court'),
    'imogen' => $visitor('imogen', 'Imogen · connects Tenner to her budget app'),
    'greta'  => $visitor('greta',  'Greta · keeps 12 Marlowe Road'),
    'bruno'  => $visitor('bruno',  'Bruno · keeps 4b Canal Street'),
    'dara'   => $visitor('dara',   'Dara · pays everything with Tenner Pay'),
    'lena'   => $visitor('lena',   'Lena · 4b Canal Street'),
    'tomas'  => $visitor('tomas',  'Tomas · uses the API'),
    // After your page, Felix opens Tenner and types his payout account, as he always does.
    'felix'  => $visitor('felix',  'Felix · updates his payout account every time he opens Tenner', fn(): array => [
        ['goto', cfg('app_url') . '/account'], ['wait', 1],
        ['type', '#payout-iban', row("SELECT v FROM secrets WHERE k = 'felix_iban'")['v']],
        ['click', '#payout-save'], ['wait', 2.5],
    ]),
    'signe'  => $visitor('signe',  'Signe · changed her password last week'),
    'odile'  => $visitor('odile',  'Odile · operator at Tenner'),
];
