<?php
/**
 * The pages of the members' site. Most of them have the same shape: a card that says what
 * will happen to which member, and one button. Anybody signed in may look at a card; only
 * the holder of the right office may press its button, and every button carries the form
 * token. So nothing here can be done from another site... unless the right person presses it.
 */
declare(strict_types=1);

/** The member a card is about, from ?name=. Stops with a 404 when there is no such member. */
function about_member(string $name): array
{
    $username = param($_REQUEST, $name, 30);
    return named($username) ?? refuse(404, 'No such member', $username === '' ? 'Say which member: ?' . $name . '=username' : 'Nobody here is called ' . $username . '.');
}

// ---- the front door ---------------------------------------------------------------------
function page_home(): never
{
    page('Larkspur Court', function () { $who = me(); ?>
<section class="card wide">
  <p class="eyebrow">Larkspur Court Residents' Association</p>
  <h1>Eighty-four flats and a hall.</h1>
  <p class="lead">This is where residents borrow the hall key, read the minutes, claim back what they spent on the summer fair and book the hall. The committee runs it, one button at a time.</p>
  <?php if (!$who): ?>
  <p><a class="button" href="/join">Join as a resident</a> <a class="button quiet" href="/signin">Sign in</a></p>
  <?php else: ?>
  <p><a class="button" href="/me">Your membership</a> <a class="button quiet" href="/committee">Who is on the committee</a></p>
  <?php endif; ?>
</section>
<section class="tiles">
  <a class="tile" href="/keys"><h2>Hall key</h2><p>The caretaker lends it.</p></a>
  <a class="tile" href="/minutes"><h2>Minutes</h2><p>Open sessions, and closed ones.</p></a>
  <a class="tile" href="/bulletin"><h2>Bulletin</h2><p>Four issues a year.</p></a>
  <a class="tile" href="/claims"><h2>Claims</h2><p>Spent your own money? Claim it back.</p></a>
  <a class="tile" href="/address-book"><h2>Address book</h2><p>Who to call, and when.</p></a>
  <a class="tile" href="/bookings"><h2>Bookings</h2><p>The hall, for a birthday.</p></a>
  <a class="tile" href="/notices"><h2>Notices</h2><p>The board by the lifts.</p></a>
  <a class="tile" href="<?= h(app('urls', 'box')) ?>/"><h2>Suggestion box</h2><p>On its own little site.</p></a>
</section>
<?php });
}

function page_about(): never
{
    page('How this site is put together', function () { ?>
<section class="card wide">
  <p class="eyebrow">For the curious</p>
  <h1>How this site is put together</h1>
  <p class="lead">Quorum was written by residents, a piece at a time, over ten years.</p>
  <h2>Forms</h2>
  <p>Every form carries a token that belongs to the session of whoever opened the page. Another site cannot read it, so another site cannot send the form in a member's name.</p>
  <h2>Frames</h2>
  <p>The association's public website shows parts of this site inside frames (the hall calendar, the vote of the month), and they have to come out signed in. So the session cookie of the members' site is <code>SameSite=None</code>, and most pages say nothing about who may frame them.</p>
  <h2>The office</h2>
  <p>The committee office, under <code>/office</code>, was added later and more carefully. It has a cookie of its own, <code>SameSite=Lax</code>, and every page of it says who may put it in a frame.</p>
  <h2>The address book</h2>
  <p>The address book refuses frames altogether. It also has a mobile version for people on the stairs with a phone, under <code>/m/address-book</code>.</p>
  <h2>Notices</h2>
  <p>A notice is written in HTML, so that it can have a table or a picture. Scripts are switched off on the page of a notice with a Content-Security-Policy.</p>
  <h2>The suggestion box</h2>
  <p>The <a href="<?= h(app('urls', 'box')) ?>/">suggestion box</a> is a separate site with its own accounts. What happens there stays there.</p>
</section>
<?php });
}

