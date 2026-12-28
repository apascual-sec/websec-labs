<?php
/**
 * Pawprint: shared plumbing. Database, the session, output helpers and the page frame.
 * Queries are prepared and output is encoded everywhere. The bugs of this lab are about whose
 * record a request is allowed to name, not about what the request contains.
 */
declare(strict_types=1);

const DB_FILE = '/var/lib/labapp/app.db';

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

function db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . DB_FILE);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA busy_timeout = 4000');
    }
    return $db;
}

function q(string $sql, array $args = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement;
}

function row(string $sql, array $args = []): ?array
{
    return q($sql, $args)->fetch() ?: null;
}

function rows(string $sql, array $args = []): array
{
    return q($sql, $args)->fetchAll();
}

function h(null|string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(string $name, int $max = 200, ?array $from = null): string
{
    $value = ($from ?? $_POST)[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function euros(int $cents): string
{
    return '€' . number_format($cents / 100, 2);
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

// ---- the session --------------------------------------------------------------------------
function sign_in(int $clientId): void
{
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO sessions (token, client_id, created) VALUES (?, ?, ?)', [$token, $clientId, time()]);
    setcookie('pp_session', $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function sign_out(): void
{
    $token = $_COOKIE['pp_session'] ?? '';
    if (is_string($token) && $token !== '') {
        q('DELETE FROM sessions WHERE token = ?', [$token]);
    }
    setcookie('pp_session', '', ['path' => '/', 'expires' => 1]);
    setcookie('pp_pet', '', ['path' => '/', 'expires' => 1]);
}

function me(): ?array
{
    static $me = false;
    if ($me === false) {
        $token = $_COOKIE['pp_session'] ?? '';
        $me    = is_string($token) && preg_match('/^[0-9a-f]{32}$/', $token)
            ? row('SELECT c.* FROM sessions s JOIN clients c ON c.id = s.client_id WHERE s.token = ? AND s.created > ?', [$token, time() - 14400])
            : null;
    }
    return $me;
}

/** Pages are for people who have signed in. */
function need(): array
{
    return me() ?? redirect('/account/login');
}

// ---- the page frame -----------------------------------------------------------------------
const NAV = [
    '/home'          => 'Home',
    '/invoices'      => 'Invoices',
    '/certificates'  => 'Certificates',
    '/results'       => 'Lab results',
    '/prescriptions' => 'Prescriptions',
    '/visits'        => 'Visits',
    '/statement'     => 'Statement',
    '/card'          => 'Card',
    '/billing'       => 'Billing',
];

/** Prints a whole page: the frame around whatever $body prints. */
function page(string $title, callable $body, int $status = 200): never
{
    http_response_code($status);
    $me   = me();
    $path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Pawprint</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
<script src="/assets/app.js" defer></script>
</head>
<body>
<header class="top">
  <a class="brand" href="<?= $me ? '/home' : '/' ?>"><svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="11" cy="14" r="4.2"/><circle cx="20" cy="9.5" r="4.2"/><circle cx="29" cy="14" r="4.2"/><path d="M20 18c-6 0-11 5.2-11 10 0 3.4 2.6 5 5.4 5 2.2 0 3.6-1 5.6-1s3.4 1 5.6 1c2.8 0 5.4-1.600 5.400-5 0-4.800-5-10-11-10z"/></svg><span>Pawprint</span></a>
  <p class="strap">Harbour Lane Veterinary Clinic · client portal</p>
  <?php if ($me): ?>
  <form class="who" method="post" action="/account/logout">
    <span><?= h($me['name']) ?> · client no. <?= (int) $me['id'] ?></span>
    <button class="link">Sign out</button>
  </form>
  <?php else: ?>
  <p class="who"><a href="/account/login">Sign in</a> <a class="pill" href="/account/register">Register</a></p>
  <?php endif; ?>
</header>
<?php if ($me): ?>
<nav class="tabs">
  <?php foreach (NAV as $href => $label): ?>
  <a href="<?= $href ?>"<?= str_starts_with($path, $href) ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Pawprint · Harbour Lane Veterinary Clinic, 14 Harbour Lane · open 8 to 8, emergencies all night</span>
  <span><a href="/developers">For developers</a></span>
</footer>
</body>
</html>
<?php
    exit;
}

/** A refusal with the look of the site. 403: it exists and it is not yours. 404: there is no such thing. */
function refuse(int $status, string $message): never
{
    page($status === 404 ? 'Not found' : 'Not yours', function () use ($status, $message) { ?>
<section class="sheet narrow refusal">
  <p class="eyebrow"><?= $status ?></p>
  <h1><?= $status === 404 ? 'Nothing here' : 'That is not yours to see' ?></h1>
  <p><?= h($message) ?></p>
  <p><a class="button" href="/home">Back to your pets</a></p>
</section>
<?php }, $status);
}

function not_found(): never
{
    refuse(404, 'That page does not exist.');
}

/** JSON for the API. */
function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    exit;
}

function uuid4(): string
{
    $bytes    = random_bytes(16);
    $bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
    $bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

/**
 * Everything a new client starts with, so that there is one of each thing to look at:
 * a pet, an invoice, a certificate, a lab result, a prescription, a visit, a card and a
 * billing profile. Returns the client's number.
 */
function open_account(string $username, string $password, string $name, string $petName, string $species): int
{
    $db = db();
    $db->beginTransaction();
    q('INSERT INTO clients (username, password, name, email, card, joined) VALUES (?, ?, ?, ?, ?, ?)',
      [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 5]), $name, $username . '@example.test', uuid4(), date('Y')]);
    $client = (int) $db->lastInsertId();

    q('INSERT INTO pets (client_id, name, species, breed, born, chip, notes) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$client, $petName, $species, 'Mixed', (string) ((int) date('Y') - 3), '9851' . random_int(10000000, 99999999),
       'New patient. Friendly at the door, less so on the scales.']);
    $pet = (int) $db->lastInsertId();
    q('INSERT INTO care_plans (pet_id, plan) VALUES (?, ?)', [$pet, 'Nothing booked for today. Next check-up due in six months.']);

    q('INSERT INTO invoices (client_id, pet_id, issued, label, cents, note) VALUES (?, ?, ?, ?, ?, ?)',
      [$client, $pet, date('Y-m-d'), 'New patient consultation', 4200, 'Welcome to the clinic. Paid at the desk.']);
    $last   = row("SELECT MAX(CAST(substr(number, 9) AS INTEGER)) AS n FROM certificates");
    $number = sprintf('PP-%s-%04d', date('Y'), (int) $last['n'] + 1);
    q('INSERT INTO certificates (number, client_id, pet_id, vaccine, given, remarks) VALUES (?, ?, ?, ?, ?, ?)',
      [$number, $client, $pet, 'Annual booster', date('Y-m-d'), 'No reaction observed.']);
    q('INSERT INTO results (client_id, pet_id, test, taken, summary) VALUES (?, ?, ?, ?, ?)',
      [$client, $pet, 'Routine blood panel', date('Y-m-d'), 'All values within the normal range.']);
    q('UPDATE results SET ref = ? WHERE id = ?', [md5((string) $db->lastInsertId()), $db->lastInsertId()]);
    q('INSERT INTO prescriptions (client_id, pet_id, drug, dose, issued, pharmacy_note) VALUES (?, ?, ?, ?, ?, ?)',
      [$client, $pet, 'Flea and tick drops', 'One pipette a month', date('Y-m-d'), 'Over the counter. No code needed.']);
    q('INSERT INTO visits (client_id, pet_id, day, vet, reason, notes) VALUES (?, ?, ?, ?, ?, ?)',
      [$client, $pet, date('Y-m-d'), 'Dr. Amara Whitlock', 'First visit', 'Weighed, chipped and thoroughly fussed over.']);
    q('INSERT INTO cards (card, tier, points, pickup_code) VALUES ((SELECT card FROM clients WHERE id = ?), ?, ?, ?)',
      [$client, 'Kitten', 40, 'Nothing to collect yet.']);
    q('INSERT INTO statements (client_id, memo) VALUES (?, ?)', [$client, 'Pays at the desk.']);
    q('INSERT INTO billing_profiles (client_id, company, address, vat, po_code) VALUES (?, ?, ?, ?, ?)',
      [$client, $name, 'Address on file', '', '']);
    q('UPDATE clients SET billing_profile_id = ? WHERE id = ?', [(int) $db->lastInsertId(), $client]);
    $db->commit();
    return $client;
}
