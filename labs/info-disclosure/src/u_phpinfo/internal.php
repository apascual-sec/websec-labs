<?php
require __DIR__.'/../lib.php';
// Internal metrics endpoint, gated by a token that lives in the server environment
// (and is therefore exposed by a public phpinfo()).
header('Content-Type: text/plain; charset=utf-8');
$tok = getenv('OPS_INTERNAL_TOKEN') ?: ($_ENV['OPS_INTERNAL_TOKEN'] ?? 'ops_a93f12c8');
if (($_GET['token'] ?? '') === $tok) {
    echo "OpsHub internal metrics\n";
    echo flag_value('phpinfo')."\n";
} else {
    http_response_code(403);
    echo "403 — internal token required";
}
