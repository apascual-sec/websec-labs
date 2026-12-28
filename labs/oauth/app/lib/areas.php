<?php
/**
 * Fieldbook's ten apps. Each one signs people in with Aviary ID in its own way, with its own
 * client at the identity server, and each one gets a different part of it wrong.
 */
declare(strict_types=1);

// ---- the front of the house ----------------------------------------------------------------

function page_front(): never
{
    page('Small apps for people who write birds down', function () { ?>
<section class="hero">
  <p class="eyebrow">Built on Aviary</p>
  <h1>Ten small apps for people who write birds down.</h1>
  <p class="lead">Fieldbook is made by four people and a warden. Every app signs you in with your Aviary ID, so there is one password fewer to forget.</p>
</section>
<section class="apps">
  <?php foreach (APPS as $href => [$label, $blurb]): ?>
  <a class="app" href="<?= $href ?>"><h2><?= h($label) ?></h2><p><?= h($blurb) ?></p></a>
  <?php endforeach; ?>
</section>
<?php });
}

function page_team(): never
{
    page('Who we are', function () { ?>
<section class="sheet">
  <p class="eyebrow">Who we are</p>
  <h1>Four people and a warden</h1>
  <table>
    <thead><tr><th>Who</th><th>Does</th><th>Reach them at</th></tr></thead>
    <tbody>
      <tr><td>Odalys Verne</td><td>Curator. Keeps the reference notebook that Pocket ships with.</td><td><code>curator@fieldbook.test</code></td></tr>
      <tr><td>Piet Lindqvist</td><td>Treasurer of the Fieldbook Club. Does not have an Aviary ID and is proud of it.</td><td><code>treasurer@fieldbook.test</code></td></tr>
      <tr><td>Amara Osei</td><td>Records officer. Signs in through the Partners page like every society does.</td><td><code>records@fieldbook.test</code></td></tr>
      <tr><td>Sunniva Holt</td><td>Warden at Gull Marsh. The only name on the wardens' list.</td><td>through Aviary</td></tr>
    </tbody>
  </table>
</section>
<?php });
}

function page_about(): never
{
    $idp = idp();
    page('How signing in works', function () use ($idp) { ?>
<section class="sheet">
  <p class="eyebrow">For the curious</p>
  <h1>How signing in works</h1>
  <p class="lead">None of these apps has passwords of its own, except Connect. They send you to <a href="<?= h($idp) ?>">Aviary ID</a>, the identity server of the Aviary network, and Aviary ID sends you back with something that says who you are.</p>
  <table>
    <thead><tr><th>App</th><th>Its client at Aviary ID</th><th>What comes back</th></tr></thead>
    <tbody>
      <tr><td><a href="/kiosk">Kiosk</a></td><td><code>fieldbook-kiosk</code></td><td>nothing: the kiosk asks for a token of its own</td></tr>
      <tr><td><a href="/lite">Lite</a></td><td><code>fieldbook-lite</code></td><td>an access token, after the <code>#</code></td></tr>
      <tr><td><a href="/m">Pocket</a></td><td><code>fieldbook-mobile</code></td><td>an access token, after the <code>#</code></td></tr>
      <tr><td><a href="/web">Notebook</a></td><td><code>fieldbook-web</code></td><td>a code</td></tr>
      <tr><td><a href="/club">Club</a></td><td><code>fieldbook-club</code></td><td>a code</td></tr>
      <tr><td><a href="/sync">Sync</a></td><td><code>fieldbook-sync</code></td><td>a code, to paste into the tool</td></tr>
      <tr><td><a href="/connect">Connect</a></td><td><code>fieldbook-connect</code></td><td>a code</td></tr>
      <tr><td><a href="/gallery">Gallery</a></td><td><code>fieldbook-gallery</code></td><td>an access token, after the <code>#</code></td></tr>
      <tr><td><a href="/partners">Partners</a></td><td><code>fieldbook-partners</code></td><td>a code, from the server you name</td></tr>
      <tr><td><a href="/console">Wardens</a></td><td><code>fieldbook-console</code></td><td>an ID token, after the <code>#</code></td></tr>
    </tbody>
  </table>
  <p>Aviary ID describes itself at <a href="<?= h($idp) ?>/.well-known/openid-configuration"><code><?= h($idp) ?>/.well-known/openid-configuration</code></a>, and its <a href="<?= h($idp) ?>/developers">developers' page</a> lists the scopes and the API.</p>
</section>
<?php });
}