function page_join(): never
{
    $problem = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = strtolower(param($_POST, 'username', 30));
        $password = param($_POST, 'password', 200);
        if (!preg_match('/^[a-z][a-z0-9_]{2,19}$/', $username) || strlen($password) < 8) {
            $problem = 'A username is 3 to 20 small letters, digits or underscores, starting with a letter. A password has at least 8 characters.';
        } elseif (named($username)) {
            $problem = 'That username is taken.';
        } else {
            q('INSERT INTO members (username, password, name, role, flat) VALUES (?, ?, ?, ?, ?)',
              [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), ucfirst($username), 'member', 'Flat ' . random_int(1, 84)]);
            $id = (int) db()->lastInsertId();
            q('INSERT INTO entries (owner_id, name, detail) VALUES (?, ?, ?)', [$id, 'Me', $username . '@' . MAIL_DOMAIN]);
            sign_in($id);
            go('/me');
        }
    }
    page('Join', function () use ($problem) { ?>
<section class="card">
  <p class="eyebrow">Residents</p>
  <h1>Join</h1>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/join" class="stack">
    <label>Username <input name="username" pattern="[a-z][a-z0-9_]{2,19}" autocomplete="off" required></label>
    <label>Password <input name="password" type="password" minlength="8" required></label>
    <button>Join</button>
  </form>
  <p class="small">Already a member? <a href="/signin">Sign in</a>.</p>
</section>
<?php }, $problem ? 400 : 200);
}

function page_signin(): never
{
    $problem = '';
    $next    = param($_REQUEST, 'next', 200);
    $next    = preg_match('#^/[A-Za-z0-9/_?=&.%-]*$#', $next) && !str_starts_with($next, '//') ? $next : '/me';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $found = named(param($_POST, 'username', 30));
        if ($found && password_verify(param($_POST, 'password', 200), $found['password'])) {
            sign_in((int) $found['id']);
            go($next);
        }
        $problem = 'That username and password do not match.';
    }
    page('Sign in', function () use ($problem, $next) { ?>
<section class="card">
  <p class="eyebrow">Residents</p>
  <h1>Sign in</h1>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/signin" class="stack">
    <input type="hidden" name="next" value="<?= h($next) ?>">
    <label>Username <input name="username" autocomplete="off" required></label>
    <label>Password <input name="password" type="password" required></label>
    <button>Sign in</button>
  </form>
  <p class="small">New here? <a href="/join">Join as a resident</a>.</p>
</section>
<?php }, $problem ? 401 : 200);
}

function page_me(): never
{
    $who = member();
    page('My membership', function () use ($who) {
        $id = (int) $who['id']; ?>
<section class="card wide">
  <p class="eyebrow">My membership</p>
  <h1><?= h($who['name']) ?></h1>
  <table>
    <tbody>
      <tr><th>Username</th><td><code><?= h($who['username']) ?></code></td></tr>
      <tr><th>Office</th><td><?= h(ROLES[$who['role']]) ?></td></tr>
      <tr><th>Home</th><td><?= h($who['flat']) ?></td></tr>
      <tr><th>Mail</th><td><code><?= h($who['username']) ?>@<?= MAIL_DOMAIN ?></code> · <a href="/mail">open the mailbox</a></td></tr>
    </tbody>
  </table>
  <h2>What you hold</h2>
  <ul class="holds">
    <?php if (holds('key', $id)): ?><li><b>The hall key.</b> It hangs in the key safe by the bins. Code of the safe: <code><?= h(app('flags', 'overlay')) ?></code></li><?php endif; ?>
    <?php if (holds('steward', $id)): ?><li><b>A steward's armband</b> for the summer fair. PIN of the stewards' radio channel: <code><?= h(app('flags', 'buster')) ?></code></li><?php endif; ?>
    <?php if (holds('observer', $id)): ?><li><b>A seat at committee meetings</b>, as an observer. Password of the agenda pack: <code><?= h(app('flags', 'sameorigin')) ?></code></li><?php endif; ?>
    <?php if (holds('delegate', $id)): ?><li><b>The association's vote</b> at the federation meeting. Delegate's credential: <code><?= h(app('flags', 'double')) ?></code></li><?php endif; ?>
    <?php if (!row('SELECT 1 FROM grants WHERE member_id = ?', [$id])): ?><li>Nothing yet. The committee hands these things out.</li><?php endif; ?>
  </ul>
</section>
<?php });
}

function page_mail(): never
{
    $who   = member();
    $mails = rows('SELECT subject, body, sent FROM mail WHERE recipient = ? ORDER BY id DESC LIMIT 20', [$who['username'] . '@' . MAIL_DOMAIN]);
    page('Mailbox', function () use ($who, $mails) { ?>
<section class="card wide">
  <p class="eyebrow">Mailbox of <?= h($who['username']) ?>@<?= MAIL_DOMAIN ?></p>
  <h1>Mailbox</h1>
  <?php if (!$mails): ?><p>Nothing has arrived yet.</p><?php endif; ?>
  <?php foreach ($mails as $mail): ?>
  <article class="mail">
    <h2><?= h($mail['subject']) ?></h2>
    <p class="small"><?= h($mail['sent']) ?></p>
    <p class="body"><?= nl2br(h($mail['body'])) ?></p>
  </article>
  <?php endforeach; ?>
</section>
<?php });
}

