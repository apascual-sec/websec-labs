<?php
// GET /api/handle?u=<username>  ->  {"handle": "...", "available": true|false}
// Used by the sign-up form to tell you, as you type, whether a username is free.
require __DIR__ . '/../../lib/bootstrap.php';
boot(false);
header('Content-Type: application/json');

$u = $_GET['u'] ?? '';
if (!is_string($u) || $u === '') {
    http_response_code(400);
    echo json_encode(['error' => 'u is required']);
    exit;
}

$found = db('members')->query("SELECT id FROM members WHERE username = '$u'");
if ($found === false) {
    http_response_code(500);
    echo json_encode(['error' => 'lookup failed']);
    exit;
}
echo json_encode(['handle' => $u, 'available' => $found->num_rows === 0]);
