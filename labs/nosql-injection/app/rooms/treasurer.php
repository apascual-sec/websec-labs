<?php
/**
 * The treasurer's page. Signing in is done properly: the passphrase is hashed and compared
 * in PHP. The weak spot is the page behind "forgot your passphrase": it looks the reset
 * token up exactly as it arrives in the address.
 */
declare(strict_types=1);

function page_treasurer(string $problem = '', int $status = 200): never
{
    $who = pass('treasurer');
    page('Treasurer', function () use ($who, $problem) {
        if ($who): ?>
<section class="sheet">
  <p class="eyebrow">Treasurer · signed in</p>
  <h1>Float sheet</h1>
  <p>Signed in as <?= h($who['name']) ?>. Subscriptions banked on Friday; the float for Saturday is in the tin.</p>
  <table>
    <thead><tr><th>Line</th><th>Amount</th></tr></thead>
    <tbody>
      <tr><td>Subscriptions, December</td><td>£412.00</td></tr>
      <tr><td>Late-return fines</td><td>£18.50</td></tr>
      <tr><td>Replacement blades and belts</td><td>−£96.20</td></tr>
      <tr><td>Float left in the tin</td><td>£60.00</td></tr>
    </tbody>
  </table>
  <div class="note">
    <p class="note-head">Bank reference</p>
    <p>Paying-in reference for this quarter: <code class="flag"><?= h(flag('treasurer')) ?></code></p>
  </div>
  <form method="post" action="/treasurer/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Treasurer</p>
  <h1>Treasurer's sign-in</h1>
  <p>Only the treasurer signs in here: <strong>Wren Abara</strong>, username <code>wren</code>.</p>
  <?php if (isset($_GET['changed'])): ?><p class="done">Passphrase changed. Sign in with the new one.</p><?php endif; ?>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/treasurer" class="stack">
    <label>Username <input name="username" autocomplete="off" required></label>
    <label>Passphrase <input name="password" type="password" required></label>
    <button>Sign in</button>
  </form>
  <p class="small"><a href="/treasurer/forgot">Forgot the passphrase?</a></p>
</section>
<?php   endif;
    }, $status);
}

function post_treasurer(): never
{
    $username = text('username', 60);
    $password = text('password', 200);
    $account  = $username === '' ? null : find_one('sh_treasurer.staff', ['username' => $username]);
    if (!$account || !password_verify($password, (string) $account['password_hash'])) {
        page_treasurer('That username and passphrase do not match.', 401);
    }
    pass_give('treasurer', ['username' => $account['username'], 'name' => $account['name']]);
    redirect('/treasurer');
}

function post_treasurer_out(): never
{
    pass_drop('treasurer');
    redirect('/treasurer');
}

function page_treasurer_forgot(bool $sent = false): never
{
    page('Forgot the passphrase', function () use ($sent) { ?>
<section class="sheet narrow">
  <p class="eyebrow">Treasurer</p>
  <h1>Forgot the passphrase</h1>
  <?php if ($sent): ?>
  <p class="done">If that account exists, a link to choose a new passphrase is on its way to its email address. The link works for an hour.</p>
  <p class="small">The link looks like <code>/treasurer/reset?token=…</code> followed by twenty letters and digits.</p>
  <?php else: ?>
  <p>Type the username and we will email a link to choose a new passphrase.</p>
  <?php endif; ?>
  <form method="post" action="/treasurer/forgot" class="stack">
    <label>Username <input name="username" autocomplete="off" required></label>
    <button>Email me a link</button>
  </form>
  <p class="small"><a href="/treasurer">Back to the sign-in</a></p>
</section>
<?php });
}

function post_treasurer_forgot(): never
{
    $username = text('username', 60);
    if ($username !== '') {
        // the email is "sent": nobody here can read it
        update_one('sh_treasurer.staff', ['username' => $username], ['$set' => [
            'reset_token' => bin2hex(random_bytes(10)),
            'reset_at'    => time(),
        ]]);
    }
    page_treasurer_forgot(true);
}

/** The page the emailed link opens. It only looks: is there an account with this token? */
function page_treasurer_reset(string $problem = '', int $status = 200): never
{
    $token   = $_GET['token'] ?? '';
    $account = null;
    if ($token !== '' && $token !== []) {
        try {
            $account = find_one('sh_treasurer.staff', ['reset_token' => $token, 'reset_at' => ['$gt' => time() - 3600]]);
        } catch (Throwable) {
            $account = null;
        }
    }
    if (!$account && $status === 200) {
        $status = 404;
    }
    page('Choose a new passphrase', function () use ($token, $account, $problem) { ?>
<section class="sheet narrow">
  <p class="eyebrow">Treasurer</p>
  <?php if ($account): ?>
  <h1>Choose a new passphrase</h1>
  <p class="done">This link is valid.</p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/treasurer/reset" class="stack">
    <input type="hidden" name="token" value="<?= h(is_string($token) ? $token : '') ?>">
    <label>New passphrase <input name="password" type="password" minlength="8" required></label>
    <button>Save it</button>
  </form>
  <?php else: ?>
  <h1>That link does not work</h1>
  <p class="problem"><?= h($problem ?: 'This link is not valid, or it is more than an hour old.') ?></p>
  <p class="small"><a href="/treasurer/forgot">Ask for a new one</a></p>
  <?php endif; ?>
</section>
<?php }, $status);
}

/** Saving the new passphrase is strict: the token has to be the twenty characters, as text. */
function post_treasurer_reset(): never
{
    $token    = $_POST['token'] ?? '';
    $password = text('password', 200);
    if (!is_string($token) || !preg_match('/^[0-9a-f]{20}$/', $token)) {
        $_GET['token'] = '';
        page_treasurer_reset('The link has to be used whole: twenty letters and digits.', 400);
    }
    $_GET['token'] = $token;
    if (strlen($password) < 8) {
        page_treasurer_reset('A passphrase needs at least eight characters.', 400);
    }
    $found = update_one('sh_treasurer.staff', ['reset_token' => $token, 'reset_at' => ['$gt' => time() - 3600]], [
        '$set'   => ['password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 6])],
        '$unset' => ['reset_token' => '', 'reset_at' => ''],
    ]);
    if (!$found) {
        page_treasurer_reset('', 404);
    }
    redirect('/treasurer?changed=1');
}
