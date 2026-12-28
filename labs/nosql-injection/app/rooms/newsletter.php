<?php
/**
 * The newsletter. The member number goes into a line of JavaScript, like in the ledger, but
 * this page never says what it found: the answer is the same whatever happens.
 */
declare(strict_types=1);

function page_newsletter(bool $thanks = false): never
{
    page('Newsletter', function () use ($thanks) { ?>
<section class="sheet narrow">
  <p class="eyebrow">Newsletter</p>
  <h1>The Offcut, once a month</h1>
  <p>What came in, what broke, and which Saturday the sharpening man is here. Type your member number and we tick the box next to your name. The chair's number is <code>M-0001</code>; yours is on your card.</p>
  <?php if ($thanks): ?><p class="done">Thank you. If that number is in the members' book, the box is ticked.</p><?php endif; ?>
  <form method="post" action="/newsletter" class="stack">
    <label>Member number <input name="number" placeholder="M-0000" autocomplete="off" required></label>
    <button>Tick my box</button>
  </form>
  <p class="small">The members' book keeps three things about each member: <code>number</code>, <code>name</code> and <code>door_code</code>.</p>
</section>
<?php });
}

function post_newsletter(): never
{
    $number = $_POST['number'] ?? '';
    if (is_string($number) && $number !== '') {
        try {
            $member = find_one('sh_newsletter.members', ['$where' => "this.number == '" . $number . "'"]);
            if ($member) {
                update_one('sh_newsletter.members', ['_id' => $member['_id']], ['$set' => ['newsletter' => true]]);
            }
        } catch (Throwable) {
            // nothing to tell the visitor
        }
    }
    page_newsletter(true);
}
