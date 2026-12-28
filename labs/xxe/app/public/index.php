<?php
/** Paperjam front controller: pages for people, and /svc/<tool> for the request itself. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$tool   = substr($path, 1);

if ($method === 'POST' && preg_match('#^/svc/([a-z]+)$#', $path, $found) && isset(TOOLS[$found[1]])) {
    forward(TOOLS[$found[1]][0]);
}
match (true) {
    $method === 'GET' && $path === '/'       => render('home', [], 'Paperjam · the print shop back office'),
    $method === 'GET' && $path === '/about'  => render('about', [], 'About this system · Paperjam'),
    $method === 'GET' && isset(TOOLS[$tool]) => render('tool', ['id' => $tool, 'tool' => TOOLS[$tool]], TOOLS[$tool][1] . ' · Paperjam'),
    default                                  => (function (): never {
        http_response_code(404);
        render('missing', [], 'Not found · Paperjam');
    })(),
};
