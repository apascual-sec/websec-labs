<?php
/**
 * Dogear's internal services, the ones a visitor is never meant to reach. One small process per
 * service, each on its own loopback port, run by a user the web application cannot read.
 * INTRA_ROLE says which service this process is.
 *
 * Every service checks which Dogear component is calling (X-Dogear-Component) and only answers
 * the one it was built for.
 */
declare(strict_types=1);

$role  = (string) getenv('INTRA_ROLE');
$flags = json_decode((string) file_get_contents('/etc/dogear-intra/flags.json'), true) ?: [];
$path  = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$who   = $_SERVER['HTTP_X_DOGEAR_COMPONENT'] ?? '';

function out(string $body, string $type = 'text/plain; charset=utf-8', int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: ' . $type);
    echo $body;
    exit;
}

function only(string $component, string $who): void
{
    if ($who !== $component) {
        out("403 this service only answers the '$component' component\n", 'text/plain; charset=utf-8', 403);
    }
}

switch ($role) {
    case 'wiki':
        only('preview', $who);
        out("<!doctype html><title>Dogear staff wiki</title><h1>Dogear staff wiki</h1>"
          . "<h2>Runbook: locked out of the admin</h2><p>Use the break-glass code below. Rotate it afterwards.</p>"
          . "<p>Break-glass code: <code>{$flags['preview']}</code></p>"
          . "<h2>Other pages</h2><ul><li>On-call rota</li><li>How to restart the feed worker</li></ul>", 'text/html; charset=utf-8');

    case 'render':
        only('reader', $who);
        out("<!doctype html><title>Render farm</title><h1>Render farm control</h1>"
          . "<p>3 workers idle, 0 jobs queued.</p><p>Worker enrolment key: {$flags['reader']}</p>", 'text/html; charset=utf-8');

    case 'pictures':
        only('avatar', $who);
        out(json_encode(['service' => 'picture-store', 'buckets' => ['faces', 'covers'], 'upload_secret' => $flags['avatar']], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", 'application/json');

    case 'feedworker':
        only('feeds', $who);
        out("feed-worker 1.9\nfeeds: 4112\nlast run: 41 s ago\nscheduler token: {$flags['feeds']}\n");

    case 'hooks':
        // The hook sender delivers test events for the web application and signs them with Dogear's own token.
        only('hooks', $who);
        $url = (string) ($_POST['url'] ?? '');
        if ($path !== '/send' || !preg_match('#^https?://#i', $url)) {
            out(json_encode(['error' => 'POST /send with url']), 'application/json', 400);
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_POST => true,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_POSTFIELDS => json_encode(['event' => 'link.saved', 'test' => true, 'title' => 'A test link', 'url' => 'https://example.com/']),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'User-Agent: Dogear-Hooks/1.2', 'Authorization: Bearer ' . $flags['hooks']],
        ]);
        $sent   = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        out(json_encode(['delivered' => $sent !== false && $status > 0, 'status' => $status]), 'application/json');

    case 'deploy':
        only('partners', $who);
        $store = '/var/lib/dogear-intra/tokens.json';
        $known = json_decode((string) @file_get_contents($store), true) ?: [];
        $known = array_filter($known, fn(int $expires): bool => $expires > time());
        if ($path === '/') {
            out(json_encode(['service' => 'deploy-api', 'endpoints' => ['/v1/token', '/v1/backup/latest?token=<token>'],
                             'note' => 'tokens last 60 seconds'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", 'application/json');
        }
        if ($path === '/v1/token') {
            $token         = bin2hex(random_bytes(12));
            $known[$token] = time() + 60;
            file_put_contents($store, json_encode($known));
            out(json_encode(['token' => $token, 'expires_in' => 60]) . "\n", 'application/json');
        }
        if ($path === '/v1/backup/latest') {
            if (!isset($known[(string) ($_GET['token'] ?? '')])) {
                out(json_encode(['error' => 'missing or expired token: GET /v1/token first']) . "\n", 'application/json', 401);
            }
            out(json_encode(['backup' => 'dogear-2026-12-27.tar.zst', 'bucket' => 's3://dogear-backups', 'decryption_key' => $flags['partners']], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", 'application/json');
        }
        out(json_encode(['error' => 'no such endpoint']) . "\n", 'application/json', 404);

    case 'metadata':
        // The cloud provider's instance metadata service, version 1: no token, no questions.
        only('imageproxy', $who);
        $role = 'dogear-imageproxy';
        $tree = [
            '/latest'                                             => "dynamic\nmeta-data\nuser-data\n",
            '/latest/meta-data'                                   => "ami-id\nhostname\niam/\ninstance-id\nlocal-ipv4\nplacement/\n",
            '/latest/meta-data/hostname'                          => "ip-10-0-3-17.eu-west-3.compute.internal\n",
            '/latest/meta-data/instance-id'                       => "i-0d3adc0de5a1ad000\n",
            '/latest/meta-data/local-ipv4'                        => "10.0.3.17\n",
            '/latest/meta-data/ami-id'                            => "ami-0a1b2c3d4e5f60789\n",
            '/latest/meta-data/iam'                               => "info\nsecurity-credentials/\n",
            '/latest/meta-data/iam/security-credentials'          => "$role\n",
            "/latest/meta-data/iam/security-credentials/$role"    => json_encode([
                'Code' => 'Success', 'Type' => 'AWS-HMAC', 'AccessKeyId' => 'ASIADOGEAR7EXAMPLE44',
                'SecretAccessKey' => $flags['imageproxy'], 'Token' => 'IQoJb3JpZ2luX2VjE...', 'Expiration' => '2026-12-28T14:00:00Z',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
        ];
        isset($tree[$path]) ? out($tree[$path]) : out("404 - Not Found\n", 'text/plain; charset=utf-8', 404);

    default:
        out("unknown service\n", 'text/plain; charset=utf-8', 500);
}
