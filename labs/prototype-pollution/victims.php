<?php
/**
 * Who can be sent to a page on the exploit server: two members of Heirloom, each signed in
 * to one room. They open your page in a real browser, follow it wherever it sends them,
 * leave it open for a few seconds and go. Loaded by the exploit server.
 */
$settings = require '/etc/websec/app.php';
$door     = fn (string $room, string $name): string => $settings['urls']['app'] . "/$room/visit?pass=" . hash_hmac('sha256', "$room|$name", $settings['secrets'][$room]);
$visitor  = fn (string $label, string $door): array => [
    'label' => $label,
    'visit' => fn (string $url): array => [[], [['goto', $door], ['goto', $url], ['wait', 6]]],
];

return [
    'hazel' => $visitor('Hazel · keeps notes in the seed finder', $door('finder', 'hazel')),
    'rowan' => $visitor('Rowan · keeps a bench in the potting notes', $door('potting', 'rowan')),
];
