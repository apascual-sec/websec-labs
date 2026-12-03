<?php
require __DIR__.'/../lib.php';
// Data endpoint whose path + token are hidden inside the obfuscated widget.js.
header('Content-Type: application/json; charset=utf-8');
if (($_GET['t'] ?? '') === 'wgt_9a3f12c8') {
    echo json_encode(['status' => 'ok', 'data' => flag_value('obfuscated')]);
} else {
    http_response_code(403);
    echo json_encode(['error' => 'invalid token']);
}
