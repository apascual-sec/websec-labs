<?php
require __DIR__.'/../lib.php';
// Hidden "beta preview" endpoint, leaked in the landing page's source.
if (($_GET['key'] ?? '') === 'PV-9x3k7q') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "Beta preview access granted.\n";
    echo flag_value('htmlsecret')."\n";
} else {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 — invalid or missing beta key.";
}
