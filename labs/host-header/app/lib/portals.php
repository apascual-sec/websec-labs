<?php
/**
 * The portals: five places where customers and staff have an account, a password and a way
 * of getting a new one by mail. They share this code. What differs is one function: how each
 * portal works out its own address when it writes a link into a message.
 */
declare(strict_types=1);

// slug => [title, what it is for, the account everybody would like to be]
const PORTALS = [
    'panel'   => ['Customer panel', 'Domains, sites and databases.',           'marta'],
    'billing' => ['Billing',        'Invoices and payment details.',           'ansel'],
    'desk'    => ['Support desk',   'Tickets, and the people who answer them.', 'petra'],
    'webmail' => ['Webmail',        'Mailboxes of the sites we host.',         'orla'],
    'staff'   => ['Staff',          'For the two people who run the rack.',    'ops'],
];

/** The names this server answers to as itself. */
function known_host(string $host): bool
{
    return in_array(strtolower($host), [home(), 'www.' . DOMAIN, DOMAIN], true);
}

/**
 * Where a portal thinks it lives, for the links it mails out. Each portal was written by
 * somebody else, at another time, behind another proxy.
 */
function portal_address(string $portal): string
{
    switch ($portal) {
        case 'panel':
            // the oldest one: it is wherever the request says it is
            return 'http://' . header_in('Host');

        case 'billing':
            // behind the load balancer the Host header is the balancer's, so the name the visitor used comes in X-Forwarded-Host
            return 'http://' . (header_in('X-Forwarded-Host') !== '' ? header_in('X-Forwarded-Host') : header_in('Host'));

        case 'desk':
            // X-Forwarded-Host was taken out after an audit. The standard header, Forwarded, was not on the auditor's list.
            return 'http://' . (preg_match('/(?:^|[;,\s])host="?([^;,"\s]+)/i', header_in('Forwarded'), $found) ? $found[1] : header_in('Host'));

        case 'webmail':
            // the name is checked. What comes after the colon is a port, and who would lie about a port
            $host = header_in('X-Forwarded-Host') !== '' ? header_in('X-Forwarded-Host') : header_in('Host');
            return 'http://' . (preg_match('/^(127\.0\.0\.1|www\.gantry\.test)(:.*)?$/i', $host) ? $host : home());

        default:
            // staff: the name is fixed. The proxy may have mounted the site under a folder, and says so in X-Forwarded-Prefix
            return 'http://intranet.' . DOMAIN . header_in('X-Forwarded-Prefix');
    }
}

function portal_account(string $portal): ?array
{
    $who = pass($portal);
    return $who ? row('SELECT * FROM accounts WHERE portal = ? AND id = ?', [$portal, (int) ($who['id'] ?? 0)]) : null;
}

/** The pages of a portal are under /<slug>, and they all look the same. */
function portal_frame(string $portal, string $title, callable $body, int $status = 200): never
{
    if ($portal === 'staff') {
        page($title, $body, $status, 'Gantry intranet', ['/' => 'Intranet', '/staff' => 'Staff']);
    }
    page($title, $body, $status);
}

function portal_home(string $portal, string $problem = '', int $status = 200, string $done = ''): never
{
    [$title, $blurb, $star] = PORTALS[$portal];
    $me = portal_account($portal);
    portal_frame($portal, $title, function () use ($portal, $title, $blurb, $me, $problem, $done) {
        if ($me): ?>
<section class="panel narrow">
  <p class="eyebrow"><?= h($title) ?> · signed in as <?= h($me['username']) ?></p>
  <h1>Hello, <?= h($me['username']) ?></h1>
  <p class="notes"><?= h($me['note']) ?></p>
  <p><a class="button" href="/<?= $portal ?>/mailbox">Your mailbox</a></p>
  <form method="post" action="/<?= $portal ?>/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="panel narrow">
  <p class="eyebrow"><?= h($title) ?></p>
  <h1>Sign in</h1>
  <p class="lead"><?= h($blurb) ?></p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <?php if ($done): ?><p class="done"><?= h($done) ?></p><?php endif; ?>
  <form method="post" action="/<?= $portal ?>" class="stack">
    <label>Username <input name="username" autocomplete="off" required></label>
    <label>Password <input name="password" type="password" required></label>
    <button>Sign in</button>
  </form>
  <p class="small"><a href="/<?= $portal ?>/forgot">Forgot your password?</a><?php if ($portal !== 'staff'): ?> · <a href="/<?= $portal ?>/join">Open an account</a><?php endif; ?></p>
</section>
<?php   endif;
    }, $status);
}