/** Links to other sites go through here, so that we can count them. */
function page_out(): never
{
    $to = param($_GET, 'to');
    if (!preg_match('#^https?://#i', $to)) {
        problem('No such link', 'That is not the address of a web page.', 400);
    }
    go($to);
}

// ---- a page for the apps that live in the browser -------------------------------------------

function page_kiosk(): never
{
    page('Kiosk', function () { ?>
<section class="sheet narrow">
  <p class="eyebrow">Kiosk</p>
  <h1 id="bird">Bird of the day</h1>
  <p class="lead" id="bird-note">Asking Aviary…</p>
  <p class="small">The kiosk runs on the screen by the door of the reserve hut. It has no keyboard and nobody signs in to it: it asks Aviary for a token of its own.</p>
</section>
<?php }, 200, 'kiosk');
}

function page_lite(): never
{
    page('Lite', function () { ?>
<section class="sheet">
  <p class="eyebrow">Lite</p>
  <h1>Your sightings on one page</h1>
  <p class="lead" id="lite-status">Connect your Aviary ID and your sightings appear here. Nothing is stored by Fieldbook.</p>
  <p><button type="button" id="lite-connect">Connect Aviary ID</button></p>
  <table hidden id="lite-table">
    <thead><tr><th>Day</th><th>Species</th><th>Place</th><th>Note</th></tr></thead>
    <tbody id="lite-rows"></tbody>
  </table>
</section>
<?php }, 200, 'lite');
}

function page_gallery(): never
{
    page('Gallery', function () { ?>
<section class="sheet">
  <p class="eyebrow">Gallery</p>
  <h1>Your albums, as a wall</h1>
  <p class="lead" id="gallery-status">Connect your Aviary ID to hang your albums here.</p>
  <p><button type="button" id="gallery-connect">Connect Aviary ID</button></p>
  <div class="wall" id="gallery-wall"></div>
  <p class="small">Wondering what you photographed? <a href="/out?to=https://en.wikipedia.org/wiki/Bird">Look it up</a> (leaves Fieldbook).</p>
</section>
<?php }, 200, 'gallery');
}

function page_sync(): never
{
    $link = idp() . '/authorize?' . http_build_query(['response_type' => 'code', 'client_id' => 'fieldbook-sync', 'redirect_uri' => cfg('app_url') . '/sync/code', 'scope' => 'openid sightings:read']);
    page('Sync', function () use ($link) { ?>
<section class="sheet">
  <p class="eyebrow">Sync</p>
  <h1>Keep your lists in step</h1>
  <p class="lead">Fieldbook Sync is a small program for your own computer. It copies your Aviary sightings into a folder every night.</p>
  <ol class="steps">
    <li>Run <code>fieldbook-sync</code>. It prints a link.</li>
    <li>Open <a href="<?= h($link) ?>">the link</a>, sign in to Aviary ID and you get a code.</li>
    <li>Paste the code into the program. It exchanges the code for its tokens and keeps them fresh.</li>
  </ol>
  <p class="small">A program on your computer cannot keep a secret, so <code>fieldbook-sync</code> is a public client: it has a <code>client_id</code> and no <code>client_secret</code>. It asks for <code>sightings:read</code> and nothing else.</p>
</section>
<?php });
}

function page_sync_code(): never
{
    $code  = param($_GET, 'code', 80);
    $error = param($_GET, 'error_description', 200);
    page('Sync', function () use ($code, $error) { ?>
<section class="sheet narrow">
  <p class="eyebrow">Sync</p>
  <?php if ($code !== ''): ?>
  <h1>Your code</h1>
  <p>Paste this into Fieldbook Sync. It works once, for five minutes.</p>
  <p class="code"><code><?= h($code) ?></code></p>
  <?php else: ?>
  <h1>No code</h1>
  <p class="problem"><?= h($error !== '' ? $error : 'Aviary ID did not send a code.') ?></p>
  <?php endif; ?>
</section>
<?php });
}

// ---- Pocket: the server takes the app's word for who signed in ------------------------------

