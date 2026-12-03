<?php
require __DIR__.'/../lib.php';
// Internal reporting endpoint, only revealed by the original source in app.js.map.
header('Content-Type: text/plain; charset=utf-8');
if (($_GET['key'] ?? '') === 'rk_2e6b94c7') {
    echo "Internal report access granted.\n";
    echo flag_value('sourcemap')."\n";
} else {
    http_response_code(403);
    echo "403 — invalid report key.";
}
