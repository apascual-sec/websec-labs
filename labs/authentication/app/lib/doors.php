<?php
/** The Ferryman: the key rack, and what happens at each door. */
declare(strict_types=1);

const TEAM = [
    ['Leonora Vance', 'General manager'], ['Gideon Marsh', 'Head porter'], ['Marisol Quintero', 'Head of housekeeping'],
    ['Tobias Fenn', 'Night porter'], ['Ines Abbot', 'Reception'], ['Cormac Doyle', 'Chef'],
    ['Wilhelmina Stroud', 'Bursar'], ['Ansel Whitlow', 'Sommelier'], ['Petra Lindgaard', 'Events'],
    ['Hamish Okafor', 'Maintenance'], ['Delphine Roux', 'Reception'], ['Barnaby Tull', 'Bar'],
];
const QUESTIONS = ['pet' => 'The name of your first pet', 'street' => 'The street you grew up on', 'ship' => 'Your favourite ship'];

function page_lobby(): void
{
    page('Key rack', function () { ?>
<section class="intro">
  <p class="tag">Back office</p>
  <h1>Ten doors, ten ways of asking who you are.</h1>
  <p class="lead">Every system in the hotel has its own login. Take a key.</p>
</section>
<ol class="rack">
  <?php $number = 0; foreach (DOORS as $slug => [$name, $what]): $number++; ?>
  <li><a href="/door/<?= $slug ?>"><span class="hole" aria-hidden="true"></span><span class="no"><?= sprintf('%02d', $number) ?></span><strong><?= h($name) ?></strong><span class="what"><?= h($what) ?></span></a></li>
  <?php endforeach; ?>
</ol>
<?php });
}

function page_team(): void
{
    page('Our team', function () { ?>
<p class="tag">The people of the house</p>
<h1>Our team</h1>
<section class="card">
  <table>
    <thead><tr><th>Name</th><th>Looks after</th><th>Email</th></tr></thead>
    <tbody>
      <?php foreach (TEAM as [$name, $job]): ?>
      <tr><td><?= h($name) ?></td><td><?= h($job) ?></td><td><?= h(strtolower(str_replace(' ', '.', $name))) ?>@ferryman.test</td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php });
}

// ---- a door -------------------------------------------------------------------------------
function page_door(string $slug, ?string $error = null, int $status = 200): void
{
    [$name, $what] = door($slug);
    $session = session($slug);
    $number  = array_search($slug, array_keys(DOORS), true) + 1;
    page($name, function () use ($slug, $name, $what, $error, $session, $number) { ?>
<p class="tag">Door <?= sprintf('%02d', $number) ?></p>
<h1><?= h($name) ?></h1>
<p class="lead"><?= h($what) ?></p>
<div class="two">
  <section class="card">
    <h2>Sign in</h2>
    <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
    <?php if ($session): ?><p class="note">You are signed in as <strong><?= h($session['username']) ?></strong>. <a href="/door/<?= $slug ?>/inside">Go in</a></p><?php endif; ?>
    <form method="post" action="/door/<?= $slug ?>/login" class="stack">
      <label>Username <input name="username" autocomplete="off" required></label>
      <label>Password <input name="password" type="password" autocomplete="off" required></label>
      <?php if ($slug === 'lounge'): ?><label class="check"><input type="checkbox" name="stay" value="1" checked> Keep me signed in on this computer</label><?php endif; ?>
      <button class="button">Sign in</button>
    </form>
    <?php if (in_array($slug, ['lounge', 'bookings', 'office'], true)): ?><p class="small">No account? <a href="/door/<?= $slug ?>/register">Register</a>.</p><?php endif; ?>
    <?php if (in_array($slug, ['bookings', 'payroll', 'office'], true)): ?><p class="small"><a href="/door/<?= $slug ?>/forgot">Forgotten your password?</a></p><?php endif; ?>
  </section>
  <section class="card notes">
    <h2>About this door</h2>
    <?php if ($slug === 'wifi'): ?>
    <p>A Halyard HW-200 controller, fitted last spring by the installer and not touched since.</p>
    <p><a href="/door/wifi/manual">Quick start guide (HW-200)</a></p>
    <?php elseif ($slug === 'rota'): ?>
    <p>Staff sign in with their first name, in lower case. Not everybody on <a href="/team">the team page</a> has asked for an account.</p>
    <?php elseif ($slug === 'housekeeping'): ?>
    <p>First names again. After a complaint about the rota, this login gives the same answer whatever was wrong.</p>
    <?php elseif ($slug === 'cellar'): ?>
    <p>The only account is <code>sommelier</code>. Three wrong passwords from the same address lock that address out for ten minutes.</p>
    <?php elseif ($slug === 'frontdesk'): ?>
    <p>The night porter's password is on a note under the keyboard: <code>porter</code> / <code>midnight-oil</code>. The second step is a code sent to his phone, which he keeps in his pocket.</p>
    <?php elseif ($slug === 'safe'): ?>
    <p>The duty manager's password did the rounds years ago: <code>duty-manager</code> / <code>anchor-chain</code>. The four-digit code on the pager did not.</p>
    <?php elseif ($slug === 'lounge'): ?>
    <p>The club's <a href="/door/lounge/members">members' board</a> is public. The commodore keeps the key to the trophy cabinet.</p>
    <?php elseif ($slug === 'bookings'): ?>
    <p>Guests have an inbox here for their confirmations. The desk itself signs in as <code>reservations</code>.</p>
    <?php elseif ($slug === 'payroll'): ?>
    <p>One account: <code>bursar</code>. The hotel's mail gateway opens every link in every outgoing email, to check it for malware, before the email is delivered.</p>
    <?php elseif ($slug === 'office'): ?>
    <p>The manager signs in with the first part of her email address. Anyone on the staff can register for the suggestion box.</p>
    <?php endif; ?>
  </section>
</div>
<?php }, $status);
}

