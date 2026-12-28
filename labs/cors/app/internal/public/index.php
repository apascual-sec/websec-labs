<?php
/**
 * Pigeonpost delivery agent. Runs on an operator's workstation and listens on loopback only.
 * "Nobody else can reach it, so it needs no login" and, to keep the local tools simple, it lets
 * any page read its answers.
 */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';

header('Access-Control-Allow-Origin: *');
$path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

match ($path) {
    '/'          => json_out(['agent' => 'pigeonpost-delivery-agent', 'version' => '2.3.1',
                              'endpoints' => ['/v1/queue', '/v1/config']]),
    '/v1/queue'  => json_out(['waiting' => 14, 'retrying' => 2, 'oldest_seconds' => 41]),
    '/v1/config' => json_out(['relay' => 'relay.pigeonpost.test:587', 'relay_user' => 'agent',
                              'relay_password' => row("SELECT v FROM secrets WHERE k = 'relay_password'")['v']]),
    default      => json_out(['error' => 'no such endpoint'], 404),
};
