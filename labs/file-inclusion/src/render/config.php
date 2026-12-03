<?php
// Internal configuration for the template engine — not meant to be exposed.
// include() executes this file, so the value below never reaches the page.
$config = [
    'cache_dir' => '/tmp/tpl',
    'db_user'   => 'render',
    'db_pass'   => 'r3nder-pool',
    'flag'      => 'generated-at-container-start',
];
