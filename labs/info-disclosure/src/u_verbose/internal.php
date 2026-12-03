<?php
require __DIR__.'/../lib.php';
// Internal report endpoint whose path + token leak via the API's debug dump.
header('Content-Type: text/plain; charset=utf-8');
if (($_GET['key'] ?? '') === 'dbg_7c19aa') {
    echo "catalog-api internal report\n";
    echo flag_value('verbose')."\n";
} else {
    http_response_code(403);
    echo "403 — valid report token required";
}