function portal_login(string $portal): never
{
    $account = row('SELECT * FROM accounts WHERE portal = ? AND username = ?', [$portal, strtolower(param($_POST, 'username', 30))]);
    if (!$account || !password_verify(param($_POST, 'password', 200), $account['password'])) {
        portal_home($portal, 'That username and password do not match.', 401);
    }
    pass_give($portal, ['id' => (int) $account['id']]);
    go('/' . $portal);
}

function portal_join(string $portal): never
{
    $title   = PORTALS[$portal][0];
    $problem = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = strtolower(param($_POST, 'username', 30));
        $password = param($_POST, 'password', 200);
        if (!preg_match('/^[a-z0-9_]{3,20}$/', $username) || strlen($password) < 8) {
            $problem = 'A username is 3 to 20 small letters, digits or underscores, and a password has at least 8 characters.';
        } elseif (row('SELECT id FROM accounts WHERE portal = ? AND username = ?', [$portal, $username])) {
            $problem = 'That username is taken.';
        } else {
            q('INSERT INTO accounts (portal, username, password, note) VALUES (?, ?, ?, ?)', [$portal, $username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), 'Nothing here yet. Your first invoice arrives at the end of the month.']);
            pass_give($portal, ['id' => (int) db()->lastInsertId()]);
            mail_out($portal, $username, 'Welcome to Gantry', '<p>Hello ' . h($username) . ',</p><p>Your account is open. <a href="' . portal_address($portal) . '/' . $portal . '">Sign in to the ' . h(strtolower($title)) . '</a> whenever you like.</p>');
            go('/' . $portal);
        }
    }
    portal_frame($portal, 'Open an account', function () use ($portal, $title, $problem) { ?>
<section class="panel narrow">
  <p class="eyebrow"><?= h($title) ?></p>
  <h1>Open an account</h1>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/<?= $portal ?>/join" class="stack">
    <label>Username <input name="username" pattern="[a-z0-9_]{3,20}" autocomplete="off" required></label>
    <label>Password <input name="password" type="password" minlength="8" required></label>
    <button>Open it</button>
  </form>
  <p class="small">Messages from Gantry arrive in the mailbox of your account, on this site.</p>
</section>
<?php }, $problem ? 400 : 200);
}

function portal_forgot(string $portal): never
{
    $title = PORTALS[$portal][0];
    $sent  = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $account = row('SELECT * FROM accounts WHERE portal = ? AND username = ?', [$portal, strtolower(param($_POST, 'username', 30))]);
        if ($account) {
            $at = portal_address($portal);
            if ($portal === 'webmail') {
                // webmail does not bother with a link: it makes up a new password and sends it
                $password = bin2hex(random_bytes(9));
                q('UPDATE accounts SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), $account['id']]);
                mail_out($portal, $account['username'], 'Your new webmail password',
                    '<p>Hello ' . h($account['username']) . ',</p>'
                    . '<p>Somebody asked for a new password for your mailbox. <a href="' . $at . '/webmail">Sign in to webmail</a> with the one below, and change it.</p>'
                    . '<p>Your new password: <b>' . $password . '</b></p>'
                    . '<p>If it wasn\'t you, write to <a href="http://www.' . DOMAIN . '/desk">the support desk</a>.</p>');
            } else {
                $token = bin2hex(random_bytes(16));
                q('UPDATE accounts SET token = ?, token_at = ? WHERE id = ?', [$token, time(), $account['id']]);
                mail_out($portal, $account['username'], 'Choose a new password',
                    '<p>Hello ' . h($account['username']) . ',</p>'
                    . '<p>Somebody asked for a new password for your account. <a href="' . $at . '/' . $portal . '/reset?token=' . $token . '">Choose one here</a>. The link works for an hour.</p>');
            }
        }
        $sent = true;
    }
    portal_frame($portal, 'Forgot your password', function () use ($portal, $title, $sent) { ?>
<section class="panel narrow">
  <p class="eyebrow"><?= h($title) ?></p>
  <h1>Forgot your password</h1>
  <?php if ($sent): ?><p class="done">If that account exists, a message is on its way to its mailbox.</p><?php endif; ?>
  <form method="post" action="/<?= $portal ?>/forgot" class="stack">
    <label>Username <input name="username" autocomplete="off" required></label>
    <button>Send me a message</button>
  </form>
  <p class="small"><a href="/<?= $portal ?>">Back to the sign-in</a></p>
</section>
<?php });
}

