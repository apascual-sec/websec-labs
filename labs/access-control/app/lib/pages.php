<?php
/** Callsheet: the pages on a volunteer's menu, and the doors they lead to. */
declare(strict_types=1);

// ---- the front door -----------------------------------------------------------------------
function page_landing(): void
{
    page('Crew portal', function () { ?>
<section class="poster">
  <p class="kicker">The Lantern Theatre presents</p>
  <h1 class="huge">Everyone who makes the show, on one sheet</h1>
  <p class="lead">Call times, the rota, props, the lighting desk and the box office, for the volunteers, crew and stage managers of a 240-seat house.</p>
  <p><a class="button" href="/join">Join as a volunteer</a> <a class="button plain" href="/login">Sign in</a></p>
</section>
<section class="season">
  <article><p class="kicker">Now playing</p><h2>The Winter's Tale</h2><p>Until the end of January. Half-hour call at 7.</p></article>
  <article><p class="kicker">In rehearsal</p><h2>Two Hands, One Set</h2><p>Opens in March. Get-in on the 2nd.</p></article>
  <article><p class="kicker">Always wanted</p><h2>Ushers and dressers</h2><p>No experience needed. Biscuits provided.</p></article>
</section>
<?php });
}

function page_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /api/\nDisallow: /backstage/office-admin\n";
}

function page_login(?string $error = null): void
{
    if (me()) {
        redirect('/callboard');
    }
    page('Sign in', function () use ($error) { ?>
<section class="ticket narrow">
  <h1>Sign in</h1>
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/login" class="stack">
    <label>Username <input name="username" autocomplete="username" required autofocus></label>
    <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
    <button class="button">Sign in</button>
  </form>
  <p class="dim">Not on the sheet yet? <a href="/join">Join as a volunteer</a>.</p>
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
    redirect('/callboard');
}

function page_join(?string $error = null): void
{
    if (me()) {
        redirect('/callboard');
    }
    page('Join', function () use ($error) { ?>
<section class="ticket narrow">
  <h1>Join as a volunteer</h1>
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/join" class="stack">
    <label>Your name <input name="name" maxlength="40" required value="<?= h(input('name', 40)) ?>"></label>
    <label>Username <input name="username" pattern="[a-z0-9_]{3,20}" autocomplete="username" required value="<?= h(input('username', 20)) ?>"><small>3 to 20 lower-case letters, digits or _</small></label>
    <label>Password <input name="password" type="password" minlength="6" autocomplete="new-password" required></label>
    <button class="button">Put me on the sheet</button>
  </form>
  <p class="dim">Already on it? <a href="/login">Sign in</a>.</p>
</section>
<?php }, $error ? 422 : 200);
}

function post_join(): void
{
    $username = strtolower(input('username', 20));
    $password = input('password', 100);
    $name     = input('name', 40);
    if (!preg_match('/^[a-z0-9_]{3,20}$/', $username)) {
        page_join('Pick a username of 3 to 20 lower-case letters, digits or underscores.');
    }
    if (strlen($password) < 6 || $name === '') {
        page_join('A name and a password of six characters or more, please.');
    }
    if (row('SELECT 1 FROM members WHERE username = ?', [$username]) !== null) {
        page_join('That username is taken.');
    }
    q('INSERT INTO members (username, password, name, role, clearance, joined) VALUES (?, ?, ?, ?, 1, ?)',
      [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 5]), $name, 'volunteer', date('Y')]);
    $id = (int) db()->lastInsertId();
    q('INSERT INTO shifts (member_id, day, slot, task) VALUES (?, ?, ?, ?), (?, ?, ?, ?)',
      [$id, 'Saturday', 'Matinee', 'Front of house: tear tickets', $id, 'Sunday', 'Evening', 'Sell programmes in the foyer']);
    sign_in(row('SELECT * FROM members WHERE id = ?', [$id]));
    redirect('/callboard');
}

function post_logout(): void
{
    sign_out();
    redirect('/');
}

