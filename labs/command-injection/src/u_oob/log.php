<?php
// Built-in OOB collector: logs any interaction it receives so the lab is fully
// self-contained (no external OAST needed). The injected command calls this endpoint.
$store = __DIR__.'/store';
@mkdir($store, 0777, true);
$line = sprintf("%s  %s  %s\n",
    date('H:i:s'),
    $_SERVER['REMOTE_ADDR'] ?? '-',
    $_SERVER['REQUEST_URI'] ?? '-');
@file_put_contents($store.'/collector.log', $line, FILE_APPEND | LOCK_EX);
header('Content-Type: text/plain');
echo "ok\n";
