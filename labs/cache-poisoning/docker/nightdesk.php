<?php
/**
 * The night desk. Somebody in the newsroom opens the proofs every so often, signed in, the
 * way the rest of us open the front page. Runs for as long as the container does.
 */
declare(strict_types=1);

$settings = require '/etc/websec/app.php';
$context  = stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true, 'follow_location' => 0,
    'header' => "Cookie: le_session={$settings['secrets']['night_session']}\r\nUser-Agent: LateEdition-NightDesk/1.0\r\nConnection: close\r\n"]]);
while (true) {
    // every three quarters of a minute, or sooner if the press was not answering yet
    $opened = @file_get_contents($settings['urls']['app'] . '/proofs/today', false, $context);
    sleep($opened === false ? 3 : 45);
}
