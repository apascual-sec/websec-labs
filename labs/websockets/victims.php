<?php
/**
 * Who can be sent to a page on the exploit server: two bidders, signed in to Paddle. They open
 * your page in a real browser, leave it open for a few seconds and go. Nell, the clerk, is not
 * on this list: she comes to her desk when a bidder asks it something. Loaded by the exploit server.
 */
$settings = require '/etc/websec/app.php';
$door     = fn (string $name): string => $settings['urls']['app'] . '/visit?as=' . $name . '&pass=' . hash_hmac('sha256', 'visit|' . $name, $settings['secrets']['visit_key']);
$visitor  = fn (string $label, string $name): array => [
    'label' => $label,
    'visit' => fn (string $url): array => [[], [['goto', $door($name)], ['goto', $url], ['wait', 5]]],
];

return [
    'ottoline' => $visitor('Ottoline · bidder, paddle 17, signed in to Paddle', 'ottoline'),
    'leopold'  => $visitor('Leopold · telephone bidder, paddle 23, signed in to Paddle', 'leopold'),
];
