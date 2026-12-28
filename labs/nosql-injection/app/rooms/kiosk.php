<?php
/**
 * The returns kiosk. It only takes text, and it writes the query itself: the card number
 * and the PIN are pasted into a piece of JSON, and that JSON is the filter.
 */
declare(strict_types=1);

function page_kiosk(string $problem = '', ?array $card = null, int $status = 200): never
{
    page('Returns kiosk', function () use ($problem, $card) { ?>
<section class="sheet narrow">
  <p class="eyebrow">Returns kiosk</p>
  <h1>Scan your card</h1>
  <p>Out of hours, returns go in a locker. Type the number on your card and your PIN and the kiosk tells you which locker is yours. Locker 1 belongs to the caretaker, card <code>SH-0007</code>.</p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <?php if ($card): ?>
  <div class="note">
    <p class="note-head">Welcome back, <?= h((string) $card['name']) ?></p>
    <p>Locker <?= h((string) $card['locker']) ?> is yours tonight. Inside: <?= h((string) $card['inside']) ?></p>
  </div>
  <?php endif; ?>
  <form method="post" action="/kiosk" class="stack">
    <label>Card number <input name="card" placeholder="SH-0000" autocomplete="off" required></label>
    <label>PIN <input name="pin" type="password" inputmode="numeric" autocomplete="off" required></label>
    <button>Find my locker</button>
  </form>
</section>
<?php }, $status);
}

function post_kiosk(): never
{
    $card = $_POST['card'] ?? '';
    $pin  = $_POST['pin'] ?? '';
    if (!is_string($card) || !is_string($pin)) {
        page_kiosk('One value per box, please: the kiosk only reads text.', null, 400);
    }
    // the query, written by hand
    $query  = '{"card":"' . $card . '","pin":"' . $pin . '"}';
    $filter = json_decode($query);
    if (!is_object($filter)) {
        page_kiosk('The kiosk could not read that (' . json_last_error_msg() . ').', null, 400);
    }
    try {
        $found = find_one('sh_kiosk.cards', $filter);
    } catch (Throwable) {
        page_kiosk('The kiosk could not look that up.', null, 400);
    }
    if (!$found) {
        page_kiosk('Card number or PIN not recognised.', null, 401);
    }
    page_kiosk('', $found);
}