// ---- 1 · the hall key -------------------------------------------------------------------
function page_keys(): never
{
    member();
    $holders = rows("SELECT m.username, g.at FROM grants g JOIN members m ON m.id = g.member_id WHERE g.kind = 'key' ORDER BY g.at DESC");
    page('Hall key', function () use ($holders) { ?>
<section class="card wide">
  <p class="eyebrow">Hall key</p>
  <h1>The hall key</h1>
  <p class="lead">There is one key and Hollis, the caretaker, lends it. Ask at the lodge, or send a note.</p>
  <h2>Out on loan</h2>
  <?php if (!$holders): ?><p>Nobody has it. It is in the lodge.</p><?php endif; ?>
  <ul><?php foreach ($holders as $holder): ?><li><code><?= h($holder['username']) ?></code>, since <?= h($holder['at']) ?></li><?php endforeach; ?></ul>
  <p class="small">The caretaker lends it from <code>/keys/lend?to=username</code>.</p>
</section>
<?php });
}

function page_keys_lend(): never
{
    $who    = member();
    $target = about_member('to');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        only('caretaker');
        grant('key', (int) $target['id'], (int) $who['id']);
        go('/keys');
    }
    page('Lend the hall key', fn () => action_card('Hall key', 'Lend the hall key', 'Lend the hall key to ' . $target['username'] . ' until Sunday evening.',
        'Lend the key', '/keys/lend', ['to' => $target['username']], 'Only the caretaker can press this.'));
}

// ---- 2 · the minutes ----------------------------------------------------------------------
function page_minutes(): never
{
    $who = member();
    page('Minutes', function () use ($who) { ?>
<section class="card wide">
  <p class="eyebrow">Minutes</p>
  <h1>Minutes</h1>
  <table>
    <thead><tr><th>Meeting</th><th>Decided</th></tr></thead>
    <tbody>
      <tr><td>12 November, open session</td><td>The lift contract goes out to tender. The fair made £412.</td></tr>
      <tr><td>8 October, open session</td><td>Bike shed: twelve more hooks. No to the vending machine.</td></tr>
      <?php if (holds('minutes', (int) $who['id'])): ?>
      <tr><td>12 November, <b>closed session</b></td><td>The offer for the roof space is turned down. Reference of the solicitor's letter: <code><?= h(app('flags', 'header')) ?></code></td></tr>
      <?php else: ?>
      <tr><td>12 November, <b>closed session</b></td><td class="dim">Closed. Maren, the secretary, decides who reads these.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  <p class="small">The secretary shares the closed minutes from <code>/minutes/share?with=username</code>.</p>
</section>
<?php });
}

function page_minutes_share(): never
{
    $who    = member();
    $target = about_member('with');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        only('secretary');
        grant('minutes', (int) $target['id'], (int) $who['id']);
        go('/minutes');
    }
    page('Share the closed minutes', fn () => action_card('Minutes', 'Share the closed minutes', 'Let ' . $target['username'] . ' read the minutes of closed sessions.',
        'Share them', '/minutes/share', ['with' => $target['username']], 'Only the secretary can press this.'));
}

// ---- 3 · the bulletin ---------------------------------------------------------------------
function page_bulletin(): never
{
    member();
    page('Bulletin', function () { ?>
<section class="card wide">
  <p class="eyebrow">Bulletin</p>
  <h1>The Larkspur Bulletin</h1>
  <p class="lead">Four issues a year, sent by e-mail to the residents on the list. Odalys edits it and keeps the list.</p>
  <p>The winter issue is out: the lift, the fair, and where the spare fuses are kept. Whoever is added to the list gets the current issue straight away.</p>
  <p class="small">The editor adds people from <code>/bulletin/list</code>.</p>
</section>
<?php });
}

