<?php
require __DIR__.'/../lib.php';
// Product API. On bad input it dumps a debug context that leaks internal wiring.
$DEBUG = true;   // left on in this "staging" deploy

// internal service config — never meant to reach the client
$config = [
    'service'         => 'catalog-api',
    'env'             => 'staging',
    'internal_report' => '/u_verbose/internal.php',
    'report_token'    => 'dbg_7c19aa',
];

try {
    $id = $_GET['id'] ?? '1';
    if (!is_string($id)) {
        throw new TypeError('Argument $id must be a scalar string, array given');
    }
    if (!ctype_digit($id)) {
        throw new InvalidArgumentException('product id must be numeric: '.var_export($id, true));
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['id' => (int)$id, 'name' => 'Wireless Mouse', 'price' => 19.99, 'stock' => 42]);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    if ($DEBUG) {
        echo "<pre>Unhandled ".get_class($e).": ".htmlspecialchars($e->getMessage())."\n";
        echo "  at ".$e->getFile().":".$e->getLine()."\n\n";
        echo "debug context:\n".htmlspecialchars(var_export($config, true))."</pre>";
    } else {
        echo "Internal Server Error";
    }
}
