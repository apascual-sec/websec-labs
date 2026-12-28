<?php
/** Callsheet: the API, and the rooms that are not on a volunteer's menu. */
declare(strict_types=1);

// ---- API ------------------------------------------------------------------------------------
function api_need(): array
{
    return me() ?? json_out(['error' => 'Sign in first.'], 401);
}

const RECORD = ['id', 'username', 'name', 'phone', 'bio', 'role', 'clearance', 'joined'];

function api_me(): void
{
    $me = api_need();
    $me['id'] = (int) $me['id'];
    $me['clearance'] = (int) $me['clearance'];
    json_out(array_intersect_key($me, array_flip(RECORD)));
}

/**
 * Saves the profile form. The form sends name, phone and bio, and a new field should not need
 * a change here every time, so everything in the request is saved, except the four fields that
 * matter: id, username, password and role.
 */
function api_me_update(): void
{
    $me   = api_need();
    $sent = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($sent)) {
        json_out(['error' => 'Send a JSON object.'], 400);
    }
    $columns = array_column(rows('PRAGMA table_info(members)'), 'name');
    foreach ($sent as $field => $value) {
        if (!in_array($field, $columns, true) || in_array($field, ['id', 'username', 'password', 'role'], true) || !is_scalar($value)) {
            continue;
        }
        q("UPDATE members SET \"$field\" = ? WHERE id = ?", [is_int($value) ? $value : mb_substr((string) $value, 0, 300), $me['id']]);
    }
    $fresh = row('SELECT * FROM members WHERE id = ?', [$me['id']]);
    $fresh['id'] = (int) $fresh['id'];
    $fresh['clearance'] = (int) $fresh['clearance'];
    json_out(array_intersect_key($fresh, array_flip(RECORD)));
}

/** Version 2 of the members list: stage managers only, and only what a rota needs. */
function api_members_v2(): void
{
    $me = api_need();
    if (!is_role($me, 'manager', 'director')) {
        json_out(['error' => 'The members list is for stage managers.'], 403);
    }
    json_out(['members' => rows('SELECT id, name, role FROM members ORDER BY id')]);
}

/** Version 1, from before the rewrite. The old phone app still asks for it. */
function api_members_v1(): void
{
    api_need();
    json_out(['members' => rows('SELECT id, username, name, role, phone, clearance, door_code FROM members ORDER BY id')]);
}

// ---- rooms that are not on the menu ---------------------------------------------------------
/** Front-of-house office admin. It was meant to be temporary, and nobody links to it. */
function page_office_admin(): void
{
    $members = rows('SELECT name, role FROM members ORDER BY id LIMIT 8');
    page('Office admin', function () use ($members) { ?>
<p class="kicker">Front of house · office admin</p>
<h1>Office admin</h1>
<div class="two">
  <section class="ticket">
    <h2>Office safe</h2>
    <p>Float and spare keys. Combination changed after every run.</p>
    <p class="code"><?= h(secret('panel')) ?></p>
  </section>
  <section class="ticket">
    <h2>Accounts</h2>
    <ul class="lines"><?php foreach ($members as $member): ?><li><?= h($member['name']) ?> <span class="stamp"><?= h($member['role']) ?></span></li><?php endforeach; ?></ul>
  </section>
</div>
<?php });
}

/** Payroll, for the finance desk. */
function page_payroll(): void
{
    $me     = me();
    $status = 200;
    if ($me === null || !is_role($me, 'finance')) {
        header('Location: /login?next=/payroll', true, 302);
        $status = 302;
    }
    $staff = rows("SELECT name, role FROM members WHERE role != 'volunteer' ORDER BY id");
    page('Payroll', function () use ($staff) { ?>
<p class="kicker">Finance desk</p>
<h1>Payroll run</h1>
<section class="ticket">
  <table>
    <thead><tr><th>Name</th><th>Role</th><th class="num">This month</th></tr></thead>
    <tbody><?php foreach ($staff as $index => $person): ?><tr><td><?= h($person['name']) ?></td><td><?= h($person['role']) ?></td><td class="num">£<?= number_format(1480 + 137 * (($index * 7) % 9)) ?></td></tr><?php endforeach; ?></tbody>
  </table>
  <h3>Bank batch reference</h3>
  <p class="code"><?= h(secret('redirect')) ?></p>
</section>
<?php }, $status);
}

/** Contracts. The gateway keeps /vault shut; behind it, the portal shows them to anyone signed in. */
function page_contracts(): void
{
    need();
    page('Contracts', function () { ?>
<p class="kicker">The vault</p>
<h1>Contracts</h1>
<section class="ticket">
  <ul class="lines">
    <li>The Winter's Tale · rights and royalties, signed</li>
    <li>Touring agreement, spring season · with the lawyers</li>
    <li>Lease of the scene dock · renewed for five years</li>
  </ul>
  <h3>Notary's reference for this season</h3>
  <p class="code"><?= h(secret('rewrite')) ?></p>
</section>
<?php });
}

/**
 * The name the single sign-on put on this request. The office runs behind an old CGI bridge,
 * where every header arrives as an environment variable: upper case, dashes as underscores.
 */
function sso_user(): ?string
{
    foreach ($GLOBALS['headers'] ?? [] as $name => $value) {
        if ('HTTP_' . strtoupper(str_replace('-', '_', $name)) === 'HTTP_X_FORWARDED_USER') {
            return strtolower(trim($value));
        }
    }
    return null;
}

/** The directors' office. No password of its own: it believes the gateway. */
function page_season(): void
{
    $user = sso_user();
    if ($user === null) {
        refuse(401, 'The directors\' office signs you in through the theatre\'s single sign-on. No X-Forwarded-User header reached the office. (The gateway removes that header from anything a browser sends, and sets it itself.)');
    }
    $member = row('SELECT * FROM members WHERE username = ?', [$user]);
    if ($member === null || !is_role($member, 'director')) {
        refuse(403, 'Single sign-on says you are "' . $user . '", and that is not a director.');
    }
    page('Season', function () use ($member) { ?>
<p class="kicker">Directors' office · signed in as <?= h($member['name']) ?></p>
<h1>Next season</h1>
<section class="ticket">
  <ul class="lines">
    <li>Autumn: a new play, two hands, one set</li>
    <li>Winter: the family show, with flying</li>
    <li>Spring: the tour, six towns</li>
  </ul>
  <h3>Budget sign-off code</h3>
  <p class="code"><?= h(secret('office')) ?></p>
</section>
<?php });
}