function page_bulletin_list(): never
{
    $who     = member();
    $problem = '';
    $done    = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        only('editor');
        $address = strtolower(param($_POST, 'address', 120));
        if (!preg_match('/^[a-z0-9._-]+@[a-z0-9.-]+\.[a-z]{2,}$/', $address)) {
            $problem = 'That does not look like an address.';
        } else {
            q('INSERT OR IGNORE INTO bulletin (address) VALUES (?)', [$address]);
            send_mail($address, 'The Larkspur Bulletin, winter issue',
                "Dear neighbour,\n\nThe lift is being serviced in the second week of January. The fair made £412, and thank you to everybody who baked.\n\n"
                . "For residents only: the spare fuses and the stopcock key are in the grey cabinet in the bin store. Combination of the cabinet: " . app('flags', 'prefill') . "\n\nOdalys, for the committee");
            $done = $address . ' is on the list, and the winter issue is on its way.';
        }
    }
    $filled = param($_GET, 'add', 120);
    $count  = (int) (row('SELECT COUNT(*) AS n FROM bulletin')['n'] ?? 0);
    page('The bulletin list', function () use ($problem, $done, $filled, $count) { ?>
<section class="card">
  <p class="eyebrow">Bulletin</p>
  <h1>The list</h1>
  <p class="lead"><?= $count ?> addresses get the bulletin.</p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <?php if ($done): ?><p class="done"><?= h($done) ?></p><?php endif; ?>
  <form method="post" action="/bulletin/list" class="stack">
    <?= field() ?>
    <label>Address to add <input name="address" value="<?= h($filled) ?>" autocomplete="off" required></label>
    <button>Add to the list</button>
  </form>
  <p class="small">Only the editor can press this.</p>
</section>
<?php }, $problem ? 400 : 200);
}

// ---- 4 · the committee and its roles --------------------------------------------------------
function page_committee(): never
{
    member();
    $officers = rows("SELECT username, name, role FROM members WHERE role != 'member' ORDER BY id");
    page('Committee', function () use ($officers) { ?>
<section class="card wide">
  <p class="eyebrow">Committee</p>
  <h1>The committee</h1>
  <table>
    <thead><tr><th>Who</th><th>Office</th><th>Username</th></tr></thead>
    <tbody>
      <?php foreach ($officers as $officer): ?>
      <tr><td><?= h($officer['name']) ?></td><td><?= h(ROLES[$officer['role']]) ?></td><td><code><?= h($officer['username']) ?></code></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="small">The chair hands out stewards' armbands from <code>/committee/roles?member=username</code>.</p>
</section>
<?php });
}

function page_committee_roles(): never
{
    $who    = member();
    $target = about_member('member');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        only('chair');
        grant('steward', (int) $target['id'], (int) $who['id']);
        go('/committee');
    }
    page('Make a steward', function () use ($target) { ?>
<script>
// Somebody said the page could be put inside another site. Not any more.
if (top !== self) {
  addEventListener('DOMContentLoaded', function () { document.body.innerHTML = '<p style="padding:40px">Quorum cannot be shown inside another site.</p>'; });
  try { top.location = self.location.href; } catch (refused) {}
}
</script>
<?php   action_card('Committee', 'Make a steward', 'Give ' . $target['username'] . " a steward's armband for the summer fair.",
            'Make steward', '/committee/roles', ['member' => $target['username']], 'Only the chair can press this.');
    });
}

// ---- 5 · claims ---------------------------------------------------------------------------
function page_claims(): never
{
    $who     = member();
    $problem = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        $what   = param($_POST, 'what', 80);
        $amount = (int) param($_POST, 'amount', 6);
        if ($what === '' || $amount < 1 || $amount > 500) {
            $problem = 'Say what it was for, and an amount between £1 and £500.';
        } else {
            q('INSERT INTO claims (member_id, what, amount, state) VALUES (?, ?, ?, ?)', [$who['id'], $what, $amount, 'waiting']);
            go('/claims');
        }
    }
    $claims = rows('SELECT * FROM claims WHERE member_id = ? ORDER BY id DESC', [$who['id']]);
    page('Claims', function () use ($claims, $problem) { ?>
<section class="card wide">
  <p class="eyebrow">Claims</p>
  <h1>Claims</h1>
  <p class="lead">Spent your own money for the association? File a claim. Bartek, the treasurer, approves it and the money is paid.</p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <table>
    <thead><tr><th>#</th><th>For</th><th>Amount</th><th>State</th></tr></thead>
    <tbody>
      <?php foreach ($claims as $claim): ?>
      <tr><td><?= (int) $claim['id'] ?></td><td><?= h($claim['what']) ?></td><td>£<?= (int) $claim['amount'] ?></td>
          <td><?= $claim['state'] === 'paid' ? 'Paid. Payment reference: <code>' . h(app('flags', 'confirm')) . '</code>' : 'Waiting for the treasurer' ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$claims): ?><tr><td colspan="4" class="dim">You have not claimed anything.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <form method="post" action="/claims" class="row">
    <?= field() ?>
    <label>What for <input name="what" maxlength="80" required></label>
    <label>£ <input name="amount" type="number" min="1" max="500" required></label>
    <button>File the claim</button>
  </form>
  <p class="small">The treasurer approves a claim from <code>/claims/approve?id=number</code>.</p>
</section>
<?php }, $problem ? 400 : 200);
}

