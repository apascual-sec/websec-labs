<?php
/** Dogear front controller. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/features.php';

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$tool   = substr($path, 1);

match (true) {
    $method === 'GET' && $path === '/'                  => page_home(),
    $method === 'GET' && $path === '/img'               => get_img(),
    $method === 'GET' && $path === '/out'               => get_out(),
    $method === 'GET' && $path === '/health'            => get_health(),
    $method === 'GET' && isset(TOOLS[$tool])            => tool($tool),
    $method === 'POST' && isset(TOOLS[$tool])           => ('post_' . $tool)(),
    default                                             => (function (): never {
        http_response_code(404);
        render('missing', [], 'Not found · Dogear');
    })(),
};
