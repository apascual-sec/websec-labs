<?php
/**
 * The Reader: Late Edition for subscribers who read on a tablet. A page that is all script,
 * and a small API behind it. Nobody signs in with a cookie here: the application keeps the
 * reader's pass and sends it with every request, in a header.
 */
declare(strict_types=1);

const READER_DB = '/var/lib/labapp/reader.db';

function db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . READER_DB);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA busy_timeout = 4000');
    }
    return $db;
}

function answer(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
    exit;
}

function holder(): array
{
    $pass      = (string) ($_SERVER['HTTP_X_READER_PASS'] ?? '');
    $statement = db()->prepare('SELECT * FROM passes WHERE token = ?');
    $statement->execute([$pass]);
    $holder = $pass !== '' ? $statement->fetch() : false;
    if ($holder === false) {
        answer(['error' => 'Send your pass in the X-Reader-Pass header.'], 401);
    }
    return $holder;
}

function issues(): array
{
    return [
        ['id' => '2026-52', 'title' => 'The dredger, at last', 'date' => 'Thursday 24 December', 'pages' => ['Dredging starts Monday, a month late', 'Raffle sells out before anybody finds the drum', 'Ossendale timetable changes again from the 12th']],
        ['id' => '2026-51', 'title' => 'A seal on the slipway', 'date' => 'Thursday 17 December', 'pages' => ['Seal pup on the slipway holds up the Friday boat', 'Mill bridge to close for three nights', 'School play needs a horse, front half only']],
        ['id' => '2026-50', 'title' => 'The chip shop is back', 'date' => 'Thursday 10 December', 'pages' => ['Chip shop wins back its licence, and its queue', 'Society votes down the scarecrow ban', 'Open day moves indoors, which is to say into the lighthouse']],
    ];
}

$path   = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$method = $_SERVER['REQUEST_METHOD'];

if ($path === '/' || $path === '/read') {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: private, no-store');
    echo <<<'HTML'
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>The Reader · Late Edition</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/reader.css">
</head>
<body>
<header><a class="title" href="/">Late Edition <span>The Reader</span></a><span id="who"></span></header>
<main id="app"><p class="small">Opening the paper…</p></main>
<script src="/assets/reader.js"></script>
</body>
</html>
HTML;
    exit;
}

if ($path === '/api/pass' && $method === 'POST') {
    $sent = json_decode((string) file_get_contents('php://input'), true);
    $name = is_array($sent) && is_string($sent['name'] ?? null) ? substr(trim($sent['name']), 0, 40) : '';
    if ($name === '') {
        answer(['error' => 'A pass needs a name.'], 400);
    }
    $token = bin2hex(random_bytes(20));
    db()->prepare('INSERT INTO passes (token, number, name, letterbox, created) VALUES (?, ?, ?, ?, ?)')
        ->execute([$token, 'RP-' . random_int(10000, 99999), $name, 'LB-' . bin2hex(random_bytes(4)), time()]);
    answer(['pass' => $token, 'name' => $name], 201);
}

if ($path === '/api/issues') {
    holder();
    answer(array_map(fn (array $issue): array => ['id' => $issue['id'], 'title' => $issue['title'], 'date' => $issue['date']], issues()));
}

if (str_starts_with($path, '/api/issues/')) {
    holder();
    foreach (issues() as $issue) {
        if ($issue['id'] === substr($path, 12)) {
            answer($issue);
        }
    }
    answer(['error' => 'There is no such issue.'], 404);
}

// /api/me is the holder of the pass. /api/me/name, /api/me/number and so on give one field
// of it; a field we do not have gives the whole thing, which is what older versions of the
// application expect.
if ($path === '/api/me' || str_starts_with($path, '/api/me/')) {
    $holder = holder();
    $me     = ['name' => $holder['name'], 'number' => $holder['number'], 'letterbox' => $holder['letterbox'], 'since' => date('j F Y', (int) $holder['created'])];
    $field  = substr($path, 8);
    answer(isset($me[$field]) ? [$field => $me[$field]] : $me);
}

answer(['error' => 'The Reader has nothing at that address.'], 404);