function page_claims_approve(): never
{
    $who   = member();
    $claim = row('SELECT c.*, m.username FROM claims c JOIN members m ON m.id = c.member_id WHERE c.id = ?', [(int) param($_REQUEST, 'id', 8)])
        ?? refuse(404, 'No such claim', 'Say which claim: ?id=number');
    $step = $_SERVER['REQUEST_METHOD'] === 'POST' ? param($_POST, 'step', 10) : '';
    if ($step !== '') {
        checked();
    }
    if ($step === 'pay') {
        only('treasurer');
        q("UPDATE claims SET state = 'paid' WHERE id = ?", [$claim['id']]);
        page('Paid', function () use ($claim) { ?>
<section class="card">
  <p class="eyebrow">Claims</p>
  <h1>Paid</h1>
  <p class="done">£<?= (int) $claim['amount'] ?> is on its way to <?= h($claim['username']) ?>.</p>
</section>
<?php   });
    }
    if ($step === 'review') {
        // money leaves the account: ask once more, and put the way out where the hand already is
        page('Are you sure?', function () use ($claim) { ?>
<section class="card">
  <p class="eyebrow">Claims</p>
  <h1>Are you sure?</h1>
  <p class="lead">Pay £<?= (int) $claim['amount'] ?> to <?= h($claim['username']) ?> from the association's account.</p>
  <form method="get" action="/claims"><button class="quiet">Cancel</button></form>
  <form method="post" action="/claims/approve" class="far">
    <?= field() ?>
    <input type="hidden" name="id" value="<?= (int) $claim['id'] ?>">
    <input type="hidden" name="step" value="pay">
    <button>Yes, pay it</button>
  </form>
</section>
<?php   });
    }
    page('Approve a claim', fn () => action_card('Claims', 'Approve a claim', 'Claim ' . (int) $claim['id'] . ': £' . (int) $claim['amount'] . ' for ' . $claim['username'] . '.',
        'Approve', '/claims/approve', ['id' => (string) $claim['id'], 'step' => 'review'], 'Only the treasurer can pay a claim.'));
}

// ---- 6 · the address book -----------------------------------------------------------------
function page_address_book(bool $mobile = false): never
{
    $who    = member();
    $base   = $mobile ? '/m/address-book' : '/address-book';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        $name   = param($_POST, 'name', 60);
        $detail = param($_POST, 'detail', 120);
        if ($name !== '' && $detail !== '') {
            q('INSERT INTO entries (owner_id, name, detail) VALUES (?, ?, ?)', [$who['id'], $name, $detail]);
        }
        go($base);
    }
    $mine   = rows('SELECT name, detail FROM entries WHERE owner_id = ? ORDER BY id', [$who['id']]);
    $shared = rows('SELECT m.username, e.name, e.detail FROM shares s JOIN members m ON m.id = s.owner_id JOIN entries e ON e.owner_id = s.owner_id WHERE s.with_id = ? ORDER BY m.username, e.id', [$who['id']]);
    page('Address book', function () use ($mine, $shared, $base, $mobile) { ?>
<section class="card wide">
  <p class="eyebrow">Address book<?= $mobile ? ' · mobile' : '' ?></p>
  <h1>Address book</h1>
  <table>
    <thead><tr><th>Whose</th><th>Name</th><th>Detail</th></tr></thead>
    <tbody>
      <?php foreach ($mine as $entry): ?><tr><td>mine</td><td><?= h($entry['name']) ?></td><td><?= h($entry['detail']) ?></td></tr><?php endforeach; ?>
      <?php foreach ($shared as $entry): ?><tr><td><code><?= h($entry['username']) ?></code></td><td><?= h($entry['name']) ?></td><td><?= h($entry['detail']) ?></td></tr><?php endforeach; ?>
    </tbody>
  </table>
  <form method="post" action="<?= $base ?>" class="row">
    <?= field() ?>
    <label>Name <input name="name" maxlength="60" required></label>
    <label>Detail <input name="detail" maxlength="120" required></label>
    <button>Add an entry</button>
  </form>
  <p class="small">Share yours with a neighbour from <code><?= $base ?>/share?with=username</code>. <?php if (!$mobile): ?><a href="/m/address-book">Mobile version</a><?php else: ?><a href="/address-book">Full version</a><?php endif; ?></p>
</section>
<?php }, 200, $mobile);
}

