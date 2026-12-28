<?php
/** Gatefold: the club's pages, the rooms and their staff doors. */
declare(strict_types=1);

// ---- the front door -----------------------------------------------------------------------
function page_landing(): void
{
    page('Record club', function () { ?>
<section class="cover">
  <div>
    <p class="tag">Record club · est. 2015</p>
    <h1>Ten rooms, one membership, and a pass for every door.</h1>
    <p class="lead">Listen, swap, order a pressing, catch the Sunday show. Each room of the club hands you a signed pass and checks it in its own way.</p>
    <p><a class="button" href="/join">Join the club</a> <a class="button line" href="/login">Sign in</a></p>
  </div>
  <div class="record" aria-hidden="true"><span></span></div>
</section>
<?php });
}

function page_login(?string $error = null): void
{
    if (me()) {
        redirect('/lobby');
    }
    page('Sign in', function () use ($error) { ?>
<section class="sleeve narrow">
  <h1>Sign in</h1>
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/login" class="stack">
    <label>Username <input name="username" autocomplete="username" required autofocus></label>
    <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
    <button class="button">Sign in</button>
  </form>
  <p class="dim">No card yet? <a href="/join">Join the club</a>.</p>
</section>
<?php }, $error ? 422 : 200);
}

function post_login(): void
{
    $member = row('SELECT * FROM members WHERE username = ?', [strtolower(input('username', 20))]);
    if ($member === null || !password_verify(input('password', 100), $member['password'])) {
        page_login('That username and password do not match.');
    }
    sign_in($member);
    redirect('/lobby');
}

function page_join(?string $error = null): void
{
    if (me()) {
        redirect('/lobby');
    }
    page('Join', function () use ($error) { ?>
<section class="sleeve narrow">
  <h1>Join the club</h1>
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/join" class="stack">
    <label>Username <input name="username" pattern="[a-z0-9_]{3,20}" autocomplete="username" required value="<?= h(input('username', 20)) ?>"><small>3 to 20 lower-case letters, digits or _</small></label>
    <label>Password <input name="password" type="password" minlength="6" autocomplete="new-password" required></label>
    <button class="button">Press my card</button>
  </form>
  <p class="dim">Already a member? <a href="/login">Sign in</a>.</p>
</section>
<?php }, $error ? 422 : 200);
}

function post_join(): void
{
    $username = strtolower(input('username', 20));
    $password = input('password', 100);
    if (!preg_match('/^[a-z0-9_]{3,20}$/', $username)) {
        page_join('Pick a username of 3 to 20 lower-case letters, digits or underscores.');
    }
    if (strlen($password) < 6) {
        page_join('A password of six characters or more, please.');
    }
    if (row('SELECT 1 FROM members WHERE username = ?', [$username]) !== null) {
        page_join('That username is taken.');
    }
    q('INSERT INTO members (username, password, joined) VALUES (?, ?, ?)', [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 5]), date('Y')]);
    sign_in(row('SELECT * FROM members WHERE id = ?', [(int) db()->lastInsertId()]));
    redirect('/lobby');
}

function post_logout(): void
{
    sign_out();
    redirect('/');
}

function page_lobby(): void
{
    need();
    page('Rooms', function () { ?>
<p class="tag">Side A</p>
<h1>The rooms</h1>
<p class="lead">Every room hands you a pass and has a staff door. The passes say you are a member.</p>
<ol class="rooms">
  <?php $number = 0; foreach (ROOMS as $slug => [$title, $year, $blurb]): $number++; ?>
  <li><a href="/room/<?= $slug ?>"><span class="no"><?= sprintf('%02d', $number) ?></span><strong><?= h($title) ?></strong><span class="year"><?= $year ?></span><p><?= h($blurb) ?></p></a></li>
  <?php endforeach; ?>
</ol>
<?php });
}

// ---- a room -------------------------------------------------------------------------------
function room_or_404(string $slug): array
{
    return ROOMS[$slug] ?? not_found();
}