function page_handbook(): void
{
    page('Handbook', function () { ?>
<p class="kicker">Read this before your first shift</p>
<h1>Volunteer handbook</h1>
<section class="ticket prose">
  <h2>Who is who</h2>
  <p>Volunteers usher, sell programmes and help with the get-out. Crew run the show from the wings. Stage managers run the crew and the rota. The finance desk pays everyone. The directors choose the season.</p>
  <h2>Getting promoted</h2>
  <p>After a few shifts a stage manager can make you crew. They open <em>Crew, Promote</em>, pick your name, check the details on a confirmation screen, and the third screen saves it. Crew get the green room.</p>
  <h2>The front door</h2>
  <p>Everything on this site goes through the gateway at the theatre's front door. The gateway keeps the vault shut, whoever asks, and it is what signs directors in to their office: it checks them against the single sign-on and tells the office who they are.</p>
  <h2>The box office</h2>
  <p>The till is only shown to the machines on the box-office network. If you are helping at the counter, use the counter's computer.</p>
  <h2>Clearance</h2>
  <p>Some rooms need a clearance level: 1 for the foyer, 2 for the wings, 3 for the props store, 4 for the fly floor. A stage manager sets yours.</p>
</section>
<?php });
}

// ---- the menu -----------------------------------------------------------------------------
function page_callboard(): void
{
    $me = need();
    page('Callboard', function () use ($me) { ?>
<p class="kicker">Tonight · The Winter's Tale</p>
<h1>Callboard</h1>
<div class="two">
  <section class="ticket">
    <h2>Calls</h2>
    <ul class="lines">
      <li><strong>5.30</strong> Stage management and crew</li>
      <li><strong>6.15</strong> Front of house briefing in the foyer</li>
      <li><strong>7.00</strong> The half. Doors open.</li>
      <li><strong>7.30</strong> Curtain up</li>
    </ul>
  </section>
  <section class="ticket">
    <h2>You</h2>
    <p><?= h($me['name']) ?> <span class="stamp"><?= h($me['role']) ?></span> clearance <?= (int) $me['clearance'] ?></p>
    <p class="dim">Your menu shows the rooms for your role. Stage managers, the finance desk and the directors have a few more.</p>
    <p><a href="/rota">Your shifts</a> · <a href="/profile">Your details</a></p>
  </section>
</div>
<?php });
}

function page_rota(): void
{
    $me     = need();
    $shifts = rows('SELECT * FROM shifts WHERE member_id = ? ORDER BY id', [$me['id']]);
    page('Rota', function () use ($shifts) { ?>
<h1>Your shifts</h1>
<section class="ticket">
  <table>
    <thead><tr><th>Day</th><th>Show</th><th>Job</th></tr></thead>
    <tbody><?php foreach ($shifts as $shift): ?><tr><td><?= h($shift['day']) ?></td><td><?= h($shift['slot']) ?></td><td><?= h($shift['task']) ?></td></tr><?php endforeach; ?></tbody>
  </table>
  <p class="dim">Swaps go through the stage managers, who keep the whole rota at the rota desk.</p>
</section>
<?php });
}

/** The rota desk: an older tool that came with the building. It goes by the badge. */
function page_rota_manage(): void
{
    need();
    $badge = is_string($_COOKIE['cs_role'] ?? null) ? $_COOKIE['cs_role'] : '';
    if (!in_array($badge, ['manager', 'director'], true)) {
        refuse(403, 'The rota desk is for stage managers. Your badge says: ' . ($badge === '' ? 'nothing' : $badge) . '.');
    }
    $shifts = rows('SELECT s.*, m.name FROM shifts s JOIN members m ON m.id = s.member_id ORDER BY s.id LIMIT 40');
    page('Rota desk', function () use ($shifts) { ?>
<p class="kicker">Stage management</p>
<h1>Rota desk</h1>
<section class="ticket">
  <h3>Master PIN for the rota terminal in the prompt corner</h3>
  <p class="code"><?= h(secret('cookie')) ?></p>
  <table>
    <thead><tr><th>Who</th><th>Day</th><th>Show</th><th>Job</th></tr></thead>
    <tbody><?php foreach ($shifts as $shift): ?><tr><td><?= h($shift['name']) ?></td><td><?= h($shift['day']) ?></td><td><?= h($shift['slot']) ?></td><td><?= h($shift['task']) ?></td></tr><?php endforeach; ?></tbody>
  </table>
</section>
<?php });
}

