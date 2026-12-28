<?php
/**
 * The front desk. Volunteers sign in with a username and a password, and the two fields of
 * the form go into the query the way PHP hands them over.
 */
declare(strict_types=1);

function page_desk(string $problem = '', int $status = 200): never
{
    $who = pass('desk');
    page('Front desk', function () use ($who, $problem) {
        if ($who): ?>
<section class="sheet">
  <p class="eyebrow">Front desk · signed in</p>
  <h1>Evening, <?= h($who['name']) ?></h1>
  <p>The desk is yours until closing. Last night's handover note is below.</p>
  <div class="note">
    <p class="note-head">Handover · left on the desk</p>
    <p>Till counted and locked. Two drills came back without their chargers, so do not lend them out. The day book is in the top drawer, and the word that opens it is <code class="flag"><?= h(flag('desk')) ?></code></p>
  </div>
  <form method="post" action="/desk/out"><button class="quiet">Sign out</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Front desk</p>
  <h1>Volunteer sign-in</h1>
  <p>The desk screen is for the volunteer on duty. This week it is <strong>Odile Marsh</strong>, username <code>odile</code>.</p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/desk" class="stack">
    <label>Username <input name="username" autocomplete="off" required></label>
    <label>Password <input name="password" type="password" required></label>
    <button>Sign in</button>
  </form>
</section>
<?php   endif;
    }, $status);
}

function post_desk(): never
{
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    try {
        $volunteer = find_one('sh_desk.staff', ['username' => $username, 'password' => $password]);
    } catch (Throwable) {
        page_desk('The desk could not check that.', 400);
    }
    if (!$volunteer) {
        page_desk('That username and password do not match.', 401);
    }
    pass_give('desk', ['username' => $volunteer['username'], 'name' => $volunteer['name']]);
    redirect('/desk');
}

function post_desk_out(): never
{
    pass_drop('desk');
    redirect('/desk');
}