function pretty(array $data): string
{
    return (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function page_room(string $slug): void
{
    need();
    [$title, $year, $blurb] = room_or_404($slug);
    $pass  = is_string($_COOKIE['gf_pass_' . $slug] ?? null) ? $_COOKIE['gf_pass_' . $slug] : '';
    $parts = null;
    try {
        $parts = $pass === '' ? null : jwt_split($pass);
    } catch (JwtError) {
        $parts = null;
    }
    $number = array_search($slug, array_keys(ROOMS), true) + 1;
    page($title, function () use ($slug, $title, $year, $blurb, $pass, $parts, $number) { ?>
<p class="tag">Room <?= sprintf('%02d', $number) ?> · opened <?= $year ?></p>
<h1><?= h($title) ?></h1>
<p class="lead"><?= h($blurb) ?></p>
<div class="two">
  <section class="sleeve">
    <h2>Your pass</h2>
    <?php if ($parts): ?>
    <p class="token" data-token="<?= h($pass) ?>"><?= h($pass) ?></p>
    <div class="decoded">
      <div><h3>Header</h3><pre><?= h(pretty($parts[0])) ?></pre></div>
      <div><h3>Claims</h3><pre><?= h(pretty($parts[1])) ?></pre></div>
    </div>
    <?php else: ?>
    <p class="dim">You have no pass for this room yet.</p>
    <?php endif; ?>
    <form method="post" action="/room/<?= $slug ?>/pass"><button class="button"><?= $parts ? 'Get a fresh pass' : 'Get a pass' ?></button></form>
    <?php if ($slug === 'boxoffice'): ?><p class="dim">Anyone can check a ticket with the box office's <a href="/room/boxoffice/public.pem">public key</a>.</p><?php endif; ?>
    <?php if ($slug === 'tourbus'): ?><p class="dim">The bus publishes its <a href="/room/tourbus/jwks.json">key set</a>, and every pass points at it.</p><?php endif; ?>
    <?php if ($slug === 'backstage'): ?><p class="dim">Backstage passes are signed with the <a href="/.well-known/jwks.json">club key</a>, like everything the club itself hands out.</p><?php endif; ?>
  </section>
  <section class="sleeve">
    <h2>The staff door</h2>
    <p>It opens for a pass whose <code>role</code> is <code>staff</code>. Show a pass in the <code>Authorization</code> header, or let the door read the one in your <code>gf_pass_<?= $slug ?></code> cookie.</p>
    <p><a class="button line" href="/room/<?= $slug ?>/staff">Knock with my pass</a></p>
    <form id="bench" data-door="/api/<?= $slug ?>/staff" class="stack">
      <label>Or knock with this one <textarea name="pass" rows="5" spellcheck="false" placeholder="eyJ..."></textarea></label>
      <button class="button">Knock</button>
    </form>
    <pre id="answer" hidden></pre>
    <p class="dim"><code>curl -H "Authorization: Bearer $PASS" <?= h(cfg('app_url')) ?>/api/<?= $slug ?>/staff</code></p>
  </section>
</div>
<?php });
}

function post_pass(string $slug): void
{
    $me = need();
    room_or_404($slug);
    setcookie('gf_pass_' . $slug, issue_pass($slug, $me), ['path' => '/', 'samesite' => 'Lax']);
    redirect('/room/' . $slug);
}

/** Knocks on a staff door with the pass in the request. Returns [status, what the door says]. */
function knock(string $slug): array
{
    $pass = '';
    foreach (getallheaders() as $name => $value) {
        if (strcasecmp($name, 'Authorization') === 0 && preg_match('/^Bearer\s+(\S+)$/i', trim($value), $found)) {
            $pass = $found[1];
        }
    }
    if ($pass === '' && is_string($_COOKIE['gf_pass_' . $slug] ?? null)) {
        $pass = $_COOKIE['gf_pass_' . $slug];
    }
    if ($pass === '') {
        return [401, ['error' => 'No pass. Send one as "Authorization: Bearer <pass>", or get one in the room.']];
    }
    try {
        $claims = check_pass($slug, $pass);
    } catch (JwtError $problem) {
        return [401, ['error' => $problem->getMessage()]];
    }
    $who = is_scalar($claims['sub'] ?? null) ? mb_substr((string) $claims['sub'], 0, 40) : 'somebody';
    if (($claims['role'] ?? null) !== 'staff') {
        return [403, ['error' => 'This pass is for ' . $who . ', role ' . mb_substr((string) json_encode($claims['role'] ?? null), 0, 40) . '. The staff door opens for staff.']];
    }
    return [200, ['room' => $slug, 'welcome' => $who, 'behind_the_door' => secret($slug)]];
}

function api_staff(string $slug): void
{
    if (!isset(ROOMS[$slug])) {
        json_out(['error' => 'No such room.'], 404);
    }
    [$status, $said] = knock($slug);
    json_out($said, $status);
}

function page_staff(string $slug): void
{
    [$title] = room_or_404($slug);
    [$status, $said] = knock($slug);
    page($title . ' · staff door', function () use ($slug, $title, $status, $said) { ?>
<p class="tag"><?= h($title) ?> · staff door</p>
<?php if ($status === 200): ?>
<h1>Come in, <?= h($said['welcome']) ?>.</h1>
<section class="sleeve narrow">
  <h3>What the room keeps behind the door</h3>
  <p class="prize"><?= h($said['behind_the_door']) ?></p>
</section>
<?php else: ?>
<h1>The door stays shut.</h1>
<section class="sleeve narrow">
  <p class="flash"><?= h($said['error']) ?></p>
  <p><a class="button line" href="/room/<?= $slug ?>">Back to the room</a></p>
</section>
<?php endif; ?>
<?php }, $status);
}

// ---- keys the club publishes --------------------------------------------------------------
function file_boxoffice_pem(): void
{
    header('Content-Type: application/x-pem-file');
    echo key_file('boxoffice/public.pem');
}

function file_tourbus_jwks(): void
{
    json_out(['keys' => [pem_to_jwk(key_file('tourbus/public.pem'), 'bus-1')]]);
}

function file_club_jwks(): void
{
    json_out(['keys' => [pem_to_jwk(key_file('club/public.pem'), 'club-1')]]);
}

// ---- the fan club -------------------------------------------------------------------------
function page_fanclub(): void
{
    need();
    $badge = is_string($_COOKIE['gf_badge'] ?? null) ? $_COOKIE['gf_badge'] : '';
    $parts = null;
    try {
        $parts = $badge === '' ? null : jwt_split($badge);
    } catch (JwtError) {
        $parts = null;
    }
    page('Fan club', function () use ($badge, $parts) { ?>
<p class="tag">Side B</p>
<h1>Fan club</h1>
<p class="lead">Pick the part you play and wear the badge. Badges are signed with the club key, so any venue the club works with can check them.</p>
<div class="two">
  <section class="sleeve">
    <h2>Your badge</h2>
    <form method="post" action="/fanclub/badge" class="stack">
      <label>I am a <select name="title"><option value="listener">Listener</option><option value="collector">Collector</option><option value="dj">DJ</option></select></label>
      <button class="button">Print my badge</button>
    </form>
  </section>
  <section class="sleeve">
    <h2>What it says</h2>
    <?php if ($parts): ?>
    <p class="token" data-token="<?= h($badge) ?>"><?= h($badge) ?></p>
    <div class="decoded">
      <div><h3>Header</h3><pre><?= h(pretty($parts[0])) ?></pre></div>
      <div><h3>Claims</h3><pre><?= h(pretty($parts[1])) ?></pre></div>
    </div>
    <?php else: ?>
    <p class="dim">No badge yet.</p>
    <?php endif; ?>
  </section>
</div>
<?php });
}

function post_badge(): void
{
    $me = need();
    // The form offers three titles.
    $title = strtolower(input('title', 20));
    if (!preg_match('/^[a-z][a-z ]{1,19}$/', $title)) {
        refuse(422, 'A title is a word or two, in letters.');
    }
    setcookie('gf_badge', issue_badge($me, $title), ['path' => '/', 'samesite' => 'Lax']);
    redirect('/fanclub');
}
