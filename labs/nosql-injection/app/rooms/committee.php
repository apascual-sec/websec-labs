<?php
/**
 * The committee room. Two steps: a sign-in that hands the whole JSON body to the database
 * as the filter, and a second step that wants one of the officer's spare words, compared
 * in PHP, letter for letter.
 */
declare(strict_types=1);

use MongoDB\BSON\ObjectId;

function committee_officer(string $room): ?array
{
    $who = pass($room);
    if (!$who || !preg_match('/^[0-9a-f]{24}$/', (string) ($who['id'] ?? ''))) {
        return null;
    }
    return find_one('sh_committee.officers', ['_id' => new ObjectId($who['id'])]);
}

function page_committee(): never
{
    $officer = committee_officer('committee');
    $waiting = $officer ? null : committee_officer('committee_step');
    page('Committee room', function () use ($officer, $waiting) {
        if ($officer): ?>
<section class="sheet">
  <p class="eyebrow">Committee room · signed in</p>
  <h1>Minutes, December meeting</h1>
  <p>Signed in as <?= h((string) $officer['name']) ?>, <?= h((string) $officer['office']) ?>.</p>
  <ol class="minutes">
    <li>Apologies: none. Eleven members present.</li>
    <li>The roof over the timber rack was patched; the invoice was approved.</li>
    <li>Fines stay at 50p a day. The proposal to fine the chair double was withdrawn.</li>
    <li>The combination of the safe was changed after the meeting. It is now <code class="flag"><?= h(flag('committee')) ?></code></li>
  </ol>
  <form method="post" action="/committee/out"><button class="quiet">Sign out</button></form>
</section>
<?php   elseif ($waiting): ?>
<section class="sheet narrow">
  <p class="eyebrow">Committee room · step 2 of 2</p>
  <h1>One of your spare words</h1>
  <p>Hello, <?= h((string) $waiting['name']) ?>. Officers were each given three spare words on paper for the days the phone app is not at hand. Type one of yours.</p>
  <form class="stack" data-json="/api/committee/verify">
    <label>Spare word <input name="word" autocomplete="off" required></label>
    <button>Continue</button>
    <pre class="out" data-out hidden></pre>
  </form>
  <form method="post" action="/committee/out"><button class="quiet">Start again</button></form>
</section>
<?php   else: ?>
<section class="sheet narrow">
  <p class="eyebrow">Committee room</p>
  <h1>Officers only</h1>
  <p>The minutes are for the three officers. The chair is <strong>Rowan Achterberg</strong>, username <code>rowan</code>.</p>
  <form class="stack" data-json="/api/committee/login">
    <label>Username <input name="username" autocomplete="off" required></label>
    <label>Password <input name="password" type="password" required></label>
    <button>Sign in</button>
    <pre class="out" data-out hidden></pre>
  </form>
  <p class="small">The form posts <code>{"username": "...", "password": "..."}</code> to <code>/api/committee/login</code>. The second step is at <code>/api/committee/verify</code>.</p>
</section>
<?php   endif;
    });
}

/** Step 1. The body is the filter. */
function api_committee_login(): never
{
    $body = json_in();
    if (!property_exists($body, 'username') || !property_exists($body, 'password')) {
        json_out(['ok' => false, 'error' => 'Send username and password.'], 400);
    }
    try {
        $officer = find_one('sh_committee.officers', $body, ['sort' => ['seat' => 1]]);
    } catch (Throwable) {
        json_out(['ok' => false, 'error' => 'Bad request.'], 400);
    }
    if (!$officer) {
        json_out(['ok' => false, 'error' => 'Wrong username or password.'], 401);
    }
    pass_drop('committee');
    pass_give('committee_step', ['id' => (string) $officer['_id']]);
    json_out(['ok' => true, 'name' => $officer['name'], 'go' => '/committee']);
}

/** Step 2. No database in the comparison: text against text. */
function api_committee_verify(): never
{
    $officer = committee_officer('committee_step') ?? json_out(['ok' => false, 'error' => 'Sign in first.'], 401);
    $body    = json_in();
    $word    = $body->word ?? null;
    if (!is_string($word) || !in_array($word, (array) ($officer['spare_words'] ?? []), true)) {
        json_out(['ok' => false, 'error' => 'That is not one of your spare words.'], 401);
    }
    pass_drop('committee_step');
    pass_give('committee', ['id' => (string) $officer['_id']]);
    json_out(['ok' => true, 'go' => '/committee']);
}

function post_committee_out(): never
{
    pass_drop('committee');
    pass_drop('committee_step');
    redirect('/committee');
}
