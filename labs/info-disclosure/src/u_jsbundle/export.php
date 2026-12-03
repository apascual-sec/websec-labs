<?php
require __DIR__.'/../lib.php';
// Admin-only export endpoint referenced in the JS bundle but never linked in the UI.
$key = $_SERVER['HTTP_X_API_KEY'] ?? '';
header('Content-Type: application/json; charset=utf-8');
if ($key === 'tf_live_8f2a4c90d1' && ($_GET['admin'] ?? '') === '1') {
    echo json_encode(['status' => 'ok', 'export' => flag_value('jsbundle')]);
} else {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden', 'hint' => 'requires header x-api-key and admin=1']);
}
