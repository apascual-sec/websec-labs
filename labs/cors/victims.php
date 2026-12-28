<?php
/**
 * Who can be sent to a page on the exploit server. Each of them is signed in to Pigeonpost in
 * the same browser when they open your page. Loaded by the exploit server.
 */
require_once '/srv/app/lib/bootstrap.php';
require_once '/srv/app/lib/visitors.php';

$visitor = fn(string $username, string $label): array => [
    'label' => $label,
    'visit' => fn(string $url): array => [[], visit_steps($username, $url)],
];

return [
    'maya'  => $visitor('maya',  'Maya · Fennel & Rye, a bakery'),
    'otto'  => $visitor('otto',  'Otto · Bikeshed Parts, still has the old usage counter on his site'),
    'jules' => $visitor('jules', 'Jules · Paper Lantern, uses the desktop app for billing'),
    'priya' => $visitor('priya', 'Priya · Tidepool Labs, on API v2'),
    'hugo'  => $visitor('hugo',  'Hugo · delivery operator, with the agent running on his workstation'),
    'bea'   => $visitor('bea',   'Bea · owner of the Kestrel Books team'),
    'ilse'  => $visitor('ilse',  'Ilse · Northlight, exports her subscribers every week'),
    'wim'   => $visitor('wim',   'Wim · Pigeonpost admin'),
];
