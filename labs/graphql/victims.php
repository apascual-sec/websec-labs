<?php
/**
 * Who can be sent to a page on the exploit server. Dolores produces Harbour Requests and
 * opens every link listeners send her, in a real browser, signed in to the listeners' club.
 * Loaded by the exploit server.
 */
require_once '/srv/app/lib/bootstrap.php';

return [
    'dolores' => [
        'label' => 'Dolores · producer of Harbour Requests, signed in to the club',
        'visit' => fn (string $url): array => [[], [['goto', visit_url('dolores')], ['goto', $url], ['wait', 4]]],
    ],
];