/** Where a request comes from, for the cellar's lock-out. Behind the hotel's proxy, that is X-Forwarded-For. */
function client_address(): string
{
    $forwarded = request_header('X-Forwarded-For');
    return mb_substr($forwarded !== null ? trim(explode(',', $forwarded)[0]) : (string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 60);
}

function post_login(string $slug): void
{
    door($slug);
    $username = strtolower(input('username', 40));
    $password = input('password', 100);
    $account  = account($slug, $username);

    if ($slug === 'cellar') {
        $from   = client_address();
        $strike = row('SELECT * FROM strikes WHERE door = ? AND who = ?', [$slug, $from]);
        if ($strike !== null && (int) $strike['count'] >= 3 && (int) $strike['until'] > time()) {
            page_door($slug, 'Three wrong passwords from ' . $from . '. That address is locked out for ten minutes.', 429);
        }
    }

    $right = $account !== null && password_verify($password, $account['password']);
    if (!$right) {
        if ($slug === 'cellar') {
            q('INSERT INTO strikes (door, who, count, until) VALUES (?, ?, 1, ?)
               ON CONFLICT (door, who) DO UPDATE SET count = CASE WHEN until < ? THEN 1 ELSE count + 1 END, until = ?',
              [$slug, $from, time() + 600, time(), time() + 600]);
        }
        $message = match (true) {
            $slug === 'rota' && $account === null => 'There is no rota account called "' . $username . '".',
            $slug === 'rota'                      => 'That is not the password of ' . $username . '.',
            default                               => 'Wrong username or password.',
        };
        page_door($slug, $message, 401);
    }

    if ($slug === 'cellar') {
        q('DELETE FROM strikes WHERE door = ? AND who = ?', [$slug, $from]);
    }
    if ($slug === 'frontdesk' || $slug === 'safe') {
        open_session($slug, $username, 'code');
        redirect('/door/' . $slug . '/code');
    }
    open_session($slug, $username);
    if ($slug === 'lounge' && input('stay', 2) === '1') {
        setcookie('lounge_stay', stay_cookie($username, (string) $account['data']), ['path' => '/', 'expires' => time() + 30 * 86400, 'samesite' => 'Lax']);
    }
    redirect('/door/' . $slug . '/inside');
}

function post_logout(string $slug): void
{
    door($slug);
    close_session($slug);
    if ($slug === 'lounge') {
        setcookie('lounge_stay', '', ['path' => '/', 'expires' => 1]);
    }
    redirect('/door/' . $slug);
}

/** "Keep me signed in": the member's name and a check value made from the name and the day they joined. */
function stay_cookie(string $username, string $since): string
{
    return base64_encode($username) . '.' . md5($username . ':' . $since);
}

function page_inside(string $slug): void
{
    [$name, , $keyholder] = door($slug);
    $session = session($slug);
    if ($session === null && $slug === 'lounge' && is_string($_COOKIE['lounge_stay'] ?? null)) {
        [$who, $check] = array_pad(explode('.', $_COOKIE['lounge_stay'], 2), 2, '');
        $member = account('lounge', (string) base64_decode($who, true));
        if ($member !== null && hash_equals(md5($member['username'] . ':' . $member['data']), $check)) {
            open_session('lounge', $member['username']);
            $session = session('lounge');
        }
    }
    if ($session === null) {
        redirect('/door/' . $slug);
    }
    // The safe room wants both steps. (The front desk console was written first, and in a hurry.)
    if ($slug === 'safe' && $session['stage'] !== 'full') {
        redirect('/door/safe/code');
    }
    $holder = $session['username'] === $keyholder;
    $inside = [
        'wifi'         => ['Guest network', 'Passphrase of the guest network'],
        'rota'         => ['This week', 'Export key for the rota spreadsheet'],
        'housekeeping' => ['Rooms', 'Master code of the linen store'],
        'cellar'       => ['Cellar book', 'Combination of the cellar door'],
        'frontdesk'    => ['Tonight', 'Code of the key-card encoder'],
        'safe'         => ['Safe log', 'This week\'s combination'],
        'lounge'       => ['Club room', 'Key of the trophy cabinet'],
        'bookings'     => ['Desk', 'Channel manager API key'],
        'payroll'      => ['This month', 'Bank authorisation phrase'],
        'office'       => ['The manager\'s desk', 'Alarm code for the whole house'],
    ][$slug];
    page($name, function () use ($slug, $name, $session, $holder, $inside) { ?>
<p class="tag"><?= h($name) ?> · signed in as <?= h($session['username']) ?></p>
<h1><?= h($inside[0]) ?></h1>
<section class="card narrow">
  <?php if ($holder): ?>
  <h3><?= h($inside[1]) ?></h3>
  <p class="prize"><?= h(secret($slug)) ?></p>
  <?php else: ?>
  <p>Welcome, <?= h($session['username']) ?>. There is nothing here for you yet: the interesting part of this system belongs to another account.</p>
  <?php endif; ?>
  <?php if ($slug === 'bookings'): ?><p><a href="/door/bookings/mail">Your inbox</a></p><?php endif; ?>
  <form method="post" action="/door/<?= $slug ?>/logout"><button class="button line">Sign out</button></form>
</section>
<?php });
}

// ---- 01 Wi-Fi controller --------------------------------------------------------------------
function page_manual(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "HALYARD HW-200 WIRELESS CONTROLLER · QUICK START GUIDE\n\n",
         "1. Connect the controller to the switch with the cable supplied.\n",
         "2. Open the management page and sign in with the factory account:\n\n",
         "       user name   installer\n       password    halyard-setup\n\n",
         "3. Create the guest network and print the passphrase card.\n",
         "4. IMPORTANT: change the factory password before leaving the site.\n";
}

// ---- 05 and 06: the second step -------------------------------------------------------------
function page_code(string $slug, ?string $error = null, int $status = 200): void
{
    [$name] = door($slug);
    $session = session($slug) ?? redirect('/door/' . $slug);
    page($name, function () use ($slug, $name, $error) { ?>
<p class="tag"><?= h($name) ?> · step 2 of 2</p>
<h1>Enter the code</h1>
<section class="card narrow">
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/door/<?= $slug ?>/code" class="stack">
    <label>Four-digit code <input name="code[]" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required autofocus></label>
    <?php if ($slug === 'safe'): ?><label>Previous code, if the pager shows two <input name="code[]" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"></label><?php endif; ?>
    <button class="button">Confirm</button>
  </form>
  <p class="small"><?= $slug === 'safe' ? 'The pager sometimes shows the last code as well as the new one. Enter both and the safe room works out which is which.' : 'The code was sent to the phone on file.' ?></p>
</section>
<?php }, $status);
}

function post_code(string $slug): void
{
    door($slug);
    $session = session($slug) ?? redirect('/door/' . $slug);
    $sent    = $_POST['code'] ?? null;
    if ($sent === null && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'json')) {
        $sent = json_decode((string) file_get_contents('php://input'), true)['code'] ?? null;
    }
    $codes = array_map(fn($code) => is_scalar($code) ? (string) $code : '', is_array($sent) ? $sent : [$sent]);
    if (!in_array($session['code'], $codes, true)) {
        page_code($slug, 'That is not the code.', 401);
    }
    q("UPDATE sessions SET stage = 'full' WHERE token = ?", [$session['token']]);
    redirect('/door/' . $slug . '/inside');
}