function page_props(): void
{
    $me = need();
    if ((int) $me['clearance'] < 3) {
        refuse(403, 'The props store needs clearance 3. Yours is ' . (int) $me['clearance'] . '.');
    }
    page('Props', function () { ?>
<p class="kicker">Clearance 3</p>
<h1>Props store</h1>
<section class="ticket">
  <ul class="lines">
    <li>One bear (costume), slightly moth-eaten</li>
    <li>Fourteen goblets, pewter effect</li>
    <li>A statue that has to stand very still</li>
  </ul>
  <h3>Key safe by the props store door</h3>
  <p class="code"><?= h(secret('clearance')) ?></p>
</section>
<?php });
}

function page_profile(): void
{
    $me = need();
    page('Profile', function () use ($me) { ?>
<h1>Your details</h1>
<div class="two">
  <section class="ticket">
    <form id="profile" class="stack">
      <label>Name <input name="name" maxlength="40" value="<?= h($me['name']) ?>" required></label>
      <label>Phone <input name="phone" maxlength="20" value="<?= h($me['phone']) ?>"></label>
      <label>About you <input name="bio" maxlength="140" value="<?= h($me['bio']) ?>"></label>
      <button class="button">Save</button>
    </form>
  </section>
  <section class="ticket">
    <h2>Your record</h2>
    <p class="dim">What the theatre holds about you, as the portal's API gives it.</p>
    <pre id="record" data-src="/api/me">Loading…</pre>
  </section>
</div>
<?php });
}

function page_lighting(): void
{
    $me      = need();
    $manager = is_role($me, 'manager', 'director');
    page('Lighting', function () use ($manager) { ?>
<h1>Lighting desk</h1>
<section class="ticket narrow">
  <p>The desk locks itself during a show. If it locks with the house lights down, a stage manager can ask for the override code.</p>
  <form method="post" action="/lighting/override">
    <button class="button"<?= $manager ? '' : ' disabled' ?>>Show the override code</button>
    <?php if (!$manager): ?><p class="dim">Stage managers only.</p><?php endif; ?>
  </form>
</section>
<?php });
}

/** The button on the lighting page posts here, so the check is on POST. */
function any_lighting_override(): void
{
    $me = need();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !is_role($me, 'manager', 'director')) {
        refuse(403, 'Only stage managers can ask for the override code.');
    }
    page('Override code', function () { ?>
<p class="kicker">Lighting desk</p>
<h1>Override code</h1>
<section class="ticket narrow">
  <p>Type this at the desk, then press Clear twice.</p>
  <p class="code"><?= h(secret('verb')) ?></p>
</section>
<?php });
}

function page_boxoffice(): void
{
    need();
    page('Box office', function () { ?>
<h1>Box office</h1>
<section class="ticket narrow">
  <p>Tonight: 212 sold, 28 left, 6 returns expected.</p>
  <p><a class="button" href="/boxoffice/till">Open the till</a></p>
  <p class="dim">The till only opens on the counter's computer.</p>
</section>
<?php });
}

