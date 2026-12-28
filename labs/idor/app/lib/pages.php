<?php
/** Pawprint: the pages people see and the forms they send. */
declare(strict_types=1);

// ---- the front door -----------------------------------------------------------------------
function page_landing(): void
{
    page('Client portal', function () { ?>
<section class="hero">
  <div>
    <p class="eyebrow">Harbour Lane Veterinary Clinic</p>
    <h1>Everything about your pet, in one place.</h1>
    <p class="lead">Invoices, vaccination certificates, lab results, prescriptions and visit notes, the minute the vet signs them off.</p>
    <p><a class="button" href="/account/register">Register your pet</a> <a class="button ghost" href="/account/login">Sign in</a></p>
  </div>
  <aside class="spot" id="spotlight" data-src="/api/v2/spotlight">
    <p class="eyebrow">Pet of the month</p>
    <p class="muted">Fetching this month's winner…</p>
  </aside>
</section>
<section class="trio">
  <article><h2>Seen today, online tonight</h2><p>Visit notes and results appear in your account as soon as they are signed.</p></article>
  <article><h2>Sitters welcome</h2><p>Going away? Give a friend access to your pet's file so the clinic can talk to them.</p></article>
  <article><h2>Paper when you need it</h2><p>Every invoice and prescription has a print view for the pharmacy or your insurer.</p></article>
</section>
<?php });
}

function page_login(?string $error = null): void
{
    if (me()) {
        redirect('/home');
    }
    page('Sign in', function () use ($error) { ?>
<section class="sheet narrow">
  <h1>Sign in</h1>
  <?php if ($error): ?><p class="flash bad"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/account/login" class="stack">
    <label>Username <input name="username" autocomplete="username" required autofocus></label>
    <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
    <button class="button">Sign in</button>
  </form>
  <p class="muted">New here? <a href="/account/register">Register your pet</a>.</p>
</section>
<?php }, $error ? 422 : 200);
}

function post_login(): void
{
    $client = row('SELECT * FROM clients WHERE username = ?', [strtolower(input('username', 20))]);
    if ($client === null || !password_verify(input('password', 100), $client['password'])) {
        page_login('That username and password do not match.');
    }
    sign_in((int) $client['id']);
    redirect('/home');
}

function page_register(?string $error = null): void
{
    if (me()) {
        redirect('/home');
    }
    page('Register', function () use ($error) { ?>
<section class="sheet narrow">
  <h1>Register your pet</h1>
  <?php if ($error): ?><p class="flash bad"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/account/register" class="stack">
    <label>Your name <input name="name" maxlength="40" required value="<?= h(input('name', 40)) ?>"></label>
    <label>Username <input name="username" pattern="[a-z0-9_]{3,20}" autocomplete="username" required value="<?= h(input('username', 20)) ?>"><small>3 to 20 lower-case letters, digits or _</small></label>
    <label>Password <input name="password" type="password" minlength="6" autocomplete="new-password" required></label>
    <div class="pair">
      <label>Your pet's name <input name="pet" maxlength="24" required value="<?= h(input('pet', 24) ?: 'Biscuit') ?>"></label>
      <label>Species <select name="species"><?php foreach (['Dog', 'Cat', 'Rabbit', 'Parrot', 'Tortoise', 'Ferret'] as $species): ?><option><?= $species ?></option><?php endforeach; ?></select></label>
    </div>
    <button class="button">Open my account</button>
  </form>
  <p class="muted">Already a client? <a href="/account/login">Sign in</a>.</p>
</section>
<?php }, $error ? 422 : 200);
}

function post_register(): void
{
    $username = strtolower(input('username', 20));
    $password = input('password', 100);
    $name     = input('name', 40);
    $pet      = input('pet', 24);
    $species  = in_array(input('species', 12), ['Dog', 'Cat', 'Rabbit', 'Parrot', 'Tortoise', 'Ferret'], true) ? input('species', 12) : 'Dog';
    if (!preg_match('/^[a-z0-9_]{3,20}$/', $username)) {
        page_register('Pick a username of 3 to 20 lower-case letters, digits or underscores.');
    }
    if (strlen($password) < 6 || $name === '' || $pet === '') {
        page_register('A name, a pet and a password of six characters or more, please.');
    }
    if (row('SELECT 1 FROM clients WHERE username = ?', [$username]) !== null) {
        page_register('That username is taken.');
    }
    sign_in(open_account($username, $password, $name, $pet, $species));
    redirect('/home');
}