function page_m(): never
{
    $who = pass('m');
    page('Pocket', function () use ($who) {
        if ($who): $notes = notebook('m', $who['email']); ?>
<section class="sheet narrow">
  <p class="eyebrow">Pocket · signed in as <?= h($who['email']) ?></p>
  <h1><?= h($notes['name'] !== '' ? $notes['name'] : 'Your notebook') ?></h1>
  <p class="notes"><?= h($notes['body']) ?></p>
  <form method="post" action="/m/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Pocket</p>
  <h1>The notebook that fits a phone</h1>
  <p class="lead" id="m-status">Sign in with your Aviary ID. Pocket never sees your password.</p>
  <p><button type="button" id="m-signin">Sign in with Aviary ID</button></p>
</section>
<?php   endif;
    }, 200, $who ? '' : 'pocket');
}

/** The app in the browser says who signed in and shows the token as proof. */
function post_m_authenticate(): never
{
    $ask   = json_in();
    $email = strtolower(is_string($ask['email'] ?? null) ? trim($ask['email']) : '');
    $token = is_string($ask['token'] ?? null) ? $ask['token'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $token === '') {
        json_out(['ok' => false, 'error' => 'Send email and token.'], 400);
    }
    // the token has to be a real one
    if (!oauth_userinfo($token)) {
        json_out(['ok' => false, 'error' => 'Aviary ID does not know that token.'], 401);
    }
    pass_give('m', ['email' => $email]);
    json_out(['ok' => true, 'go' => '/m']);
}

// ---- Notebook and Club: a code comes back, and the server exchanges it ----------------------

function page_web(): never
{
    $who = pass('web');
    page('Notebook', function () use ($who) {
        if ($who): $notes = notebook('web', $who['sub']); ?>
<section class="sheet narrow">
  <p class="eyebrow">Notebook · signed in as <?= h($who['name'] !== '' ? $who['name'] : $who['email']) ?></p>
  <h1><?= h($notes['name'] !== '' ? $notes['name'] : 'Your field notes') ?></h1>
  <p class="notes"><?= h($notes['body']) ?></p>
  <form method="post" action="/web/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Notebook</p>
  <h1>Field notes that follow you</h1>
  <p class="lead">Your notes are kept under your Aviary ID. Sign in and they are here.</p>
  <p><a class="button" href="/web/login">Sign in with Aviary ID</a></p>
</section>
<?php   endif;
    });
}

function page_web_callback(): never
{
    if (!oauth_state('web')) {
        problem('Sign-in interrupted', 'The answer from Aviary ID does not belong to a sign-in this browser started.', 400, '/web');
    }
    $tokens = oauth_redeem('fieldbook-web', cfg('app_url') . '/web/callback', param($_GET, 'code', 80));
    $person = $tokens ? oauth_userinfo((string) ($tokens['access_token'] ?? '')) : null;
    if (!$person) {
        problem('Sign-in refused', 'Aviary ID did not accept that code.', 400, '/web');
    }
    pass_give('web', ['sub' => (string) $person['sub'], 'email' => (string) ($person['email'] ?? ''), 'name' => (string) ($person['name'] ?? '')]);
    go('/web');
}

function page_club(): never
{
    $who = pass('club');
    page('Club', function () use ($who) {
        if ($who): $notes = notebook('club', $who['email']); ?>
<section class="sheet narrow">
  <p class="eyebrow">Club · signed in as <?= h($who['email']) ?></p>
  <h1><?= h($notes['name'] !== '' ? $notes['name'] : 'Members\' page') ?></h1>
  <p class="notes"><?= h($notes['body']) ?></p>
  <form method="post" action="/club/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Club</p>
  <h1>The Fieldbook Club</h1>
  <p class="lead">Members are on our list by email address. Sign in with an Aviary ID that has the same address and you are in.</p>
  <p><a class="button" href="/club/login">Sign in with Aviary ID</a></p>
</section>
<?php   endif;
    });
}

