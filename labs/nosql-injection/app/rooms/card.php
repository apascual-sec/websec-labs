<?php
/**
 * The membership card. Anybody can join. A member changes their own card with a patch made
 * of MongoDB update operators, and the endpoint checks one thing before applying it: that
 * $set does not touch the fields a member may not change.
 */
declare(strict_types=1);

use MongoDB\BSON\ObjectId;

/** The member this browser is signed in as, read again from the database every time. */
function card_member(): ?array
{
    $who = pass('card');
    if (!$who || !preg_match('/^[0-9a-f]{24}$/', (string) ($who['id'] ?? ''))) {
        return null;
    }
    return find_one('sh_card.members', ['_id' => new ObjectId($who['id'])]);
}

/** A card without the things that never leave the database. */
function card_public(array $member): array
{
    unset($member['password_hash']);
    $member['_id'] = (string) $member['_id'];
    return $member;
}

function page_card(string $problem = '', int $status = 200): never
{
    $member = card_member();
    page('Membership card', function () use ($member, $problem) {
        if ($member): ?>
<section class="sheet">
  <p class="eyebrow">Membership card</p>
  <h1><?= h(show($member['name'] ?? $member['username'] ?? 'Member')) ?></h1>
  <dl class="card">
    <?php foreach (card_public($member) as $field => $value): ?>
    <div><dt><?= h((string) $field) ?></dt><dd><?= h(show($value)) ?></dd></div>
    <?php endforeach; ?>
  </dl>
  <?php if (($member['role'] ?? '') === 'committee'): ?>
  <div class="note">
    <p class="note-head">Committee notice board</p>
    <p>Welcome to the committee. The next meeting is in the back room, and the word for the door is <code class="flag"><?= h(flag('card')) ?></code></p>
  </div>
  <?php else: ?>
  <p class="small">Committee members see the committee notice board here. Roles are given by the secretary.</p>
  <?php endif; ?>
  <h2>Change your card</h2>
  <p>Send only what changes, as update operators. Your role, your username and your password are not yours to set.</p>
  <form class="stack" data-json="/api/card" data-method="PATCH" data-raw="patch">
    <label>Patch <textarea name="patch" rows="3" spellcheck="false">{"$set": {"phone": "07700 900123"}}</textarea></label>
    <button>Send the patch</button>
    <pre class="out" data-out hidden></pre>
  </form>
  <p class="small">The form sends the patch to <code>PATCH /api/card</code>. <code>GET /api/card</code> returns the card.</p>
  <form method="post" action="/card/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Membership card</p>
  <h1>Join the library</h1>
  <p>Membership is open to anybody in the neighbourhood. Pick a username and a password; if you already have a card, the same form signs you in.</p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/card" class="stack">
    <label>Username <input name="username" pattern="[a-z0-9_.\-]{3,24}" autocomplete="off" required></label>
    <label>Password <input name="password" type="password" minlength="8" required></label>
    <button>Join or sign in</button>
  </form>
</section>
<?php   endif;
    }, $status);
}

/** One form for both: a new username joins, a known one signs in. */
function post_card(): never
{
    $username = text('username', 24);
    $password = text('password', 200);
    if (!preg_match('/^[a-z0-9_.\-]{3,24}$/', $username) || strlen($password) < 8) {
        page_card('A username is 3 to 24 small letters or digits, and a password has at least 8 characters.', 400);
    }
    $member = find_one('sh_card.members', ['username' => $username]);
    if ($member) {
        if (!password_verify($password, (string) ($member['password_hash'] ?? ''))) {
            page_card('That username is taken, and that is not its password.', 401);
        }
        $id = $member['_id'];
    } else {
        $id = insert_one('sh_card.members', [
            'username'      => $username,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]),
            'name'          => ucfirst($username),
            'phone'         => '',
            'role'          => 'member',
            'joined'        => date('Y-m-d'),
        ]);
    }
    pass_give('card', ['id' => (string) $id]);
    redirect('/card');
}

function post_card_out(): never
{
    pass_drop('card');
    redirect('/card');
}

function api_card(): never
{
    $member = card_member() ?? json_out(['ok' => false, 'error' => 'Sign in at /card first.'], 401);
    json_out(['ok' => true, 'card' => card_public($member)]);
}

function api_card_patch(): never
{
    $member = card_member() ?? json_out(['ok' => false, 'error' => 'Sign in at /card first.'], 401);
    $patch  = json_in();
    $names  = array_map('strval', array_keys(get_object_vars($patch)));
    if (!$names) {
        json_out(['ok' => false, 'error' => 'Nothing to change.'], 400);
    }
    foreach ($names as $name) {
        if (!str_starts_with($name, '$')) {
            json_out(['ok' => false, 'error' => 'Send update operators, for example {"$set": {"phone": "07700 900123"}}.'], 400);
        }
    }
    // nobody promotes themselves
    $set = $patch->{'$set'} ?? null;
    foreach (['role', 'username', 'password_hash', '_id'] as $locked) {
        if (is_object($set) && property_exists($set, $locked)) {
            json_out(['ok' => false, 'error' => "You cannot set $locked yourself."], 403);
        }
    }
    try {
        update_one('sh_card.members', ['_id' => $member['_id']], $patch);
    } catch (Throwable $problem) {
        json_out(['ok' => false, 'error' => 'The database refused that patch: ' . db_message($problem)], 400);
    }
    json_out(['ok' => true, 'card' => card_public(card_member() ?? $member)]);
}