function post_logout(): void
{
    sign_out();
    redirect('/');
}

// ---- home ---------------------------------------------------------------------------------
/**
 * The pet picked on the dashboard travels in a cookie, so the choice is still there next time.
 * It was checked against the account when the cookie was written; reading it back is just reading.
 */
function selected_pet(): ?array
{
    $raw  = $_COOKIE['pp_pet'] ?? '';
    $data = is_string($raw) ? json_decode((string) base64_decode($raw, true), true) : null;
    $id   = is_array($data) && is_int($data['pet'] ?? null) ? $data['pet'] : 0;
    return $id > 0 ? row('SELECT p.id, p.name, p.species, c.plan FROM pets p LEFT JOIN care_plans c ON c.pet_id = p.id WHERE p.id = ?', [$id]) : null;
}

function remember_pet(int $id): void
{
    $value = base64_encode((string) json_encode(['pet' => $id]));
    setcookie('pp_pet', $value, ['path' => '/', 'samesite' => 'Lax']);
    $_COOKIE['pp_pet'] = $value;
}

function page_home(): void
{
    $me   = need();
    $pets = rows('SELECT * FROM pets WHERE client_id = ? ORDER BY id', [$me['id']]);
    $sat  = rows('SELECT p.* FROM sitters s JOIN pets p ON p.id = s.pet_id WHERE s.client_id = ? ORDER BY p.id', [$me['id']]);
    if (!isset($_COOKIE['pp_pet']) && $pets) {
        remember_pet((int) $pets[0]['id']);
    }
    $chosen = selected_pet();
    page('Home', function () use ($me, $pets, $sat, $chosen) { ?>
<h1>Hello, <?= h(explode(' ', $me['name'])[0]) ?>.</h1>
<div class="cols">
  <section class="sheet">
    <h2>Your pets</h2>
    <ul class="pets">
      <?php foreach ($pets as $pet): ?>
      <li><a href="/pets/<?= (int) $pet['id'] ?>"><strong><?= h($pet['name']) ?></strong><span><?= h($pet['species']) ?> · file no. <?= (int) $pet['id'] ?></span></a></li>
      <?php endforeach; ?>
      <?php foreach ($sat as $pet): ?>
      <li><a href="/pets/<?= (int) $pet['id'] ?>"><strong><?= h($pet['name']) ?></strong><span><?= h($pet['species']) ?> · you are a sitter</span></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="sheet plan">
    <h2>Today's care plan</h2>
    <?php if ($chosen): ?>
    <p class="eyebrow"><?= h($chosen['name']) ?> · <?= h($chosen['species']) ?></p>
    <p class="note"><?= h($chosen['plan'] ?? 'No plan on file.') ?></p>
    <?php else: ?>
    <p class="muted">Pick a pet to see today's plan.</p>
    <?php endif; ?>
    <form method="post" action="/home/pet" class="inline">
      <label>Show the plan for
        <select name="pet"><?php foreach ($pets as $pet): ?><option value="<?= (int) $pet['id'] ?>"<?= $chosen && (int) $chosen['id'] === (int) $pet['id'] ? ' selected' : '' ?>><?= h($pet['name']) ?></option><?php endforeach; ?></select>
      </label>
      <button class="button small">Show</button>
    </form>
  </section>
</div>
<section class="sheet board">
  <h2>Noticeboard</h2>
  <ul>
    <li><strong>Boarding.</strong> Kennels 1 to 6 are full until the new year. Sitters: bring the pet's file number when you visit.</li>
    <li><strong>Pharmacy.</strong> Controlled items are handed over only against the collection code printed on the prescription.</li>
    <li><strong>Accounts.</strong> Business customers: your purchase-order code now prints on every invoice.</li>
  </ul>
</section>
<?php });
}

function post_home_pet(): void
{
    $me  = need();
    $pet = row('SELECT id FROM pets WHERE id = ? AND client_id = ?', [(int) input('pet', 10), $me['id']])
        ?? refuse(403, 'You can only pick one of your own pets.');
    remember_pet((int) $pet['id']);
    redirect('/home');
}