// ---- registration (lounge, bookings, office) --------------------------------------------------
function page_register(string $slug, ?string $error = null): void
{
    [$name] = door($slug);
    if (!in_array($slug, ['lounge', 'bookings', 'office'], true)) {
        not_found();
    }
    page($name, function () use ($slug, $name, $error) { ?>
<p class="tag"><?= h($name) ?></p>
<h1>Register</h1>
<section class="card narrow">
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/door/<?= $slug ?>/register" class="stack">
    <label>Username <input name="username" pattern="[a-z0-9_.]{3,24}" required><small>3 to 24 lower-case letters, digits, dots or _</small></label>
    <label>Password <input name="password" type="password" minlength="6" required></label>
    <?php if ($slug === 'office'): ?>
    <label>Security question <select name="question"><?php foreach (QUESTIONS as $id => $text): ?><option value="<?= $id ?>"><?= h($text) ?></option><?php endforeach; ?></select></label>
    <label>Your answer <input name="answer" maxlength="40" required></label>
    <?php endif; ?>
    <button class="button">Register</button>
  </form>
</section>
<?php }, $error ? 422 : 200);
}

function post_register(string $slug): void
{
    door($slug);
    if (!in_array($slug, ['lounge', 'bookings', 'office'], true)) {
        not_found();
    }
    $username = strtolower(input('username', 24));
    $password = input('password', 100);
    if (!preg_match('/^[a-z0-9_.]{3,24}$/', $username) || strlen($password) < 6) {
        page_register($slug, 'A username of 3 to 24 lower-case letters, digits, dots or underscores, and a password of six characters or more.');
    }
    if (account($slug, $username) !== null) {
        page_register($slug, 'That username is taken.');
    }
    $data = match ($slug) {
        'lounge' => date('Y-m-d'),
        'office' => json_encode(['question' => isset(QUESTIONS[input('question', 10)]) ? input('question', 10) : 'pet', 'answer' => strtolower(input('answer', 40))]),
        default  => '',
    };
    q('INSERT INTO accounts (door, username, password, data) VALUES (?, ?, ?, ?)', [$slug, $username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 5]), $data]);
    open_session($slug, $username);
    redirect('/door/' . $slug . '/inside');
}