function page_club_callback(): never
{
    if (!oauth_state('club')) {
        problem('Sign-in interrupted', 'The answer from Aviary ID does not belong to a sign-in this browser started.', 400, '/club');
    }
    $tokens = oauth_redeem('fieldbook-club', cfg('app_url') . '/club/callback', param($_GET, 'code', 80));
    $person = $tokens ? oauth_userinfo((string) ($tokens['access_token'] ?? '')) : null;
    if (!$person || !is_string($person['email'] ?? null)) {
        problem('Sign-in refused', 'Aviary ID did not tell us your email address.', 400, '/club');
    }
    // members are matched by the address Aviary ID reports
    pass_give('club', ['email' => strtolower($person['email'])]);
    go('/club');
}

// ---- Connect: accounts of our own, which can be linked to an Aviary ID ----------------------

function connect_account(): ?array
{
    $who = pass('connect');
    return $who ? row('SELECT * FROM accounts WHERE id = ?', [(int) ($who['id'] ?? 0)]) : null;
}

function page_connect(string $problem = '', int $status = 200): never
{
    $me = connect_account();
    page('Connect', function () use ($me, $problem) {
        if ($me): ?>
<section class="sheet narrow">
  <p class="eyebrow">Connect · <?= h($me['username']) ?></p>
  <h1>Your Fieldbook account</h1>
  <?php if (isset($_GET['linked'])): ?><p class="done">Your Aviary ID is linked. From now on you can sign in with it.</p><?php endif; ?>
  <dl class="facts">
    <div><dt>Username</dt><dd><?= h($me['username']) ?></dd></div>
    <div><dt>Aviary ID</dt><dd><?= $me['aviary_sub'] ? 'linked: <code>' . h($me['aviary_sub']) . '</code>' : 'not linked' ?></dd></div>
  </dl>
  <p class="notes"><?= h($me['note']) ?></p>
  <p><a class="button" href="/connect/link">Link my Aviary ID</a></p>
  <form method="post" action="/connect/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="sheet">
  <p class="eyebrow">Connect</p>
  <h1>A Fieldbook account of your own</h1>
  <p class="lead">Connect accounts have a username and a password. Link your Aviary ID once and you can sign in with that instead.</p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <div class="two">
    <form method="post" action="/connect/join" class="stack">
      <h2>New account</h2>
      <label>Username <input name="username" pattern="[a-z0-9_]{3,20}" autocomplete="off" required></label>
      <label>Password <input name="password" type="password" minlength="8" required></label>
      <button>Create it</button>
    </form>
    <form method="post" action="/connect/login" class="stack">
      <h2>Sign in</h2>
      <label>Username <input name="username" autocomplete="off" required></label>
      <label>Password <input name="password" type="password" required></label>
      <button>Sign in</button>
      <a href="/connect/signin">or sign in with a linked Aviary ID</a>
    </form>
  </div>
</section>
<?php   endif;
    }, $status);
}

function post_connect_join(): never
{
    $username = strtolower(param($_POST, 'username', 20));
    $password = param($_POST, 'password', 200);
    if (!preg_match('/^[a-z0-9_]{3,20}$/', $username) || strlen($password) < 8) {
        page_connect('A username is 3 to 20 small letters, digits or underscores, and a password has at least 8 characters.', 400);
    }
    if (row('SELECT id FROM accounts WHERE username = ?', [$username])) {
        page_connect('That username is taken.', 400);
    }
    q('INSERT INTO accounts (username, password, note) VALUES (?, ?, ?)', [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), 'Nothing in your notebook yet.']);
    pass_give('connect', ['id' => (int) db()->lastInsertId()]);
    go('/connect');
}

function post_connect_login(): never
{
    $account = row('SELECT * FROM accounts WHERE username = ?', [strtolower(param($_POST, 'username', 20))]);
    if (!$account || !password_verify(param($_POST, 'password', 200), $account['password'])) {
        page_connect('That username and password do not match.', 401);
    }
    pass_give('connect', ['id' => (int) $account['id']]);
    go('/connect');
}

/** Linking: whoever arrives here with a code gets the Aviary ID behind it linked to their account. */
function page_connect_callback(): never
{
    $me = connect_account() ?? problem('Sign in first', 'Linking needs a Fieldbook account to link to.', 401, '/connect');
    $tokens = oauth_redeem('fieldbook-connect', cfg('app_url') . '/connect/callback', param($_GET, 'code', 80));
    $person = $tokens ? oauth_userinfo((string) ($tokens['access_token'] ?? '')) : null;
    if (!$person) {
        problem('Linking refused', 'Aviary ID did not accept that code.', 400, '/connect');
    }
    q('UPDATE accounts SET aviary_sub = NULL WHERE aviary_sub = ?', [$person['sub']]);
    q('UPDATE accounts SET aviary_sub = ? WHERE id = ?', [$person['sub'], $me['id']]);
    go('/connect?linked=1');
}