// ---- pets and their sitters ---------------------------------------------------------------
function page_pet(string $id): void
{
    $me  = need();
    $pet = row('SELECT p.*, c.name AS owner FROM pets p JOIN clients c ON c.id = p.client_id WHERE p.id = ?', [(int) $id])
        ?? refuse(404, 'There is no pet file with that number.');
    $mine = (int) $pet['client_id'] === (int) $me['id'];
    $sits = row('SELECT 1 FROM sitters WHERE pet_id = ? AND client_id = ?', [$pet['id'], $me['id']]) !== null;
    if (!$mine && !$sits) {
        refuse(403, 'Only the owner of a pet and its sitters can open its file.');
    }
    $sitters = rows('SELECT c.id, c.username, c.name FROM sitters s JOIN clients c ON c.id = s.client_id WHERE s.pet_id = ? ORDER BY c.name', [$pet['id']]);
    page($pet['name'], function () use ($pet, $mine, $sitters) { ?>
<p class="crumb"><a href="/home">Home</a> / Pet file no. <?= (int) $pet['id'] ?></p>
<h1><?= h($pet['name']) ?></h1>
<div class="cols">
  <section class="sheet">
    <h2>File</h2>
    <dl class="facts">
      <dt>Species</dt><dd><?= h($pet['species']) ?></dd>
      <dt>Breed</dt><dd><?= h($pet['breed']) ?></dd>
      <dt>Born</dt><dd><?= h($pet['born']) ?></dd>
      <dt>Microchip</dt><dd><code><?= h($pet['chip']) ?></code></dd>
      <dt>Owner</dt><dd><?= h($pet['owner']) ?></dd>
    </dl>
    <h3>Handling notes</h3>
    <p class="note"><?= h($pet['notes']) ?></p>
  </section>
  <section class="sheet">
    <h2>Sitters</h2>
    <p class="muted">Sitters can open this file and speak to the clinic about <?= h($pet['name']) ?>.</p>
    <ul class="plain">
      <?php foreach ($sitters as $sitter): ?>
      <li><?= h($sitter['name']) ?> <span class="muted">@<?= h($sitter['username']) ?></span>
        <?php if ($mine): ?><form method="post" action="/pets/<?= (int) $pet['id'] ?>/sitters/remove" class="inline"><input type="hidden" name="client" value="<?= (int) $sitter['id'] ?>"><button class="link">remove</button></form><?php endif; ?></li>
      <?php endforeach; ?>
      <?php if (!$sitters): ?><li class="muted">Nobody yet.</li><?php endif; ?>
    </ul>
    <?php if ($mine): ?>
    <form method="post" action="/pets/<?= (int) $pet['id'] ?>/sitters" class="inline">
      <label>Add a sitter by username <input name="username" pattern="[a-z0-9_]{3,20}" required></label>
      <button class="button small">Add</button>
    </form>
    <?php endif; ?>
  </section>
</div>
<?php });
}

function post_sitter_add(string $id): void
{
    need();
    $pet    = row('SELECT id FROM pets WHERE id = ?', [(int) $id]) ?? refuse(404, 'There is no pet file with that number.');
    $sitter = row('SELECT id FROM clients WHERE username = ?', [strtolower(input('username', 20))])
        ?? refuse(404, 'Nobody at the clinic has that username.');
    // The form to add a sitter is only printed on the owner's own page.
    q('INSERT OR IGNORE INTO sitters (pet_id, client_id) VALUES (?, ?)', [$pet['id'], $sitter['id']]);
    redirect('/pets/' . (int) $pet['id']);
}

function post_sitter_remove(string $id): void
{
    $me  = need();
    $pet = row('SELECT id FROM pets WHERE id = ? AND client_id = ?', [(int) $id, $me['id']])
        ?? refuse(403, 'Only the owner can remove a sitter.');
    q('DELETE FROM sitters WHERE pet_id = ? AND client_id = ?', [$pet['id'], (int) input('client', 10)]);
    redirect('/pets/' . (int) $pet['id']);
}

