<?php
// Internal configuration — never meant to be exposed to users.
// include() executes this file, so the value below is never printed.
// Read the SOURCE (php://filter base64) to leak it.
$config = [
    'db_host' => '127.0.0.1',
    'db_name' => 'webapp',
    'db_user' => 'webapp',
    'db_pass' => 'd0nt-l3ak-me',
    'flag'    => 'FLAG{php_filter_base64_s0urce_leak}',
];