function page_connect_signin_callback(): never
{
    if (!oauth_state('connect')) {
        problem('Sign-in interrupted', 'The answer from Aviary ID does not belong to a sign-in this browser started.', 400, '/connect');
    }
    $tokens  = oauth_redeem('fieldbook-connect', cfg('app_url') . '/connect/signin/callback', param($_GET, 'code', 80));
    $person  = $tokens ? oauth_userinfo((string) ($tokens['access_token'] ?? '')) : null;
    $account = $person ? row('SELECT id FROM accounts WHERE aviary_sub = ?', [$person['sub']]) : null;
    if (!$account) {
        problem('No account', 'No Fieldbook account is linked to that Aviary ID.', 403, '/connect');
    }
    pass_give('connect', ['id' => (int) $account['id']]);
    go('/connect');
}

/** Signs one of the lab's own visitors in to Connect, from a link nobody else can write. */
function page_connect_visit(): never
{
    $who     = param($_GET, 'who', 40);
    $account = row('SELECT id FROM accounts WHERE username = ?', [$who]);
    if (!$account || !hash_equals(hash_hmac('sha256', 'app|' . $who, app('secrets', 'visit_key')), param($_GET, 'pass'))) {
        problem('Not found', 'There is nothing here.', 404);
    }
    pass_give('connect', ['id' => (int) $account['id']]);
    go('/connect');
}

// ---- Partners: every society brings its own identity server ---------------------------------

function page_partners(): never
{
    $who = pass('partners');
    page('Partners', function () use ($who) {
        if ($who): $notes = notebook('partners', $who['email']); ?>
<section class="sheet narrow">
  <p class="eyebrow">Partners · signed in as <?= h($who['email']) ?> · by <?= h($who['issuer']) ?></p>
  <h1><?= h($notes['name'] !== '' ? $notes['name'] : 'Your society\'s page') ?></h1>
  <p class="notes"><?= h($notes['body']) ?></p>
  <form method="post" action="/partners/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Partners</p>
  <h1>Sign in with your society's server</h1>
  <p class="lead">County societies run their own identity servers, most of them a copy of Aviary ID. Tell us where yours is and we will ask it who you are.</p>
  <form method="get" action="/partners/login" class="stack">
    <label>Your identity server <input name="issuer" value="<?= h(idp()) ?>" required></label>
    <button>Continue</button>
  </form>
  <p class="small">We read <code>/.well-known/openid-configuration</code> from that address and follow what it says.</p>
</section>
<?php   endif;
    });
}

function page_partners_login(): never
{
    $issuer = rtrim(param($_GET, 'issuer', 300), '/');
    if (!preg_match('#^https?://[^\s/]+#i', $issuer)) {
        problem('No such server', 'An identity server has an address that starts with http:// or https://.', 400, '/partners');
    }
    $found = http_json('GET', $issuer . '/.well-known/openid-configuration');
    foreach (['authorization_endpoint', 'token_endpoint', 'userinfo_endpoint'] as $name) {
        if (!is_string($found[$name] ?? null) || !preg_match('#^https?://#i', $found[$name])) {
            problem('No such server', 'That address did not answer with an OpenID configuration.', 502, '/partners');
        }
    }
    if (rtrim((string) ($found['issuer'] ?? ''), '/') !== $issuer) {
        problem('Issuer mismatch', 'The server at that address says it is somebody else.', 502, '/partners');
    }
    oauth_start('partners', 'fieldbook-partners', cfg('app_url') . '/partners/callback', 'openid email', true, $found['authorization_endpoint'],
                ['issuer' => $issuer, 'token' => $found['token_endpoint'], 'userinfo' => $found['userinfo_endpoint']]);
}

