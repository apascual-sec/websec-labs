<?php
/**
 * The workshop door. Same idea as the key cabinet, with a guard in front: a request with a
 * dollar sign anywhere in it is turned away before it is read.
 */
declare(strict_types=1);

function page_workshop(): never
{
    $who = pass('workshop');
    page('Workshop door', function () use ($who) {
        if ($who): ?>
<section class="sheet narrow">
  <p class="eyebrow">Workshop door · open</p>
  <h1>Come in, <?= h($who['name']) ?></h1>
  <p>The lights are on the left. Mind the lathe: it is waiting for a new belt.</p>
  <div class="note">
    <p class="note-head">Pinned inside the door</p>
    <p>Last out sets the alarm. This month's alarm word is <code class="flag"><?= h(flag('workshop')) ?></code></p>
  </div>
  <form method="post" action="/workshop/out"><button class="quiet">Leave and lock up</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Workshop door</p>
  <h1>Door code</h1>
  <p>The workshop is open to members who have done the induction. This month the door steward is <strong>Hollis Brandt</strong>, member name <code>hollis</code>.</p>
  <form class="stack" data-json="/api/workshop/unlock">
    <label>Member name <input name="member" autocomplete="off" required></label>
    <label>Door code <input name="code" inputmode="numeric" autocomplete="off" required></label>
    <button>Unlock</button>
    <pre class="out" data-out hidden></pre>
  </form>
  <p class="small">The keypad posts <code>{"member": "...", "code": "..."}</code> to <code>/api/workshop/unlock</code>. After last year's break-in the door refuses any request that contains a dollar sign.</p>
</section>
<?php   endif;
    });
}

function api_workshop_unlock(): never
{
    $text = json_text();
    // the guard: MongoDB operators start with a dollar sign, so no dollar signs
    if (str_contains($text, '$')) {
        json_out(['ok' => false, 'error' => 'Blocked: requests to the door may not contain a dollar sign.'], 403);
    }
    $body = json_in($text);
    if (!property_exists($body, 'member') || !property_exists($body, 'code')) {
        json_out(['ok' => false, 'error' => 'Send member and code.'], 400);
    }
    try {
        $member = find_one('sh_workshop.members', ['member' => $body->member, 'code' => $body->code]);
    } catch (Throwable) {
        json_out(['ok' => false, 'error' => 'The door did not understand that.'], 400);
    }
    if (!$member) {
        json_out(['ok' => false, 'error' => 'Wrong member name or code.'], 401);
    }
    pass_give('workshop', ['member' => $member['member'], 'name' => $member['name']]);
    json_out(['ok' => true, 'name' => $member['name'], 'go' => '/workshop']);
}

function post_workshop_out(): never
{
    pass_drop('workshop');
    redirect('/workshop');
}