// ---- 07 the lounge's public board -------------------------------------------------------------
function page_members(): void
{
    $members = rows("SELECT username, data FROM accounts WHERE door = 'lounge' ORDER BY data, username LIMIT 60");
    page('Members', function () use ($members) { ?>
<p class="tag">Members' lounge</p>
<h1>Members' board</h1>
<section class="card narrow">
  <table>
    <thead><tr><th>Member</th><th>Member since</th></tr></thead>
    <tbody><?php foreach ($members as $member): ?><tr><td><?= h($member['username']) ?></td><td><?= h($member['data']) ?></td></tr><?php endforeach; ?></tbody>
  </table>
</section>
<?php });
}

// ---- 08 and 09: forgotten passwords by email --------------------------------------------------
function page_forgot(string $slug, ?string $message = null): void
{
    [$name] = door($slug);
    if (!in_array($slug, ['bookings', 'payroll'], true)) {
        not_found();
    }
    page($name, function () use ($slug, $name, $message) { ?>
<p class="tag"><?= h($name) ?></p>
<h1>Forgotten password</h1>
<section class="card narrow">
  <?php if ($message): ?><p class="note"><?= h($message) ?></p><?php endif; ?>
  <form method="post" action="/door/<?= $slug ?>/forgot" class="stack">
    <label>Username <input name="username" required></label>
    <button class="button">Email me a link</button>
  </form>
</section>
<?php });
}