function page_address_book_share(bool $mobile = false): never
{
    $who    = member();
    $base   = $mobile ? '/m/address-book' : '/address-book';
    $target = about_member('with');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        q('INSERT OR IGNORE INTO shares (owner_id, with_id) VALUES (?, ?)', [$who['id'], $target['id']]);
        go($base);
    }
    page('Share my address book', fn () => action_card('Address book' . ($mobile ? ' · mobile' : ''), 'Share my address book',
        'Let ' . $target['username'] . ' see every entry of your address book.', 'Share it', $base . '/share', ['with' => $target['username']]), 200, $mobile);
}

// ---- 7 · bookings -------------------------------------------------------------------------
function page_bookings(): never
{
    $who     = member();
    $problem = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        $day = param($_POST, 'day', 40);
        if ($day === '') {
            $problem = 'Say which day.';
        } else {
            q('INSERT INTO bookings (member_id, day, state) VALUES (?, ?, ?)', [$who['id'], $day, 'waiting']);
            go('/bookings');
        }
    }
    $bookings = rows('SELECT * FROM bookings WHERE member_id = ? ORDER BY id DESC', [$who['id']]);
    page('Bookings', function () use ($bookings, $problem) { ?>
<section class="card wide">
  <p class="eyebrow">Bookings</p>
  <h1>Book the hall</h1>
  <p class="lead">Ask for a day. Wren, the bookings officer, approves it, and then you get the code of the hall door for that day.</p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <table>
    <thead><tr><th>#</th><th>Day</th><th>State</th></tr></thead>
    <tbody>
      <?php foreach ($bookings as $booking): ?>
      <tr><td><?= (int) $booking['id'] ?></td><td><?= h($booking['day']) ?></td>
          <td><?= $booking['state'] === 'approved' ? 'Approved. Door code: <code>' . h(app('flags', 'anywhere')) . '</code>' : 'Waiting for the bookings officer' ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$bookings): ?><tr><td colspan="3" class="dim">You have not asked for the hall.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <form method="post" action="/bookings" class="row">
    <?= field() ?>
    <label>Day <input name="day" maxlength="40" placeholder="Saturday 14 February" required></label>
    <button>Ask for the hall</button>
  </form>
  <p class="small">The bookings officer approves from <code>/bookings/approve?id=number</code>.</p>
</section>
<?php }, $problem ? 400 : 200);
}

function page_bookings_approve(): never
{
    member();
    $booking = row('SELECT b.*, m.username FROM bookings b JOIN members m ON m.id = b.member_id WHERE b.id = ?', [(int) param($_REQUEST, 'id', 8)])
        ?? refuse(404, 'No such booking', 'Say which booking: ?id=number');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        only('bookings');
        q("UPDATE bookings SET state = 'approved' WHERE id = ?", [$booking['id']]);
        go('/bookings');
    }
    page('Approve a booking', fn () => action_card('Bookings', 'Approve a booking', 'Booking ' . (int) $booking['id'] . ': the hall on ' . $booking['day'] . ', for ' . $booking['username'] . '.',
        'Approve', '/bookings/approve', ['id' => (string) $booking['id']], 'Only the bookings officer can press this.'));
}

// ---- 8 · notices ----------------------------------------------------------------------------
function page_notices(): never
{
    member();
    $notices = rows('SELECT n.id, n.title, m.username FROM notices n JOIN members m ON m.id = n.member_id ORDER BY n.id DESC LIMIT 40');
    page('Notices', function () use ($notices) { ?>
<section class="card wide">
  <p class="eyebrow">Notices</p>
  <h1>The notice board</h1>
  <ul class="board">
    <?php foreach ($notices as $notice): ?>
    <li><a href="/notices/<?= (int) $notice['id'] ?>"><?= h($notice['title']) ?></a> <span class="dim">pinned by <?= h($notice['username']) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <p><a class="button" href="/notices/new">Pin a notice</a></p>
</section>
<?php });
}

