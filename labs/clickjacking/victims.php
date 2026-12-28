<?php
/**
 * Who can be sent to a page on the exploit server. Nine are signed in to Quorum and one to the
 * suggestion box. They open your page in a real browser and do as a page tells them: they
 * press the buttons whose label starts with "Click". Loaded by the exploit server.
 */
$settings = require '/etc/websec/app.php';
$key      = $settings['secrets']['visit_key'];
$quorum   = fn (string $name): string => $settings['urls']['app'] . '/visit?as=' . $name . '&pass=' . hash_hmac('sha256', 'visit|' . $name, $key);
$box      = fn (string $name): string => $settings['urls']['box'] . '/visit?as=' . $name . '&pass=' . hash_hmac('sha256', 'box|' . $name, $key);

// Most people: open the page, look at it, press every button that says "Click...", one after another.
$presses = fn (string $label, string $signin): array => [
    'label' => $label,
    'visit' => fn (string $url): array => [[], [['goto', $signin], ['goto', $url], ['wait', 2.5], ['press', 'Click', 1.5], ['wait', 2]]],
];

return [
    'hollis' => $presses('Hollis · caretaker, lends the hall key', $quorum('hollis')),
    'maren'  => $presses('Maren · secretary, shares the closed minutes', $quorum('maren')),
    'odalys' => $presses('Odalys · editor, keeps the bulletin list', $quorum('odalys')),
    'ingrid' => $presses('Ingrid · chair, makes stewards', $quorum('ingrid')),
    'bartek' => $presses('Bartek · treasurer, pays claims', $quorum('bartek')),
    'corin'  => $presses('Corin · a resident with a full address book', $quorum('corin')),
    // Wren does not read what a button says. She clicks once, somewhere in the window, and
    // only if she is still on the page she was sent to.
    'wren'   => [
        'label' => 'Wren · bookings officer. Clicks once, anywhere in the window',
        'visit' => fn (string $url): array => [[], [
            ['goto', $quorum('wren')], ['goto', $url], ['wait', 2.5], ['stay', $settings['urls']['exploit']],
            ['point', random_int(80, 920) / 1000, random_int(80, 920) / 1000], ['wait', 2],
        ]],
    ],
    'tamsin' => $presses('Tamsin · vice-chair, admits observers in the office', $quorum('tamsin')),
    'jory'   => $presses('Jory · signed in to the suggestion box', $box('jory')),
    // Ilya presses like the others and, when a window asks for it, double-clicks.
    'ilya'   => [
        'label' => 'Ilya · president, names the delegate. Double-clicks when asked',
        'visit' => fn (string $url): array => [[], [
            ['goto', $quorum('ilya')], ['goto', $url], ['wait', 2.5], ['press', 'Click', 1.5], ['wait', 1.5],
            ['dblpress', 'Click'], ['wait', 2],
        ]],
    ],
];