function post_forgot(string $slug): void
{
    door($slug);
    $username = strtolower(input('username', 40));
    $account  = account($slug, $username);
    if ($slug === 'bookings' && $account !== null) {
        // A token nobody else could know: it is made from the account and the moment it was asked for.
        $token = md5($username . time());
        q('INSERT OR REPLACE INTO resets (token, door, username, created) VALUES (?, ?, ?, ?)', [$token, $slug, $username, time()]);
        q('INSERT INTO mail (door, rcpt, subject, body, created) VALUES (?, ?, ?, ?, ?)',
          [$slug, $username, 'Reset your password', 'Open this link to choose a new password: ' . cfg('app_url') . '/door/bookings/reset?token=' . $token, time()]);
    }
    if ($slug === 'payroll' && $account !== null) {
        $token = bin2hex(random_bytes(16));
        q('INSERT OR REPLACE INTO resets (token, door, username, created) VALUES (?, ?, ?, ?)', [$token, $slug, $username, time()]);
        // The link must work from wherever the bursar reads his mail, so it is built from the
        // address this request was made to (the hotel's proxy passes it on as X-Forwarded-Host).
        $host = request_header('X-Forwarded-Host') ?? (string) ($_SERVER['HTTP_HOST'] ?? '');
        $link = 'http://' . $host . '/door/payroll/reset?token=' . $token;
        q('INSERT INTO mail (door, rcpt, subject, body, created) VALUES (?, ?, ?, ?, ?)', [$slug, $username, 'Reset your password', 'Open this link to choose a new password: ' . $link, time()]);
        mail_gateway_scan($link);
    }
    if (!in_array($slug, ['bookings', 'payroll'], true)) {
        not_found();
    }
    page_forgot($slug, 'If that account exists, a link is on its way to its inbox.');
}

/** The hotel's mail gateway opens every link in an outgoing email before delivering it. */
function mail_gateway_scan(string $link): void
{
    if (!preg_match('#^http://[A-Za-z0-9.\-]{1,80}(:\d{1,5})?/#', $link)) {
        return;
    }
    $context = stream_context_create(['http' => ['timeout' => 3, 'follow_location' => 0, 'ignore_errors' => true, 'header' => "User-Agent: Ferryman-MailGateway/2.1 (link scanner)\r\n"]]);
    @file_get_contents($link, false, $context, 0, 2000);
}

function page_reset(string $slug, ?string $error = null): void
{
    [$name] = door($slug);
    $token = input('token', 64, $_GET + $_POST);
    $reset = row('SELECT * FROM resets WHERE token = ? AND door = ? AND created > ?', [$token, $slug, time() - 1800]);
    page($name, function () use ($slug, $name, $token, $reset, $error) { ?>
<p class="tag"><?= h($name) ?></p>
<h1>Choose a new password</h1>
<section class="card narrow">
  <?php if ($reset === null): ?>
  <p class="flash">That link is not valid, or it has expired.</p>
  <?php else: ?>
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <p>New password for <strong><?= h($reset['username']) ?></strong>.</p>
  <form method="post" action="/door/<?= $slug ?>/reset" class="stack">
    <input type="hidden" name="token" value="<?= h($token) ?>">
    <label>New password <input name="password" type="password" minlength="6" required></label>
    <button class="button">Save</button>
  </form>
  <?php endif; ?>
</section>
<?php }, $reset === null ? 404 : 200);
}

function post_reset(string $slug): void
{
    door($slug);
    $reset = row('SELECT * FROM resets WHERE token = ? AND door = ? AND created > ?', [input('token', 64), $slug, time() - 1800]);
    if ($reset === null) {
        page_reset($slug);
    }
    if (strlen(input('password', 100)) < 6) {
        page_reset($slug, 'Six characters or more, please.');
    }
    q('UPDATE accounts SET password = ? WHERE door = ? AND username = ?', [password_hash(input('password', 100), PASSWORD_BCRYPT, ['cost' => 5]), $slug, $reset['username']]);
    q('DELETE FROM resets WHERE token = ?', [$reset['token']]);
    q('DELETE FROM sessions WHERE door = ? AND username = ?', [$slug, $reset['username']]);
    page_door($slug, 'Password changed. Sign in with the new one.');
}

function page_mail(): void
{
    $session = session('bookings') ?? redirect('/door/bookings');
    $mail    = rows("SELECT * FROM mail WHERE door = 'bookings' AND rcpt = ? ORDER BY id DESC LIMIT 20", [$session['username']]);
    page('Inbox', function () use ($session, $mail) { ?>
<p class="tag">Bookings desk · <?= h($session['username']) ?></p>
<h1>Your inbox</h1>
<section class="card">
  <?php foreach ($mail as $message): ?>
  <article class="letter"><h3><?= h($message['subject']) ?> · <?= h(gmdate('H:i:s', (int) $message['created'])) ?> UTC</h3><p><?= h($message['body']) ?></p></article>
  <?php endforeach; ?>
  <?php if (!$mail): ?><p class="small">Nothing yet.</p><?php endif; ?>
</section>
<?php });
}

