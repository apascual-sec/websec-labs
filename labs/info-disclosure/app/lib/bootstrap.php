<?php
/**
 * Slipway: berths, tides and harbour dues for a small marina. This file holds what every
 * page shares: the settings, a few helpers and the look of the site.
 */
declare(strict_types=1);

function app(string $group, string $name): string
{
    static $settings = null;
    $settings ??= require '/etc/websec/app.php';
    return (string) ($settings[$group][$name] ?? '');
}

function h(null|string|int|float $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

const BERTHS = [
    ['A1', 'Pontoon A', 12.0, 'Kittiwake', 'taken'],
    ['A2', 'Pontoon A', 12.0, '', 'free from 3 January'],
    ['A7', 'Pontoon A', 9.5, 'Second Wind', 'taken'],
    ['B3', 'Pontoon B', 8.0, '', 'free'],
    ['B4', 'Pontoon B', 8.0, 'Limpet', 'taken'],
    ['C1', 'Swinging mooring', 10.0, '', 'free'],
    ['C5', 'Swinging mooring', 14.0, 'Morwenna', 'taken'],
];

// What the public needs to know about the crew, and what the harbour office keeps about them.
function crew(): array
{
    return [
        ['id' => 'hm-014', 'name' => 'Nia Penhale', 'role' => 'Harbour master', 'on_duty' => true, 'email' => 'nia@slipway.example', 'phone' => '01632 960014',
         'api_token' => app('keys', 'crew_token'), 'scopes' => ['office:ledger'], 'links' => ['ledger' => '/api/v1/office/ledger'], 'notes' => 'Signs off the dues ledger on Fridays.'],
        ['id' => 'bm-022', 'name' => 'Jory Tregear', 'role' => 'Berthing master', 'on_duty' => true, 'email' => 'jory@slipway.example', 'phone' => '01632 960022',
         'api_token' => null, 'scopes' => [], 'links' => [], 'notes' => 'Ask Jory about visitor berths.'],
        ['id' => 'ld-031', 'name' => 'Tamsin Rowe', 'role' => 'Launch driver', 'on_duty' => false, 'email' => 'tamsin@slipway.example', 'phone' => '01632 960031',
         'api_token' => null, 'scopes' => [], 'links' => [], 'notes' => 'Water taxi, April to October.'],
        ['id' => 'yd-040', 'name' => 'Denzil Carne', 'role' => 'Yard hand', 'on_duty' => false, 'email' => 'denzil@slipway.example', 'phone' => '01632 960040',
         'api_token' => null, 'scopes' => [], 'links' => [], 'notes' => 'Crane and winter storage.'],
    ];
}

/** Sends a whole page. $body is HTML. */
function page(string $title, string $body, int $status = 200, string $scripts = ''): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>', h($title), ' · Slipway</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="brand" href="/"><svg viewBox="0 0 40 40" aria-hidden="true"><path d="M20 4v22M20 6l12 16H20zM20 10L10 22h10z"/><path class="sea" d="M3 31c4 0 4 3 8.5 3s4.500-3 8.500-3 4 3 8.500 3 4.500-3 8.500-3"/></svg><span>Slipway<small>Porthkerris harbour · berths, tides, dues</small></span></a>
  <nav><a href="/berths">Berths</a><a href="/tides">Tides</a><a href="/crew">Crew</a><a href="/status">Status</a></nav>
</header>
<main>
', $body, '
</main>
<footer class="foot">
  <span>Slipway · Porthkerris Harbour Commissioners</span>
  <span><a href="/office">Harbour office</a> · <a href="/status">Status</a> · VHF channel 12</span>
</footer>
', $scripts, '
</body>
</html>
';
    exit;
}

function not_found(): never
{
    page('Not found', '<section class="sheet"><p class="kicker">404</p><h1>Nothing moored here</h1><p><a href="/">Back to the harbour</a>.</p></section>', 404);
}

/** Every answer of the API carries the link to its own debug profile. Somebody left that switched on. */
function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Debug-Token: ' . app('keys', 'profiler'));
    header('X-Debug-Token-Link: /_profiler/' . app('keys', 'profiler'));
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
    exit;
}

function text_out(string $text, string $type = 'text/plain; charset=utf-8', int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: ' . $type);
    echo $text;
    exit;
}
