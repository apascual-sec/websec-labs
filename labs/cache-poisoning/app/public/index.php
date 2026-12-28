<?php
/**
 * Late Edition, the newsroom's front controller: one address, one function.
 */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/pages.php';
require __DIR__ . '/../lib/puzzle.php';

// The address exactly as it was asked for. Nothing is decoded: no page of the paper needs it.
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];

// Some of our correspondents file through proxies that only let GET and POST through, and
// say which method they meant in a header.
$method = $_SERVER['REQUEST_METHOD'];
if (isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
    $method = strtoupper(substr((string) $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'], 0, 10));
}
if ($method === 'HEAD') {
    $method = 'GET';
}

/** Runs the handler if the method is one the address answers to. */
$on = function (array $handlers) use ($method): never {
    if (!isset($handlers[$method])) {
        not_allowed($method, implode(', ', array_keys($handlers)));
    }
    $handlers[$method]();
};

if ($path === '/') {
    $on(['GET' => 'front']);
}
if (str_starts_with($path, '/story/')) {
    $on(['GET' => fn () => story(substr($path, 7))]);
}
if (str_starts_with($path, '/section/')) {
    $on(['GET' => fn () => section(substr($path, 9))]);
}
if ($path === '/weather') {
    $on(['GET' => 'weather']);
}
if ($path === '/weather/edition') {
    $on(['POST' => 'weather_edition']);
}
if ($path === '/tides') {
    $on(['GET' => 'tides_page']);
}
if ($path === '/js/tides.js') {
    $on(['GET' => 'tides_script']);
}
if ($path === '/letters') {
    $on(['GET' => 'letters', 'POST' => 'letters_post']);
}
if ($path === '/puzzle' || str_starts_with($path, '/puzzle/')) {
    $on(['GET' => fn () => puzzle($path)]);
}
if ($path === '/classifieds') {
    $on(['GET' => 'classifieds_page']);
}
if ($path === '/status') {
    $on(['GET' => 'status_page']);
}
if ($path === '/proofs/today') {
    $on(['GET' => 'proofs']);
}
if ($path === '/join') {
    $on(['GET' => 'join_page', 'POST' => 'join_page']);
}
if ($path === '/sign-in') {
    $on(['GET' => 'sign_in_page', 'POST' => 'sign_in_page']);
}
if ($path === '/sign-out') {
    $on(['POST' => 'sign_out']);
}
if ($path === '/account' || str_starts_with($path, '/account/')) {
    $on(['GET' => 'account']);
}
if ($path === '/members/card') {
    $on(['GET' => 'card']);
}
if ($path === '/newsroom/sign-in') {
    $on(['GET' => 'newsroom_sign_in', 'POST' => 'newsroom_sign_in']);
}
if ($path === '/newsroom/desk' || str_starts_with($path, '/newsroom/desk/')) {
    $on(['GET' => fn () => desk(substr($path, 15))]);
}
if ($path === '/visit') {
    $on(['GET' => 'door']);
}
if ($path === '/colophon') {
    $on(['GET' => 'colophon']);
}
if ($path === '/robots.txt') {
    $on(['GET' => 'robots']);
}
not_found();