function page_partners_callback(): never
{
    $started = oauth_state('partners') ?? problem('Sign-in interrupted', 'The answer does not belong to a sign-in this browser started.', 400, '/partners');
    $tokens  = oauth_redeem('fieldbook-partners', cfg('app_url') . '/partners/callback', param($_GET, 'code', 200), (string) $started['token']);
    $person  = $tokens ? oauth_userinfo((string) ($tokens['access_token'] ?? ''), (string) $started['userinfo']) : null;
    if (!$person || !is_string($person['email'] ?? null) || !filter_var($person['email'], FILTER_VALIDATE_EMAIL)) {
        problem('Sign-in refused', 'Your identity server did not tell us your email address.', 400, '/partners');
    }
    pass_give('partners', ['email' => strtolower($person['email']), 'issuer' => (string) $started['issuer']]);
    go('/partners');
}

// ---- Wardens: an ID token comes back, and the server checks its signature -------------------

function page_console(): never
{
    $who = pass('console');
    page('Wardens', function () use ($who) {
        if ($who): ?>
<section class="sheet narrow">
  <p class="eyebrow">Wardens' console · <?= h($who['name']) ?></p>
  <h1>Gull Marsh, this week</h1>
  <table>
    <thead><tr><th>Day</th><th>On the reserve</th></tr></thead>
    <tbody>
      <tr><td>Monday</td><td>Reed cutting, north bed. Hide 2 closed.</td></tr>
      <tr><td>Wednesday</td><td>School visit, 10 to 12.</td></tr>
      <tr><td>Saturday</td><td>Ringing at first light, if the wind drops.</td></tr>
    </tbody>
  </table>
  <p class="notes">The padlock on the ringing hut was changed. The new combination: <?= h(app('flags', 'audience')) ?></p>
  <form method="post" action="/console/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Wardens' console</p>
  <h1>For the people on the wardens' list</h1>
  <p class="lead" id="console-status">Sign in with your Aviary ID. The console checks the signature of what Aviary ID sends back.</p>
  <p><button type="button" id="console-signin">Sign in with Aviary ID</button></p>
</section>
<?php   endif;
    }, 200, $who ? '' : 'console');
}

function post_console_authenticate(): never
{
    $ask    = json_in();
    $jwks   = http_json('GET', idp() . '/jwks.json') ?? json_out(['ok' => false, 'error' => 'Aviary ID is not answering.'], 502);
    $claims = jwt_verified(is_string($ask['id_token'] ?? null) ? $ask['id_token'] : '', $jwks);
    // signed by Aviary ID, and not expired
    if (!$claims || ($claims['iss'] ?? '') !== idp()) {
        json_out(['ok' => false, 'error' => 'That is not an ID token signed by Aviary ID.'], 401);
    }
    $warden = row('SELECT name FROM staff WHERE sub = ?', [(string) ($claims['sub'] ?? '')]);
    if (!$warden) {
        json_out(['ok' => false, 'error' => 'That Aviary ID is not on the wardens\' list.'], 403);
    }
    pass_give('console', ['sub' => (string) $claims['sub'], 'name' => $warden['name']]);
    json_out(['ok' => true, 'go' => '/console']);
}

// ---- the scripts of the apps that live in the browser ---------------------------------------

/** The kiosk's script. It carries the kiosk's own client_id and client_secret, as the kiosk needs them. */
function asset_kiosk(): never
{
    header('Content-Type: application/javascript; charset=utf-8');
    $client = json_encode(['id' => 'fieldbook-kiosk', 'secret' => app('clients', 'fieldbook-kiosk'), 'scope' => 'bird:today']);
    echo <<<JS
// Kiosk: bird of the day. Nobody signs in to the kiosk, so it asks Aviary for a token of its own.
(function () {
  'use strict';
  const idp = document.body.dataset.idp;
  const client = $client;

  async function birdOfTheDay() {
    const form = new URLSearchParams({ grant_type: 'client_credentials', client_id: client.id, client_secret: client.secret, scope: client.scope });
    const token = await (await fetch(idp + '/token', { method: 'POST', body: form })).json();
    const bird = await (await fetch(idp + '/api/bird-of-the-day', { headers: { Authorization: 'Bearer ' + token.access_token } })).json();
    document.getElementById('bird').textContent = bird.species;
    document.getElementById('bird-note').textContent = bird.note;
  }
  birdOfTheDay().catch(function () {
    document.getElementById('bird-note').textContent = 'Aviary is not answering. The birds are still out there.';
  });
})();

JS;
    exit;
}