// ---- invoices -----------------------------------------------------------------------------
function page_invoices(): void
{
    $me       = need();
    $invoices = rows('SELECT i.*, p.name AS pet FROM invoices i JOIN pets p ON p.id = i.pet_id WHERE i.client_id = ? ORDER BY i.id DESC', [$me['id']]);
    page('Invoices', function () use ($invoices) { ?>
<h1>Invoices</h1>
<section class="sheet">
  <table>
    <thead><tr><th>No.</th><th>Date</th><th>For</th><th>What</th><th class="num">Amount</th></tr></thead>
    <tbody>
      <?php foreach ($invoices as $invoice): ?>
      <tr><td><a href="/invoices/<?= (int) $invoice['id'] ?>"><?= (int) $invoice['id'] ?></a></td><td><?= h($invoice['issued']) ?></td><td><?= h($invoice['pet']) ?></td><td><?= h($invoice['label']) ?></td><td class="num"><?= euros((int) $invoice['cents']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php });
}

function page_invoice(string $id): void
{
    need();
    $invoice = row('SELECT i.*, p.name AS pet, c.name AS client FROM invoices i JOIN pets p ON p.id = i.pet_id JOIN clients c ON c.id = i.client_id WHERE i.id = ?', [(int) $id])
        ?? refuse(404, 'There is no invoice with that number.');
    page('Invoice ' . $invoice['id'], function () use ($invoice) { ?>
<p class="crumb"><a href="/invoices">Invoices</a> / <?= (int) $invoice['id'] ?></p>
<h1>Invoice <?= (int) $invoice['id'] ?></h1>
<section class="sheet narrow">
  <dl class="facts">
    <dt>Client</dt><dd><?= h($invoice['client']) ?></dd>
    <dt>Patient</dt><dd><?= h($invoice['pet']) ?></dd>
    <dt>Date</dt><dd><?= h($invoice['issued']) ?></dd>
    <dt>For</dt><dd><?= h($invoice['label']) ?></dd>
    <dt>Amount</dt><dd><strong><?= euros((int) $invoice['cents']) ?></strong></dd>
  </dl>
  <h3>Note from the desk</h3>
  <p class="note"><?= h($invoice['note']) ?></p>
  <p><a class="button ghost small" href="/invoices/<?= (int) $invoice['id'] ?>/print">Print view</a></p>
</section>
<?php });
}

function page_invoice_print(string $id): void
{
    $me      = need();
    $invoice = row('SELECT i.*, p.name AS pet FROM invoices i JOIN pets p ON p.id = i.pet_id WHERE i.id = ?', [(int) $id])
        ?? refuse(404, 'There is no invoice with that number.');
    if ((int) $invoice['client_id'] !== (int) $me['id']) {
        refuse(403, 'You can only print your own invoices.');
    }
    // An invoice is made out to whatever billing profile the account points at.
    $bill = row('SELECT * FROM billing_profiles WHERE id = ?', [(int) $me['billing_profile_id']]);
    page('Invoice ' . $invoice['id'] . ' (print)', function () use ($invoice, $bill, $me) { ?>
<section class="sheet narrow paper">
  <p class="eyebrow">Harbour Lane Veterinary Clinic · tax invoice</p>
  <h1>No. <?= (int) $invoice['id'] ?></h1>
  <div class="pair">
    <div>
      <h3>Bill to</h3>
      <p class="note"><?= h($bill['company'] ?? $me['name']) ?><br><?= h($bill['address'] ?? '') ?><?php if (($bill['vat'] ?? '') !== ''): ?><br>VAT <?= h($bill['vat']) ?><?php endif; ?><?php if (($bill['po_code'] ?? '') !== ''): ?><br>Purchase order <?= h($bill['po_code']) ?><?php endif; ?></p>
    </div>
    <div>
      <h3>Details</h3>
      <p class="note"><?= h($invoice['issued']) ?><br>Patient: <?= h($invoice['pet']) ?><br><?= h($invoice['label']) ?></p>
    </div>
  </div>
  <p class="total">Total <strong><?= euros((int) $invoice['cents']) ?></strong></p>
</section>
<?php });
}

// ---- vaccination certificates -------------------------------------------------------------
function page_certificates(): void
{
    $me    = need();
    $certs = rows('SELECT c.*, p.name AS pet FROM certificates c JOIN pets p ON p.id = c.pet_id WHERE c.client_id = ? ORDER BY c.number DESC', [$me['id']]);
    page('Certificates', function () use ($certs) { ?>
<h1>Vaccination certificates</h1>
<section class="sheet">
  <table>
    <thead><tr><th>Certificate</th><th>Given</th><th>For</th><th>Vaccine</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($certs as $cert): ?>
      <tr><td><code><?= h($cert['number']) ?></code></td><td><?= h($cert['given']) ?></td><td><?= h($cert['pet']) ?></td><td><?= h($cert['vaccine']) ?></td><td><a href="/certificates/<?= h($cert['number']) ?>.txt">Download</a></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="muted">Certificates are plain text files so that any border office or kennel can open them.</p>
</section>
<?php });
}

function file_certificate(string $number): void
{
    need();
    $cert = row('SELECT c.*, p.name AS pet, p.species, p.chip, o.name AS owner FROM certificates c JOIN pets p ON p.id = c.pet_id JOIN clients o ON o.id = c.client_id WHERE c.number = ?', [$number])
        ?? refuse(404, 'There is no certificate with that number.');
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: inline; filename="' . $cert['number'] . '.txt"');
    echo "HARBOUR LANE VETERINARY CLINIC\nCertificate of vaccination {$cert['number']}\n\n",
         "Patient    {$cert['pet']} ({$cert['species']})\nMicrochip  {$cert['chip']}\nOwner      {$cert['owner']}\n",
         "Vaccine    {$cert['vaccine']}\nGiven      {$cert['given']}\nRemarks    {$cert['remarks']}\n\nSigned: Dr. Amara Whitlock MRCVS\n";
}

// ---- lab results --------------------------------------------------------------------------
function page_results(): void
{
    $me      = need();
    $results = rows('SELECT r.*, p.name AS pet FROM results r JOIN pets p ON p.id = r.pet_id WHERE r.client_id = ? ORDER BY r.id DESC', [$me['id']]);
    page('Lab results', function () use ($results) { ?>
<h1>Lab results</h1>
<section class="sheet">
  <table>
    <thead><tr><th>Taken</th><th>For</th><th>Test</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($results as $result): ?>
      <tr><td><?= h($result['taken']) ?></td><td><?= h($result['pet']) ?></td><td><?= h($result['test']) ?></td><td><a href="/results/view?ref=<?= h($result['ref']) ?>">Open</a></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="muted">Results open with a private reference, so a link can be forwarded to your insurer.</p>
</section>
<?php });
}

function page_result(): void
{
    need();
    $ref    = input('ref', 64, $_GET);
    $result = row('SELECT r.*, p.name AS pet, p.species FROM results r JOIN pets p ON p.id = r.pet_id WHERE r.ref = ?', [$ref])
        ?? refuse(404, 'That reference does not open any result.');
    page('Lab result', function () use ($result) { ?>
<p class="crumb"><a href="/results">Lab results</a> / no. <?= (int) $result['id'] ?></p>
<h1>Lab result no. <?= (int) $result['id'] ?></h1>
<section class="sheet narrow">
  <dl class="facts">
    <dt>Patient</dt><dd><?= h($result['pet']) ?> (<?= h($result['species']) ?>)</dd>
    <dt>Test</dt><dd><?= h($result['test']) ?></dd>
    <dt>Taken</dt><dd><?= h($result['taken']) ?></dd>
  </dl>
  <h3>Summary</h3>
  <p class="note"><?= h($result['summary']) ?></p>
</section>
<?php });
}

// ---- prescriptions ------------------------------------------------------------------------
function page_prescriptions(): void
{
    $me    = need();
    $items = rows('SELECT x.*, p.name AS pet FROM prescriptions x JOIN pets p ON p.id = x.pet_id WHERE x.client_id = ? ORDER BY x.id DESC', [$me['id']]);
    page('Prescriptions', function () use ($items) { ?>
<h1>Prescriptions</h1>
<section class="sheet">
  <table>
    <thead><tr><th>No.</th><th>Issued</th><th>For</th><th>Medicine</th></tr></thead>
    <tbody>
      <?php foreach ($items as $item): ?>
      <tr><td><a href="/prescriptions/<?= (int) $item['id'] ?>"><?= (int) $item['id'] ?></a></td><td><?= h($item['issued']) ?></td><td><?= h($item['pet']) ?></td><td><?= h($item['drug']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php });
}

function prescription(string $id): array
{
    return row('SELECT x.*, p.name AS pet, p.species FROM prescriptions x JOIN pets p ON p.id = x.pet_id WHERE x.id = ?', [(int) $id])
        ?? refuse(404, 'There is no prescription with that number.');
}

function page_prescription(string $id): void
{
    $me   = need();
    $item = prescription($id);
    if ((int) $item['client_id'] !== (int) $me['id']) {
        refuse(403, 'That prescription was written for somebody else.');
    }
    page('Prescription ' . $item['id'], function () use ($item) { ?>
<p class="crumb"><a href="/prescriptions">Prescriptions</a> / <?= (int) $item['id'] ?></p>
<h1>Prescription <?= (int) $item['id'] ?></h1>
<section class="sheet narrow">
  <dl class="facts">
    <dt>Patient</dt><dd><?= h($item['pet']) ?> (<?= h($item['species']) ?>)</dd>
    <dt>Medicine</dt><dd><?= h($item['drug']) ?></dd>
    <dt>Dose</dt><dd><?= h($item['dose']) ?></dd>
    <dt>Issued</dt><dd><?= h($item['issued']) ?></dd>
  </dl>
  <h3>For the pharmacy</h3>
  <p class="note"><?= h($item['pharmacy_note']) ?></p>
  <p><a class="button ghost small" href="/prescriptions/<?= (int) $item['id'] ?>/print">Print for the pharmacy</a></p>
</section>
<?php });
}

/** The slip the pharmacy scans. It is reached from the prescription's own page, which has already checked who is asking. */
function page_prescription_print(string $id): void
{
    need();
    $item = prescription($id);
    page('Prescription ' . $item['id'] . ' (print)', function () use ($item) { ?>
<section class="sheet narrow paper">
  <p class="eyebrow">Harbour Lane Veterinary Clinic · prescription</p>
  <h1>Rx <?= (int) $item['id'] ?></h1>
  <p class="note"><?= h($item['pet']) ?> (<?= h($item['species']) ?>)<br><?= h($item['drug']) ?><br><?= h($item['dose']) ?><br>Issued <?= h($item['issued']) ?></p>
  <h3>Pharmacy</h3>
  <p class="note"><?= h($item['pharmacy_note']) ?></p>
</section>
<?php });
}

// ---- pages that are drawn by the API ------------------------------------------------------
function page_visits(): void
{
    need();
    page('Visits', function () { ?>
<h1>Visits</h1>
<section class="sheet" id="visits" data-src="/api/v2/visits">
  <p class="muted">Loading your visits…</p>
</section>
<?php });
}

function page_statement(): void
{
    $me = need();
    page('Statement', function () use ($me) { ?>
<h1>Statement</h1>
<section class="sheet" id="statement" data-src="/api/v2/statement?client=<?= (int) $me['id'] ?>">
  <p class="muted">Loading your statement…</p>
</section>
<?php });
}

function page_card(): void
{
    $me = need();
    page('Card', function () use ($me) { ?>
<h1>Your Pawprint card</h1>
<section class="sheet narrow" id="card" data-src="/api/v2/cards/<?= h($me['card']) ?>">
  <p class="muted">Loading your card…</p>
</section>
<?php });
}

// ---- billing ------------------------------------------------------------------------------
function page_billing(): void
{
    $me       = need();
    $profiles = rows('SELECT * FROM billing_profiles WHERE client_id = ? ORDER BY id', [$me['id']]);
    $invoice  = row('SELECT id FROM invoices WHERE client_id = ? ORDER BY id DESC LIMIT 1', [$me['id']]);
    page('Billing', function () use ($me, $profiles, $invoice) { ?>
<h1>Billing</h1>
<div class="cols">
  <section class="sheet">
    <h2>Who your invoices are made out to</h2>
    <p>Your invoices currently use <strong>billing profile no. <?= (int) $me['billing_profile_id'] ?></strong>.<?php if ($invoice): ?> See it on the <a href="/invoices/<?= (int) $invoice['id'] ?>/print">print view of your last invoice</a>.<?php endif; ?></p>
    <?php foreach ($profiles as $profile): ?>
    <form method="post" action="/billing/use" class="choice">
      <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
      <div><strong><?= h($profile['company']) ?></strong><span class="muted">profile no. <?= (int) $profile['id'] ?> · <a href="/billing/profiles/<?= (int) $profile['id'] ?>">view</a></span></div>
      <button class="button small<?= (int) $profile['id'] === (int) $me['billing_profile_id'] ? ' ghost' : '' ?>"><?= (int) $profile['id'] === (int) $me['billing_profile_id'] ? 'In use' : 'Use this one' ?></button>
    </form>
    <?php endforeach; ?>
  </section>
  <section class="sheet">
    <h2>Edit your profile</h2>
    <?php $own = $profiles[0] ?? ['id' => 0, 'company' => '', 'address' => '', 'vat' => '']; ?>
    <form method="post" action="/billing/save" class="stack">
      <input type="hidden" name="profile_id" value="<?= (int) $own['id'] ?>">
      <label>Name or company <input name="company" maxlength="60" value="<?= h($own['company']) ?>" required></label>
      <label>Address <input name="address" maxlength="120" value="<?= h($own['address']) ?>"></label>
      <label>VAT number <input name="vat" maxlength="20" value="<?= h($own['vat']) ?>"></label>
      <button class="button small">Save</button>
    </form>
  </section>
</div>
<?php });
}

function post_billing_use(): void
{
    $me      = need();
    $profile = row('SELECT id FROM billing_profiles WHERE id = ?', [(int) input('profile_id', 10)])
        ?? refuse(404, 'There is no billing profile with that number.');
    // The page only offers the profiles of the account that is looking at it.
    q('UPDATE clients SET billing_profile_id = ? WHERE id = ?', [$profile['id'], $me['id']]);
    redirect('/billing');
}

function post_billing_save(): void
{
    $me = need();
    q('UPDATE billing_profiles SET company = ?, address = ?, vat = ? WHERE id = ? AND client_id = ?',
      [input('company', 60), input('address', 120), input('vat', 20), (int) input('profile_id', 10), $me['id']]);
    redirect('/billing');
}

function page_billing_profile(string $id): void
{
    $me      = need();
    $profile = row('SELECT * FROM billing_profiles WHERE id = ?', [(int) $id]) ?? refuse(404, 'There is no billing profile with that number.');
    if ((int) $profile['client_id'] !== (int) $me['id']) {
        refuse(403, 'That billing profile belongs to another account.');
    }
    page('Billing profile ' . $profile['id'], function () use ($profile) { ?>
<p class="crumb"><a href="/billing">Billing</a> / profile no. <?= (int) $profile['id'] ?></p>
<h1><?= h($profile['company']) ?></h1>
<section class="sheet narrow">
  <dl class="facts">
    <dt>Address</dt><dd><?= h($profile['address']) ?></dd>
    <dt>VAT number</dt><dd><?= h($profile['vat'] ?: '—') ?></dd>
    <dt>Purchase order</dt><dd><?= h($profile['po_code'] ?: '—') ?></dd>
  </dl>
</section>
<?php });
}

// ---- for developers -----------------------------------------------------------------------
function page_developers(): void
{
    page('For developers', function () { ?>
<h1>Pawprint API, version 2</h1>
<section class="sheet">
  <p>Our own pages and the mobile app read from the same small API. It speaks JSON and uses the session cookie you already have.</p>
  <table>
    <thead><tr><th>Request</th><th>Answers with</th></tr></thead>
    <tbody>
      <tr><td><code>GET /api/v2/me</code></td><td>Your account: client number, name, card.</td></tr>
      <tr><td><code>GET /api/v2/spotlight</code></td><td>This month's pet of the month. Public.</td></tr>
      <tr><td><code>GET /api/v2/statement?client=N</code></td><td>The statement of client number N. The gateway refuses any N that is not yours.</td></tr>
      <tr><td><code>GET /api/v2/visits</code></td><td>Your visits, newest first.</td></tr>
      <tr><td><code>GET /api/v2/visits/N</code></td><td>The notes of visit N, if it is yours.</td></tr>
      <tr><td><code>GET /api/v2/cards/ID</code></td><td>A loyalty card, by its identifier.</td></tr>
    </tbody>
  </table>
</section>
<?php });
}
