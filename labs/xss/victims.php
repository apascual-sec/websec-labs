<?php
/**
 * Who can be sent to a page on the exploit server. Loaded by the exploit server.
 * Everybody else in this lab is reached from inside Staplebound: reports, letters, notices...
 */
require_once '/srv/app/lib/bootstrap.php';
require_once '/srv/app/lib/visitors.php';

return [
    'otis' => [
        'label' => 'Otis, a member who clicks on things',
        // He opens the page, waits a moment, clicks once in the middle of it and stays a while.
        'visit' => fn(string $url): array => [
            [visitor_cookie('otis')],
            [['goto', $url], ['wait', 1.5], ['tap', 640, 360], ['wait', 6]],
        ],
    ],
];
