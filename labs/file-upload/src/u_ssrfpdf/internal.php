<?php
// Internal billing endpoint — only reachable from the server itself (loopback).
// The PDF renderer runs on the box, so it CAN reach this; an outside visitor cannot.
require __DIR__.'/../lib.php';
$ra = $_SERVER['REMOTE_ADDR'] ?? '';
if ($ra === '127.0.0.1' || $ra === '::1') {
    header('Content-Type: text/html; charset=utf-8');
    $flag = htmlspecialchars(flag_value('ssrfpdf'));
    echo "<!doctype html><meta charset=utf-8><body style='font-family:monospace;font-size:20px;padding:10px'>";
    echo "<b>INTERNAL BILLING SERVICE</b><br>region: eu-west-1<br>billing_token: $flag</body>";
} else {
    http_response_code(403);
    echo "403 — internal endpoint, localhost only (you are $ra)";
}