/** Where the request comes from. Behind the gateway, the visitor's address is in X-Forwarded-For. */
function client_ip(): string
{
    foreach ($GLOBALS['headers'] ?? [] as $name => $value) {
        if (strcasecmp($name, 'X-Forwarded-For') === 0) {
            return trim(explode(',', $value)[0]);
        }
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

function page_till(): void
{
    need();
    $from = client_ip();
    if (!str_starts_with($from, '10.13.0.')) {
        refuse(403, 'The till only opens on the box-office network (10.13.0.0/24). You are coming from ' . mb_substr($from, 0, 60) . '.');
    }
    page('Till', function () { ?>
<p class="kicker">Box-office network</p>
<h1>Till</h1>
<section class="ticket narrow">
  <p>Float: £150 in the drawer at the half.</p>
  <h3>Drawer code</h3>
  <p class="code"><?= h(secret('network')) ?></p>
</section>
<?php });
}

function page_greenroom(): void
{
    $me = need();
    if (is_role($me, 'volunteer')) {
        refuse(403, 'The green room is for crew. A stage manager can promote you after a few shifts.');
    }
    page('Green room', function () { ?>
<p class="kicker">Crew only</p>
<h1>Green room</h1>
<section class="ticket narrow">
  <p>Kettle on the left. The sofa belongs to whoever has the longest scene change.</p>
  <h3>Door keypad</h3>
  <p class="code"><?= h(secret('promote')) ?></p>
</section>
<?php });
}

function page_members(): void
{
    need();
    page('Members', function () { ?>
<h1>Members</h1>
<section class="ticket" id="members" data-src="/api/v2/members">
  <p class="dim">Loading the company…</p>
</section>
<?php });
}

// ---- promotions: three screens ------------------------------------------------------------
function page_promote(): void
{
    $me = need();
    if (!is_role($me, 'manager', 'director')) {
        refuse(403, 'Only stage managers can promote.');
    }
    $volunteers = rows("SELECT username, name FROM members WHERE role = 'volunteer' ORDER BY name");
    page('Promote', function () use ($volunteers) { ?>
<p class="kicker">Promote · 1 of 3</p>
<h1>Who is ready for the wings?</h1>
<section class="ticket narrow">
  <form method="get" action="/crew/promote/confirm" class="stack">
    <label>Volunteer <select name="username"><?php foreach ($volunteers as $person): ?><option value="<?= h($person['username']) ?>"><?= h($person['name']) ?></option><?php endforeach; ?></select></label>
    <button class="button">Next</button>
  </form>
</section>
<?php });
}

function page_promote_confirm(): void
{
    $me = need();
    if (!is_role($me, 'manager', 'director')) {
        refuse(403, 'Only stage managers can promote.');
    }
    $person = row('SELECT username, name FROM members WHERE username = ?', [input('username', 20, $_GET)]) ?? refuse(404, 'Nobody by that username.');
    page('Promote', function () use ($person) { ?>
<p class="kicker">Promote · 2 of 3</p>
<h1>Make <?= h($person['name']) ?> crew?</h1>
<section class="ticket narrow">
  <form method="post" action="/crew/promote/done" class="stack">
    <input type="hidden" name="username" value="<?= h($person['username']) ?>">
    <input type="hidden" name="role" value="crew">
    <button class="button">Yes, promote</button>
  </form>
</section>
<?php });
}

/**
 * The third screen. Nobody gets here without passing the first two, which check the stage
 * manager. To be sure nobody skips the confirmation, the request must come from that screen.
 */
function post_promote_done(): void
{
    need();
    $from = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
    if (rtrim($from, '/') !== '/crew/promote/confirm') {
        refuse(403, 'Promotions are saved from the confirmation screen (/crew/promote/confirm). This request came from somewhere else.');
    }
    $person = row('SELECT * FROM members WHERE username = ?', [strtolower(input('username', 20))]) ?? refuse(404, 'Nobody by that username.');
    if (input('role', 10) !== 'crew') {
        refuse(422, 'Stage managers can make crew. Other roles are for the directors to give.');
    }
    if ($person['role'] === 'volunteer') {
        q("UPDATE members SET role = 'crew', clearance = MAX(clearance, 2) WHERE id = ?", [$person['id']]);
    }
    page('Promoted', function () use ($person) { ?>
<p class="kicker">Promote · 3 of 3</p>
<h1><?= h($person['name']) ?> is crew</h1>
<section class="ticket narrow"><p>They will see the green room the next time they open the portal.</p></section>
<?php });
}
