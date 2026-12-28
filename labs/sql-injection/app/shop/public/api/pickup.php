<?php
// POST /api/pickup   {"sku": "TW-KC-TIDE"}  ->  {"sku": "...", "bin": "A-14", "on_hand": 32}
// Asks the warehouse system whether an item can be collected today.
require __DIR__ . '/../../lib/bootstrap.php';
boot(false);
header('Content-Type: application/json');

$body = json_decode(file_get_contents('php://input'), true);
$sku  = is_array($body) ? ($body['sku'] ?? null) : null;
if (!is_string($sku) || $sku === '') {
    http_response_code(400);
    echo json_encode(['error' => 'send JSON like {"sku": "TW-KC-TIDE"}']);
    exit;
}

$warehouse = @pg_connect('host=127.0.0.1 dbname=warehouse user=wh_api password=' . config()['wh_api']);
if ($warehouse === false) {
    http_response_code(503);
    echo json_encode(['error' => 'warehouse offline']);
    exit;
}

$result = @pg_query($warehouse, "SELECT sku, bin, on_hand FROM stock WHERE sku = '$sku'");
if ($result === false) {
    http_response_code(500);
    echo json_encode(['error' => pg_last_error($warehouse)]);
    exit;
}

$row = pg_fetch_assoc($result);
if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'unknown sku']);
    exit;
}
echo json_encode(['sku' => $row['sku'], 'bin' => $row['bin'], 'on_hand' => (int) $row['on_hand']]);