// ---- 10 the office: reset with a security question, in three steps ----------------------------
function ticket(): ?array
{
    $id = $_COOKIE['fm_office_reset'] ?? '';
    return is_string($id) && preg_match('/^[0-9a-f]{32}$/', $id) ? row('SELECT * FROM tickets WHERE id = ? AND created > ?', [$id, time() - 1800]) : null;
}

function page_office_forgot(?string $error = null): void
{
    page('Manager\'s office', function () use ($error) { ?>
<p class="tag">Manager's office · reset, step 1 of 3</p>
<h1>Who are you?</h1>
<section class="card narrow">
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/door/office/forgot" class="stack">
    <label>Username <input name="username" required></label>
    <button class="button">Next</button>
  </form>
</section>
<?php }, $error ? 404 : 200);
}

function post_office_forgot(): void
{
    $username = strtolower(input('username', 40));
    if (account('office', $username) === null) {
        page_office_forgot('There is no account called "' . $username . '".');
    }
    $id = bin2hex(random_bytes(16));
    q('INSERT INTO tickets (id, username, passed, created) VALUES (?, ?, 0, ?)', [$id, $username, time()]);
    setcookie('fm_office_reset', $id, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    redirect('/door/office/question');
}

function page_office_question(?string $error = null): void
{
    $ticket  = ticket() ?? redirect('/door/office/forgot');
    $details = json_decode((string) account('office', $ticket['username'])['data'], true);
    page('Manager\'s office', function () use ($ticket, $details, $error) { ?>
<p class="tag">Manager's office · reset, step 2 of 3</p>
<h1>One question, <?= h($ticket['username']) ?></h1>
<section class="card narrow">
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/door/office/question" class="stack">
    <label><?= h(QUESTIONS[$details['question']] ?? 'Your answer') ?> <input name="answer" required autocomplete="off"></label>
    <button class="button">Next</button>
  </form>
</section>
<?php }, $error ? 401 : 200);
}

function post_office_question(): void
{
    $ticket  = ticket() ?? redirect('/door/office/forgot');
    $details = json_decode((string) account('office', $ticket['username'])['data'], true);
    if (!hash_equals((string) $details['answer'], strtolower(input('answer', 40)))) {
        page_office_question('That is not the answer on file.');
    }
    q('UPDATE tickets SET passed = 1 WHERE id = ?', [$ticket['id']]);
    redirect('/door/office/newpass');
}

function page_office_newpass(?string $error = null): void
{
    $ticket = ticket();
    if ($ticket === null || (int) $ticket['passed'] !== 1) {
        redirect('/door/office/forgot');
    }
    page('Manager\'s office', function () use ($ticket, $error) { ?>
<p class="tag">Manager's office · reset, step 3 of 3</p>
<h1>Choose a new password</h1>
<section class="card narrow">
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/door/office/newpass" class="stack">
    <input type="hidden" name="username" value="<?= h($ticket['username']) ?>">
    <label>New password <input name="password" type="password" minlength="6" required></label>
    <button class="button">Save</button>
  </form>
</section>
<?php }, $error ? 422 : 200);
}

function post_office_newpass(): void
{
    $ticket = ticket();
    if ($ticket === null || (int) $ticket['passed'] !== 1) {
        redirect('/door/office/forgot');
    }
    if (strlen(input('password', 100)) < 6) {
        page_office_newpass('Six characters or more, please.');
    }
    // The question was answered: the form says whose password this is.
    $username = strtolower(input('username', 40));
    if (account('office', $username) === null) {
        page_office_newpass('There is no account called "' . $username . '".');
    }
    q("UPDATE accounts SET password = ? WHERE door = 'office' AND username = ?", [password_hash(input('password', 100), PASSWORD_BCRYPT, ['cost' => 5]), $username]);
    q('DELETE FROM tickets WHERE id = ?', [$ticket['id']]);
    q("DELETE FROM sessions WHERE door = 'office' AND username = ?", [$username]);
    page_door('office', 'Password changed. Sign in with the new one.');
}