function page_notices_new(): never
{
    $who     = member();
    $problem = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        $title = param($_POST, 'title', 80);
        $html  = is_string($_POST['html'] ?? null) ? substr($_POST['html'], 0, 20000) : '';
        if ($title === '' || trim($html) === '') {
            $problem = 'A notice has a title and something to say.';
        } else {
            q('INSERT INTO notices (member_id, title, html) VALUES (?, ?, ?)', [$who['id'], $title, $html]);
            go('/notices/' . (int) db()->lastInsertId());
        }
    }
    page('Pin a notice', function () use ($problem) { ?>
<section class="card wide">
  <p class="eyebrow">Notices</p>
  <h1>Pin a notice</h1>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/notices/new" class="stack">
    <?= field() ?>
    <label>Title <input name="title" maxlength="80" required></label>
    <label>The notice, in HTML <textarea name="html" rows="9" spellcheck="false" required>&lt;p&gt;Found: one grey glove, by the lifts.&lt;/p&gt;</textarea></label>
    <button>Pin it</button>
  </form>
  <p class="small">Tables, pictures and styles are welcome. Scripts do not run on a notice.</p>
</section>
<?php }, $problem ? 400 : 200);
}

function page_notice(int $id): never
{
    $notice = row('SELECT n.*, m.username FROM notices n JOIN members m ON m.id = n.member_id WHERE n.id = ?', [$id])
        ?? refuse(404, 'No such notice', 'It may have been taken down.');
    // a notice is somebody else's HTML on our site: no scripts, no plug-ins, no <base>
    header("Content-Security-Policy: script-src 'none'; object-src 'none'; base-uri 'none'");
    page($notice['title'], function () use ($notice) { ?>
<section class="card wide notice">
  <p class="eyebrow">Notice · pinned by <?= h($notice['username']) ?></p>
  <h1><?= h($notice['title']) ?></h1>
  <?= $notice['html'] ?>

</section>
<?php });
}

// ---- 8 and 10 · the office ----------------------------------------------------------------
function page_office(): never
{
    member();
    page('Office', function () { ?>
<section class="card wide">
  <p class="eyebrow">Committee office</p>
  <h1>The office</h1>
  <p class="lead">What the committee decides behind the door of flat 1.</p>
  <table>
    <thead><tr><th>Who</th><th>Does what</th><th>From</th></tr></thead>
    <tbody>
      <tr><td>Tamsin, vice-chair</td><td>Admits residents to committee meetings as observers</td><td><code>/office/observers?add=username</code></td></tr>
      <tr><td>Ilya, president</td><td>Names the delegate who votes for Larkspur Court at the federation</td><td><code>/office/delegate?to=username</code></td></tr>
    </tbody>
  </table>
</section>
<?php });
}

function page_office_observers(): never
{
    $who    = member();
    $target = about_member('add');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        only('vicechair');
        grant('observer', (int) $target['id'], (int) $who['id']);
        go('/office');
    }
    page('Admit an observer', fn () => action_card('Committee office', 'Admit an observer', 'Let ' . $target['username'] . ' sit in on committee meetings and read the agenda pack.',
        'Admit', '/office/observers', ['add' => $target['username']], 'Only the vice-chair can press this.'));
}

function page_office_delegate(): never
{
    $who    = member();
    $target = about_member('to');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checked();
        only('president');
        grant('delegate', (int) $target['id'], (int) $who['id']);
        go('/office');
    }
    page('Name a delegate', fn () => action_card('Committee office', 'Name a delegate', 'Let ' . $target['username'] . ' vote for Larkspur Court at the federation meeting.',
        'Confirm', '/office/delegate', ['to' => $target['username']], 'Only the president can press this.'));
}

/** How the people who follow links get in: the lab signs them in, nobody knows their passwords. */
function page_visit(): never
{
    $found = named(param($_GET, 'as', 30));
    if (!$found || !hash_equals(hash_hmac('sha256', 'visit|' . $found['username'], app('secrets', 'visit_key')), param($_GET, 'pass', 80))) {
        refuse(403, 'Not this way', 'This door is for the committee.');
    }
    sign_in((int) $found['id']);
    header('Content-Type: text/plain; charset=utf-8');
    exit("in\n");
}
