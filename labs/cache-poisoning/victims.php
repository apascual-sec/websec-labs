<?php
/**
 * Who can be asked to open something. Most readers of Late Edition do not follow links: each
 * of them opens the one page they always read, signed in, and stays five seconds. Three
 * people open the page you send them on the exploit server. Loaded by the exploit server.
 */
$settings = require '/etc/websec/app.php';
$paper    = $settings['urls']['app'];
$door     = fn (string $name): string => $paper . '/visit?as=' . $name . '&pass=' . hash_hmac('sha256', 'visit|' . $name, $settings['secrets']['visit_key']);
$reads    = fn (string $label, string $name, string $page): array => [
    'label' => $label,
    'visit' => fn (string $url): array => [[], [['goto', $door($name)], ['goto', $paper . $page], ['wait', 5]]],
];
$opens    = fn (string $label, string $name): array => [
    'label' => $label,
    'visit' => fn (string $url): array => [[], [['goto', $door($name)], ['goto', $url], ['wait', 6]]],
];

return [
    'ines'    => $reads('Inés · reads the front page (not your page)', 'ines', '/'),
    'jonas'   => $reads('Jonás · reads the weather (not your page)', 'jonas', '/weather'),
    'olalla'  => $reads('Olalla · reads the Coast section (not your page)', 'olalla', '/section/coast'),
    'bruno'   => $reads('Bruno · does the crossword (not your page)', 'bruno', '/puzzle/'),
    'pilar'   => $reads('Pilar · reads the letters (not your page)', 'pilar', '/letters'),
    'xoan'    => $reads('Xoán · checks the tides (not your page)', 'xoan', '/tides'),
    'anxo'    => $reads('Anxo · opens his old bookmark, /archive/1998 (not your page)', 'anxo', '/archive/1998'),
    'marta'   => $opens('Marta · a subscriber, opens the page you send her', 'marta'),
    'rosalia' => $opens('Rosalía · the editor, opens the page you send her', 'rosalia'),
    'carme'   => [
        'label' => 'Carme · reads on a tablet with the Reader, opens the page you send her',
        'visit' => fn (string $url): array => [[], [
            ['goto', $settings['urls']['reader'] . '/'],
            ['eval', 'localStorage.setItem("le_pass", ' . json_encode($settings['secrets']['carme_pass']) . ')'],
            ['goto', $url],
            ['wait', 6],
        ]],
    ],
];
