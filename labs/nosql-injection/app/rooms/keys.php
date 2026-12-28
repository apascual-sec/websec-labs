<?php
/**
 * The key cabinet. The page sends the member name and the PIN as JSON, and the endpoint
 * looks for a member with exactly those two values.
 */
declare(strict_types=1);

function page_keys(): never
{
    page('Key cabinet', function () { ?>
<section class="sheet narrow">
  <p class="eyebrow">Key cabinet</p>
  <h1>What is on your hook?</h1>
  <p>Every member has a hook in the cabinet by the door. Most hooks are empty. The keyholder's hook has the keys to the building, and only the keyholder knows the PIN that goes with it.</p>
  <form class="stack" data-json="/api/keys/open">
    <label>Member name <input name="member" autocomplete="off" required></label>
    <label>PIN <input name="pin" inputmode="numeric" autocomplete="off" required></label>
    <button>Open my hook</button>
    <pre class="out" data-out hidden></pre>
  </form>
  <p class="small">The form posts <code>{"member": "...", "pin": "..."}</code> to <code>/api/keys/open</code>.</p>
</section>
<?php });
}

function api_keys_open(): never
{
    $body = json_in();
    if (!property_exists($body, 'member') || !property_exists($body, 'pin')) {
        json_out(['ok' => false, 'error' => 'Send member and pin.'], 400);
    }
    try {
        $member = find_one('sh_keys.members', ['member' => $body->member, 'pin' => $body->pin], ['sort' => ['joined' => 1]]);
    } catch (Throwable) {
        json_out(['ok' => false, 'error' => 'The cabinet did not understand that.'], 400);
    }
    if (!$member) {
        json_out(['ok' => false, 'error' => 'Wrong member name or PIN.'], 401);
    }
    json_out(['ok' => true, 'member' => $member['member'], 'name' => $member['name'], 'hook' => $member['hook']]);
}
