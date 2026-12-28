<?php
/**
 * Sawhorse: shared plumbing. The database, the passes that remember which rooms a visitor
 * has got into, output helpers and the page frame. Output is encoded everywhere: the bugs of
 * this lab are in what each room hands to MongoDB, not in what it prints.
 */
declare(strict_types=1);

use MongoDB\BSON\ObjectId;
use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Command;
use MongoDB\Driver\Manager;
use MongoDB\Driver\Query;

const TYPE_MAP = ['root' => 'array', 'document' => 'array', 'array' => 'array'];

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

/** What the start-up script wrote for the app: the flags and a few secrets of its own. */
function app(string $group, string $name): string
{
    static $settings = null;
    $settings ??= require '/etc/websec/app.php';
    return (string) ($settings[$group][$name] ?? '');
}

function flag(string $room): string
{
    return app('flags', $room);
}

// ---- MongoDB -------------------------------------------------------------------------------
// Every room has a database of its own (sh_desk, sh_shelf...), so a room that is talked into
// reading more than it should only ever reads its own shelves.

function mongo(): Manager
{
    static $manager = null;
    return $manager ??= new Manager('mongodb://127.0.0.1:27017/?serverSelectionTimeoutMS=3000&connectTimeoutMS=3000');
}

/** Every document that matches, as arrays. $namespace is "database.collection". */
function find(string $namespace, array|object $filter, array $options = []): array
{
    $cursor = mongo()->executeQuery($namespace, new Query($filter, $options + ['maxTimeMS' => 4000]));
    $cursor->setTypeMap(TYPE_MAP);
    return $cursor->toArray();
}

function find_one(string $namespace, array|object $filter, array $options = []): ?array
{
    return find($namespace, $filter, ['limit' => 1] + $options)[0] ?? null;
}

function insert_one(string $namespace, array $document): ObjectId
{
    $bulk = new BulkWrite();
    $id   = $bulk->insert($document);
    mongo()->executeBulkWrite($namespace, $bulk);
    return $id;
}

/** Changes the first document that matches. Returns how many documents it found. */
function update_one(string $namespace, array $filter, array|object $update): int
{
    $bulk = new BulkWrite();
    $bulk->update($filter, $update, ['multi' => false, 'upsert' => false]);
    return (int) mongo()->executeBulkWrite($namespace, $bulk)->getMatchedCount();
}

function aggregate(string $database, string $collection, array $pipeline): array
{
    $cursor = mongo()->executeCommand($database, new Command([
        'aggregate' => $collection,
        'pipeline'  => $pipeline,
        'cursor'    => new stdClass(),
        'maxTimeMS' => 4000,
    ]));
    $cursor->setTypeMap(TYPE_MAP);
    return $cursor->toArray();
}

/** What the database said when it refused something, in one line. */
function db_message(Throwable $problem): string
{
    return mb_substr(trim((string) preg_replace('/\s+/', ' ', $problem->getMessage())), 0, 900);
}

// ---- passes ---------------------------------------------------------------------------------
// A pass is a signed cookie that says "this browser got into that room". One cookie per room.

function pass_give(string $room, array $data): void
{
    $payload = rtrim(strtr(base64_encode((string) json_encode($data + ['at' => time()])), '+/', '-_'), '=');
    $seal    = hash_hmac('sha256', $room . '|' . $payload, app('secrets', 'cookie_key'));
    setcookie('sh_' . $room, $payload . '.' . $seal, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    $_COOKIE['sh_' . $room] = $payload . '.' . $seal;
}

function pass(string $room): ?array
{
    $cookie = $_COOKIE['sh_' . $room] ?? '';
    if (!is_string($cookie) || !str_contains($cookie, '.')) {
        return null;
    }
    [$payload, $seal] = explode('.', $cookie, 2);
    if (!hash_equals(hash_hmac('sha256', $room . '|' . $payload, app('secrets', 'cookie_key')), $seal)) {
        return null;
    }
    $data = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);
    return is_array($data) && ($data['at'] ?? 0) > time() - 14400 ? $data : null;
}

function pass_drop(string $room): void
{
    setcookie('sh_' . $room, '', ['path' => '/', 'expires' => 1]);
    unset($_COOKIE['sh_' . $room]);
}

// ---- input and output -----------------------------------------------------------------------

function h(null|string|int|float $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Any stored value as text for a page: text and numbers as they are, anything else as JSON. */
function show(mixed $value): string
{
    return is_scalar($value) || $value === null ? (string) $value : (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/** A form field as text, or '' when it is missing or is not text. */
function text(string $name, int $max = 200, ?array $from = null): string
{
    $value = ($from ?? $_POST)[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    exit;
}

/** The body of the request exactly as it was sent. The /api endpoints only read JSON. */
function json_text(): string
{
    if (!str_contains(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'json')) {
        json_out(['ok' => false, 'error' => 'This endpoint reads JSON. Send it with Content-Type: application/json.'], 415);
    }
    $text = (string) file_get_contents('php://input');
    if (strlen($text) > 20000) {
        json_out(['ok' => false, 'error' => 'That is too long.'], 413);
    }
    return $text;
}

/**
 * The JSON object a request carries. Objects stay objects and lists stay lists, so what
 * reaches the database has the shape the sender gave it.
 */
function json_in(?string $text = null): object
{
    $body = json_decode($text ?? json_text());
    if (!is_object($body)) {
        json_out(['ok' => false, 'error' => 'Send one JSON object.'], 400);
    }
    return $body;
}

// ---- the page frame -------------------------------------------------------------------------
const ROOMS = [
    '/catalogue'  => 'Catalogue',
    '/ledger'     => 'Loans ledger',
    '/desk'       => 'Front desk',
    '/keys'       => 'Key cabinet',
    '/workshop'   => 'Workshop door',
    '/kiosk'      => 'Returns kiosk',
    '/treasurer'  => 'Treasurer',
    '/card'       => 'Membership card',
    '/stock'      => 'Stock search',
    '/reports'    => 'Reports',
    '/newsletter' => 'Newsletter',
    '/committee'  => 'Committee room',
];

/** Prints a whole page: the frame around whatever $body prints. */
function page(string $title, callable $body, int $status = 200): never
{
    http_response_code($status);
    $path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Sawhorse</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
<script src="/assets/app.js" defer></script>
</head>
<body>
<header class="top">
  <div class="top-in">
    <a class="brand" href="/"><svg viewBox="0 0 48 40" aria-hidden="true"><path d="M3 9h42v6H3z"/><path d="M10 15 4 37h5l5-18zm28 0 6 22h-5l-5-18zM14 15l-2 7h24l-2-7z" opacity=".78"/></svg><span>Sawhorse</span></a>
    <p class="strap">The tool library on Mill Lane · borrow it, mend it, bring it back</p>
    <a class="about" href="/about">How this site works</a>
  </div>
  <nav class="tags" aria-label="Rooms">
    <?php foreach (ROOMS as $href => $label): ?>
    <a href="<?= $href ?>"<?= str_starts_with($path, $href) ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Sawhorse · 3 Mill Lane, behind the old dye works · Tuesday and Thursday evenings, Saturday mornings</span>
  <span>Run by its members. Records kept in MongoDB.</span>
</footer>
</body>
</html>
<?php
    exit;
}

function not_found(): never
{
    page('Not found', function () { ?>
<section class="sheet narrow">
  <p class="eyebrow">404</p>
  <h1>Nothing on this shelf</h1>
  <p>That page does not exist. The <a href="/">front of the shop</a> lists every room.</p>
</section>
<?php }, 404);
}