function portal_reset(string $portal): never
{
    $title   = PORTALS[$portal][0];
    $token   = param($_REQUEST, 'token', 64);
    $account = preg_match('/^[0-9a-f]{32}$/', $token)
        ? row('SELECT * FROM accounts WHERE portal = ? AND token = ? AND token_at > ?', [$portal, $token, time() - 3600]) : null;
    if (!$account) {
        portal_frame($portal, 'That link does not work', function () use ($title) { ?>
<section class="panel narrow">
  <p class="eyebrow"><?= h($title) ?></p>
  <h1>That link does not work</h1>
  <p class="problem">It is wrong, used or more than an hour old.</p>
</section>
<?php   }, 404);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && strlen(param($_POST, 'password', 200)) >= 8) {
        q('UPDATE accounts SET password = ?, token = NULL WHERE id = ?', [password_hash(param($_POST, 'password', 200), PASSWORD_BCRYPT, ['cost' => 6]), $account['id']]);
        portal_home($portal, '', 200, 'Password changed. Sign in with the new one.');
    }
    portal_frame($portal, 'Choose a new password', function () use ($portal, $title, $token, $account) { ?>
<section class="panel narrow">
  <p class="eyebrow"><?= h($title) ?></p>
  <h1>Choose a new password</h1>
  <p>For the account <strong><?= h($account['username']) ?></strong>.</p>
  <form method="post" action="/<?= $portal ?>/reset" class="stack">
    <input type="hidden" name="token" value="<?= h($token) ?>">
    <label>New password <input name="password" type="password" minlength="8" required></label>
    <button>Save it</button>
  </form>
</section>
<?php });
}

function portal_mailbox(string $portal): never
{
    $me    = portal_account($portal) ?? go('/' . $portal);
    $mails = rows('SELECT subject, html, sent FROM mail WHERE portal = ? AND recipient = ? ORDER BY id DESC LIMIT 20', [$portal, $me['username']]);
    portal_frame($portal, 'Mailbox', function () use ($portal, $me, $mails) { ?>
<section class="panel">
  <p class="eyebrow"><?= h(PORTALS[$portal][0]) ?> · mailbox of <?= h($me['username']) ?></p>
  <h1>Your mailbox</h1>
  <p class="small">Messages are shown as they were sent: the source of each one is below its subject.</p>
  <?php if (!$mails): ?><p>No messages yet.</p><?php endif; ?>
  <?php foreach ($mails as $mail): ?>
  <article class="mail">
    <h2><?= h($mail['subject']) ?></h2>
    <p class="small"><?= h($mail['sent']) ?></p>
    <pre><?= h($mail['html']) ?></pre>
  </article>
  <?php endforeach; ?>
  <p><a href="/<?= $portal ?>">Back</a></p>
</section>
<?php });
}

/** Sends a request for /<portal>/... to the right function. Returns if the path is not one of the portal's. */
function portal_route(string $portal, string $method, string $path): void
{
    $base = '/' . $portal;
    match (true) {
        $path === $base && $method === 'GET'                => portal_home($portal),
        $path === $base && $method === 'POST'               => portal_login($portal),
        $path === $base . '/join' && $portal !== 'staff'    => portal_join($portal),
        $path === $base . '/forgot'                         => portal_forgot($portal),
        $path === $base . '/reset' && $portal !== 'webmail' => portal_reset($portal),
        $path === $base . '/mailbox' && $method === 'GET'   => portal_mailbox($portal),
        $path === $base . '/out' && $method === 'POST'      => (function () use ($portal): never {
            pass_drop($portal);
            go('/' . $portal);
        })(),
        default => null,
    };
}
