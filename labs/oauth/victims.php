<?php
/**
 * Who can be sent to a page on the exploit server. Four of them are signed in to Aviary ID
 * and use Fieldbook's apps; Ragnar is signed in to his Fieldbook Connect account. They open
 * your page in a real browser, wait a few seconds and leave. Loaded by the exploit server.
 */
$settings = require '/etc/websec/app.php';
$key      = $settings['secrets']['visit_key'];
$aviary   = fn (string $email): string => $settings['urls']['idp'] . '/visit?who=' . rawurlencode($email) . '&pass=' . hash_hmac('sha256', 'idp|' . $email, $key);
$connect  = fn (string $name): string => $settings['urls']['app'] . '/connect/visit?who=' . $name . '&pass=' . hash_hmac('sha256', 'app|' . $name, $key);
$visitor  = fn (string $label, string $signin): array => [
    'label' => $label,
    'visit' => fn (string $url): array => [[], [['goto', $signin], ['goto', $url], ['wait', 4]]],
];

return [
    'mirela'  => $visitor('Mirela · signed in to Aviary ID, uses Lite', $aviary('mirela@aviary.test')),
    'bram'    => $visitor('Bram · signed in to Aviary ID, keeps a Notebook', $aviary('bram@aviary.test')),
    'ragnar'  => $visitor('Ragnar · signed in to his Fieldbook Connect account', $connect('ragnar')),
    'ilse'    => $visitor('Ilse · signed in to Aviary ID, uses Gallery', $aviary('ilse@aviary.test')),
    'sunniva' => $visitor('Sunniva · signed in to Aviary ID, the warden', $aviary('sunniva@aviary.test')),
];
