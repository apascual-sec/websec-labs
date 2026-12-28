<?php
/** Saturday Market: the square, the stalls and what each stall does with your order. */
declare(strict_types=1);

const WITH_BASKET = ['quantity', 'coupon', 'giftcard', 'workflow', 'callback', 'basket'];
const COUPONS     = ['coupon' => ['WELCOME5' => 500, 'SATURDAY3' => 300]];

// ---- the square ---------------------------------------------------------------------------
function page_square(): void
{
    $me = me();
    page('The square', function () use ($me) { ?>
<section class="intro">
  <p class="chalk big">Ten stalls. Ten tokens at each.</p>
  <h1>Every stall has something you cannot afford.</h1>
  <p class="lead">You get 10.00 market tokens to spend at each stall, and each stall has one special that costs more than that. Stallholders are busy people: some of them do not look closely at what you hand them.</p>
  <?php if (!$me): ?><p><a class="button" href="/join">Get a market card</a> <a class="button plain" href="/login">Sign in</a></p><?php endif; ?>
</section>
<ol class="stalls">
  <?php $number = 0; foreach (STALLS as $slug => [$name, $what, $colour, $items, $special]): $number++; ?>
  <li style="--awning: <?= $colour ?>"><a href="/stall/<?= $slug ?>"><span class="awning" aria-hidden="true"></span><span class="no">Stall <?= $number ?></span><strong><?= h($name) ?></strong><span class="what"><?= h($what) ?></span>
    <span class="special">Special: <?= h($items[$special][0]) ?> · <?= tokens($items[$special][1]) ?></span></a></li>
  <?php endforeach; ?>
</ol>
<?php });
}

function page_login(?string $error = null): void
{
    page('Sign in', function () use ($error) { ?>
<section class="board narrow">
  <h1>Sign in</h1>
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/login" class="stack">
    <label>Username <input name="username" required autofocus></label>
    <label>Password <input name="password" type="password" required></label>
    <button class="button">Sign in</button>
  </form>
  <p class="small">No card yet? <a href="/join">Get one</a>.</p>
</section>
<?php }, $error ? 422 : 200);
}

function post_login(): void
{
    $user = row('SELECT * FROM users WHERE username = ?', [strtolower(input('username', 20))]);
    if ($user === null || !password_verify(input('password', 100), $user['password'])) {
        page_login('That username and password do not match.');
    }
    sign_in((int) $user['id']);
    redirect('/');
}

function page_join(?string $error = null): void
{
    page('Join', function () use ($error) { ?>
<section class="board narrow">
  <h1>Get a market card</h1>
  <?php if ($error): ?><p class="flash"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="/join" class="stack">
    <label>Username <input name="username" pattern="[a-z0-9_]{3,20}" required><small>3 to 20 lower-case letters, digits or _</small></label>
    <label>Password <input name="password" type="password" minlength="6" required></label>
    <button class="button">Load my card with tokens</button>
  </form>
</section>
<?php }, $error ? 422 : 200);
}

function post_join(): void
{
    $username = strtolower(input('username', 20));
    if (!preg_match('/^[a-z0-9_]{3,20}$/', $username) || strlen(input('password', 100)) < 6) {
        page_join('A username of 3 to 20 lower-case letters, digits or underscores, and a password of six characters or more.');
    }
    if (row('SELECT 1 FROM users WHERE username = ?', [$username]) !== null) {
        page_join('That username is taken.');
    }
    q('INSERT INTO users (username, password) VALUES (?, ?)', [$username, password_hash(input('password', 100), PASSWORD_BCRYPT, ['cost' => 5])]);
    $user = (int) db()->lastInsertId();
    foreach (array_keys(STALLS) as $slug) {
        q('INSERT INTO wallets (user_id, stall, cents) VALUES (?, ?, ?)', [$user, $slug, START]);
    }
    sign_in($user);
    redirect('/');
}

function post_logout(): void
{
    q('DELETE FROM sessions WHERE token = ?', [(string) ($_COOKIE['sm_session'] ?? '')]);
    setcookie('sm_session', '', ['path' => '/', 'expires' => 1]);
    redirect('/');
}

// ---- a stall ------------------------------------------------------------------------------
function page_stall(string $slug): void
{
    $me = need();
    [$name, $what, $colour, $items, $special] = stall($slug);
    $user = (int) $me['id'];
    [$lines, $total] = basket($user, $slug);
    $number = array_search($slug, array_keys(STALLS), true) + 1;
    page($name, function () use ($slug, $name, $what, $colour, $items, $special, $user, $lines, $total, $number) { ?>
<section class="stallhead" style="--awning: <?= $colour ?>">
  <span class="awning" aria-hidden="true"></span>
  <p class="chalk">Stall <?= $number ?> · <?= h($what) ?></p>
  <h1><?= h($name) ?></h1>
</section>
<div class="two">
  <section class="board">
    <h2>On the table</h2>
    <ul class="prices">
      <?php foreach ($items as $sku => [$label, $cents]): ?>
      <li<?= $sku === $special ? ' class="star"' : '' ?>>
        <span class="what"><?= h($label) ?><?= $sku === $special ? ' <em>today\'s special</em>' : '' ?></span><span class="cost"><?= tokens($cents) ?></span>
        <?php if (in_array($slug, WITH_BASKET, true)): ?>
        <form method="post" action="/stall/<?= $slug ?>/basket"><input type="hidden" name="sku" value="<?= h($sku) ?>"><input type="number" name="qty" value="1" min="1" max="50" aria-label="How many"><button class="button small">Add</button></form>
        <?php else: ?>
        <form method="post" action="/stall/<?= $slug ?>/buy"><input type="hidden" name="sku" value="<?= h($sku) ?>"><?php if ($slug === 'price'): ?><input type="hidden" name="price" value="<?= $cents ?>"><?php endif; ?><input type="number" name="qty" value="1" min="1" max="20" aria-label="How many"><button class="button small">Buy</button></form>
        <?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php stall_extras($slug, $user); ?>
  </section>
  <section class="board till">
    <h2>Your tokens here</h2>
    <p class="purse"><?= tokens(wallet($user, $slug)) ?></p>
    <?php if (in_array($slug, WITH_BASKET, true)): ?>
    <h3>Basket</h3>
    <?php if ($lines): ?>
    <ul class="lines"><?php foreach ($lines as $line): ?><li><?= (int) $line['qty'] ?> × <?= h($line['name']) ?> <span><?= tokens($line['qty'] * $line['cents']) ?></span></li><?php endforeach; ?></ul>
    <?php $off = $slug === 'coupon' ? (int) note($user, $slug, 'off') : 0; $third = $slug === 'giftcard' && note($user, $slug, 'coupon') === '1'; ?>
    <?php if ($off): ?><p class="small">Coupons: −<?= tokens($off) ?></p><?php endif; ?>
    <?php if ($third): ?><p class="small">LOAF30: 30% off this basket</p><?php endif; ?>
    <p class="sum">To pay <strong><?= tokens($third ? intdiv($total * 70, 100) : max($slug === 'coupon' ? 0 : $total, $total - $off)) ?></strong></p>
    <form method="post" action="/stall/<?= $slug ?>/checkout"><button class="button">Pay</button></form>
    <?php else: ?><p class="small">Nothing in it yet.</p><?php endif; ?>
    <?php endif; ?>
    <form method="post" action="/stall/<?= $slug ?>/reset" class="again"><button class="link">Start again at this stall (10.00 tokens, empty basket)</button></form>
  </section>
</div>
<?php });
}

/** What each stall has besides its price list. */
function stall_extras(string $slug, int $user): void
{
    if ($slug === 'coupon') { ?>
    <h3>Coupons</h3>
    <p class="small">New here? <code>WELCOME5</code> takes 5.00 off. Saturdays: <code>SATURDAY3</code> takes 3.00 off.</p>
    <form method="post" action="/stall/coupon/coupon" class="row"><input name="code" placeholder="Coupon code" required><button class="button small">Apply</button></form>
<?php } elseif ($slug === 'giftcard') { ?>
    <h3>Coupons and gift cards</h3>
    <p class="small">All day today: <code>LOAF30</code> takes 30% off your basket.</p>
    <form method="post" action="/stall/giftcard/coupon" class="row"><input name="code" placeholder="Coupon code" required><button class="button small">Apply</button></form>
    <form method="post" action="/stall/giftcard/redeem" class="row"><input name="code" placeholder="Gift card code" required><button class="button small">Add to my tokens</button></form>
<?php } elseif ($slug === 'rounding') { ?>
    <h3>Breakfast tea, loose</h3>
    <p class="small">0.40 tokens per 100 grams, weighed to the gram. In your tin: <strong><?= (int) note($user, $slug, 'grams') ?> g</strong>. Returns welcome, any amount, refunded by weight and rounded up in your favour.</p>
    <form method="post" action="/stall/rounding/tea" class="row"><input type="number" name="grams" value="100" min="1" max="2000" aria-label="Grams"><button class="button small">Weigh and buy</button></form>
    <form method="post" action="/stall/rounding/return" class="row"><input type="number" name="grams" value="100" min="1" max="2000" aria-label="Grams"><button class="button small">Return</button></form>
<?php } elseif ($slug === 'voucher') { ?>
    <h3>Welcome stamp</h3>
    <p class="small">First visit? One stamp, worth 5.00 tokens, once per customer. <?= note($user, $slug, 'stamped') === '1' ? 'You have had yours.' : '' ?></p>
    <form method="post" action="/stall/voucher/redeem" class="row"><button class="button small">Stamp my card</button></form>
<?php } elseif ($slug === 'loyalty') { ?>
    <h3>Stamp card</h3>
    <p class="small">One stamp for every whole token you spend. Ten stamps make 1.00 token. You have <strong><?= (int) note($user, $slug, 'stamps') ?></strong> stamps. Changed your mind? Any bottle can be returned from its receipt.</p>
    <form method="post" action="/stall/loyalty/convert" class="row"><button class="button small">Turn stamps into tokens</button></form>
<?php } elseif ($slug === 'workflow') { ?>
    <p class="small">Pay at the till, then collect at the hatch.</p>
<?php } elseif ($slug === 'callback') { ?>
    <p class="small">We do not handle tokens ourselves. MarketPay takes the payment and tells us when it is done.</p>
<?php } elseif ($slug === 'basket') { ?>
    <p class="small">We take payment first and wrap afterwards. Wrapping takes a moment.</p>
<?php } elseif ($slug === 'quantity') { ?>
    <p class="small">Put back what you do not want before you pay.</p>
<?php }
}

function post_reset(string $slug): void
{
    $me = need();
    stall($slug);
    $user = (int) $me['id'];
    q('UPDATE wallets SET cents = ? WHERE user_id = ? AND stall = ?', [START, $user, $slug]);
    foreach (['baskets', 'notes', 'orders'] as $table) {
        q("DELETE FROM $table WHERE user_id = ? AND stall = ?", [$user, $slug]);
    }
    q('DELETE FROM giftcards WHERE owner = ?', [$user]);
    redirect('/stall/' . $slug);
}

function post_basket(string $slug): void
{
    $me = need();
    stall($slug);
    if (!in_array($slug, WITH_BASKET, true) || item($slug, input('sku', 20)) === null) {
        refuse('That is not on this stall\'s table.', 404, '/stall/' . $slug);
    }
    $qty = (int) input('qty', 8);
    // Roots & Shoots lets you put things back by the piece. The number box will not go below 1.
    if ($slug === 'quantity' ? ($qty === 0 || abs($qty) > 500) : ($qty < 1 || $qty > 50)) {
        refuse('How many? Between 1 and 50, please.', 422, '/stall/' . $slug);
    }
    q('INSERT INTO baskets (user_id, stall, sku, qty) VALUES (?, ?, ?, ?) ON CONFLICT (user_id, stall, sku) DO UPDATE SET qty = qty + excluded.qty',
      [$me['id'], $slug, input('sku', 20), $qty]);
    q('DELETE FROM baskets WHERE user_id = ? AND stall = ? AND qty = 0', [$me['id'], $slug]);
    redirect('/stall/' . $slug);
}

function post_coupon(string $slug): void
{
    $me   = need();
    $user = (int) $me['id'];
    $code = strtoupper(input('code', 20));
    if ($slug === 'giftcard') {
        if ($code !== 'LOAF30') {
            refuse('We do not know that coupon.', 422, '/stall/giftcard');
        }
        jot($user, $slug, 'coupon', 1);
        redirect('/stall/giftcard');
    }
    $value = COUPONS['coupon'][$code] ?? refuse('We do not know that coupon.', 422, '/stall/coupon');
    // One of each per customer: nobody gets to use the same coupon twice running.
    if (note($user, $slug, 'last') === $code) {
        refuse('You have just used that coupon.', 422, '/stall/coupon');
    }
    jot($user, $slug, 'last', $code);
    jot($user, $slug, 'off', (int) note($user, $slug, 'off') + $value);
    redirect('/stall/coupon');
}

function post_checkout(string $slug): void
{
    $me   = need();
    $user = (int) $me['id'];
    stall($slug);
    if (!in_array($slug, WITH_BASKET, true)) {
        not_found();
    }
    [$lines, $total] = basket($user, $slug);
    if (!$lines) {
        refuse('Your basket is empty.', 422, '/stall/' . $slug);
    }
    $back  = '/stall/' . $slug;
    $short = 'You do not have enough tokens for that.';
    $extra = '';

    switch ($slug) {
        case 'quantity':
            if ($total < 0) {
                refuse('The till cannot pay you for shopping.', 422, $back);
            }
            charge($user, $slug, $total) || refuse($short, 402, $back);
            $order = place_order($user, $slug, $lines, $total, 'paid');
            break;

        case 'coupon':
            $total = max(0, $total - (int) note($user, $slug, 'off'));
            charge($user, $slug, $total) || refuse($short, 402, $back);
            $order = place_order($user, $slug, $lines, $total, 'paid');
            jot($user, $slug, 'off', 0);
            jot($user, $slug, 'last', '');
            break;

        case 'giftcard':
            if (note($user, $slug, 'coupon') === '1') {
                $total = intdiv($total * 70, 100);                 // LOAF30: 30% off the basket
            }
            charge($user, $slug, $total) || refuse($short, 402, $back);
            $codes = [];
            foreach ($lines as $line) {
                for ($n = 0; $line['sku'] === 'card' && $n < $line['qty']; $n++) {
                    $codes[] = $code = 'RISE-' . strtoupper(bin2hex(random_bytes(4)));
                    q('INSERT INTO giftcards (code, cents, used, owner) VALUES (?, 1000, 0, ?)', [$code, $user]);
                }
            }
            $order = place_order($user, $slug, $lines, $total, 'paid', implode(' ', $codes));
            jot($user, $slug, 'coupon', 0);
            break;

        case 'workflow':
            $order = place_order($user, $slug, $lines, $total, 'pending');
            empty_basket($user, $slug);
            redirect('/stall/workflow/pay?order=' . $order);

        case 'callback':
            $order = place_order($user, $slug, $lines, $total, 'pending');
            empty_basket($user, $slug);
            redirect('/stall/callback/pay?order=' . $order);

        case 'basket':
            charge($user, $slug, $total) || refuse($short, 402, $back);
            usleep(700000);                                        // tissue, ribbon, a card
            [$lines] = basket($user, $slug);                       // wrap what is in the basket
            $order = place_order($user, $slug, $lines, $total, 'paid');
            break;
    }
    empty_basket($user, $slug);
    redirect('/order/' . $order);
}

function post_buy(string $slug): void
{
    $me   = need();
    $user = (int) $me['id'];
    stall($slug);
    $sku  = input('sku', 20);
    $item = item($slug, $sku);
    $qty  = (int) input('qty', 4);
    if (in_array($slug, WITH_BASKET, true) || $item === null || $qty < 1 || $qty > 20) {
        refuse('That is not how this stall sells.', 422, '/stall/' . $slug);
    }
    // The Bee's Knees prints its price list fresh every morning, and the till takes the price from the label.
    $cents = $slug === 'price' ? (int) input('price', 9) : $item[1];
    if ($cents < 1) {
        refuse('That is not a price.', 422, '/stall/' . $slug);
    }
    $total = $cents * $qty;
    charge($user, $slug, $total) || refuse('You do not have enough tokens for that.', 402, '/stall/' . $slug);
    $order = place_order($user, $slug, [['sku' => $sku, 'name' => $item[0], 'qty' => $qty, 'cents' => $cents]], $total, 'paid');
    if ($slug === 'loyalty') {
        jot($user, $slug, 'stamps', (int) note($user, $slug, 'stamps') + intdiv($total, 100));
    }
    redirect('/order/' . $order);
}

// ---- Loose Leaf: tea by the gram -------------------------------------------------------------
function post_tea(): void
{
    $me    = need();
    $user  = (int) $me['id'];
    $grams = (int) input('grams', 5);
    if ($grams < 1 || $grams > 2000) {
        refuse('Between 1 gram and 2 kilos.', 422, '/stall/rounding');
    }
    charge($user, 'rounding', (int) round($grams * 0.4)) || refuse('You do not have enough tokens for that.', 402, '/stall/rounding');
    jot($user, 'rounding', 'grams', (int) note($user, 'rounding', 'grams') + $grams);
    redirect('/stall/rounding');
}

function post_tea_return(): void
{
    $me    = need();
    $user  = (int) $me['id'];
    $grams = (int) input('grams', 5);
    $taken = $grams >= 1 && q("UPDATE notes SET v = CAST(v AS INTEGER) - ? WHERE user_id = ? AND stall = 'rounding' AND k = 'grams' AND CAST(v AS INTEGER) >= ?",
                              [$grams, $user, $grams])->rowCount() === 1;
    if (!$taken) {
        refuse('You do not have that much tea to return.', 422, '/stall/rounding');
    }
    credit($user, 'rounding', (int) ceil($grams * 0.4));           // rounded up, in the customer's favour
    redirect('/stall/rounding');
}

// ---- Rise & Shine: gift cards -----------------------------------------------------------------
function post_giftcard_redeem(): void
{
    $me   = need();
    $used = q('UPDATE giftcards SET used = 1 WHERE code = ? AND used = 0', [strtoupper(input('code', 20))])->rowCount() === 1;
    if (!$used) {
        refuse('That gift card is not valid, or it has been used.', 422, '/stall/giftcard');
    }
    credit((int) $me['id'], 'giftcard', 1000);
    redirect('/stall/giftcard');
}

// ---- Net Gains: pay at the till, collect at the hatch ----------------------------------------
function page_workflow_pay(): void
{
    $me    = need();
    $order = order_of((int) $me['id'], 'workflow', input('order', 9, $_GET));
    page('Pay', function () use ($order) { ?>
<section class="board narrow">
  <p class="chalk">Net Gains · the till</p>
  <h1>Order <?= (int) $order['id'] ?>: <?= tokens((int) $order['total']) ?></h1>
  <form method="post" action="/stall/workflow/pay"><input type="hidden" name="order" value="<?= (int) $order['id'] ?>"><button class="button">Pay now</button></form>
</section>
<?php });
}

function post_workflow_pay(): void
{
    $me    = need();
    $order = order_of((int) $me['id'], 'workflow', input('order', 9));
    if ($order['status'] === 'pending') {
        charge((int) $me['id'], 'workflow', (int) $order['total']) || refuse('You do not have enough tokens for that.', 402, '/stall/workflow');
        q("UPDATE orders SET status = 'paid' WHERE id = ?", [$order['id']]);
    }
    redirect('/stall/workflow/confirm?order=' . (int) $order['id']);
}

/** The hatch. The till sends customers here once they have paid. */
function page_workflow_confirm(): void
{
    $me    = need();
    $order = order_of((int) $me['id'], 'workflow', input('order', 9, $_GET));
    q("UPDATE orders SET status = 'shipped' WHERE id = ?", [$order['id']]);
    redirect('/order/' . (int) $order['id']);
}

// ---- Prime Cuts and MarketPay -----------------------------------------------------------------
function page_callback_pay(): void
{
    $me    = need();
    $order = order_of((int) $me['id'], 'callback', input('order', 9, $_GET));
    page('MarketPay', function () use ($order) { ?>
<section class="board narrow">
  <p class="chalk">Prime Cuts · paying with MarketPay</p>
  <h1>Order <?= (int) $order['id'] ?>: <?= tokens((int) $order['total']) ?></h1>
  <form method="post" action="/marketpay/pay">
    <input type="hidden" name="order" value="<?= (int) $order['id'] ?>">
    <input type="hidden" name="notify_url" value="/stall/callback/ipn">
    <input type="hidden" name="return_url" value="/order/<?= (int) $order['id'] ?>">
    <button class="button">Continue to MarketPay</button>
  </form>
  <p class="small">MarketPay takes the tokens from your card and notifies the stall.</p>
</section>
<?php });
}

/** MarketPay, the payment company. It takes the money, then tells the stall's notify_url that the order is paid. */
function post_marketpay(): void
{
    $me    = need();
    $order = order_of((int) $me['id'], 'callback', input('order', 9));
    if ($order['status'] === 'pending') {
        charge((int) $me['id'], 'callback', (int) $order['total']) || refuse('MarketPay: payment declined. There are not enough tokens on this card.', 402, '/stall/callback');
        mark_paid((int) $order['id']);
    }
    redirect('/order/' . (int) $order['id']);
}

function mark_paid(int $order): void
{
    q("UPDATE orders SET status = 'paid' WHERE id = ? AND stall = 'callback' AND status = 'pending'", [$order]);
}

/** Where MarketPay tells Prime Cuts that an order has been paid. */
function post_callback_ipn(): void
{
    if (input('status', 10) === 'paid') {
        mark_paid((int) input('order', 9));
    }
    json_out(['received' => true]);
}

// ---- Second Crack: one stamp per customer ----------------------------------------------------
function post_voucher_redeem(): void
{
    $me   = need();
    $user = (int) $me['id'];
    if (note($user, 'voucher', 'stamped') === '1') {
        refuse('You have had your welcome stamp.', 422, '/stall/voucher');
    }
    usleep(400000);                                                // the stamp machine warms up
    credit($user, 'voucher', 500);
    jot($user, 'voucher', 'stamped', 1);
    redirect('/stall/voucher');
}

// ---- Cork & Barrel: stamps and returns --------------------------------------------------------
function post_loyalty_refund(): void
{
    $me    = need();
    $order = order_of((int) $me['id'], 'loyalty', input('order', 9));
    $back  = q("UPDATE orders SET status = 'refunded' WHERE id = ? AND status = 'paid'", [$order['id']])->rowCount() === 1;
    if (!$back) {
        refuse('That order has already been returned.', 422, '/stall/loyalty');
    }
    credit((int) $me['id'], 'loyalty', (int) $order['total']);
    redirect('/order/' . (int) $order['id']);
}

function post_loyalty_convert(): void
{
    $me    = need();
    $user  = (int) $me['id'];
    $tens  = intdiv((int) note($user, 'loyalty', 'stamps'), 10);
    $taken = $tens >= 1 && q("UPDATE notes SET v = CAST(v AS INTEGER) - ? WHERE user_id = ? AND stall = 'loyalty' AND k = 'stamps' AND CAST(v AS INTEGER) >= ?",
                             [$tens * 10, $user, $tens * 10])->rowCount() === 1;
    if (!$taken) {
        refuse('Ten stamps make a token. You are not there yet.', 422, '/stall/loyalty');
    }
    credit($user, 'loyalty', $tens * 100);
    redirect('/stall/loyalty');
}

// ---- receipts -----------------------------------------------------------------------------
function page_orders(): void
{
    $me     = need();
    $orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 60', [$me['id']]);
    page('My orders', function () use ($orders) { ?>
<h1>My orders</h1>
<section class="board">
  <table>
    <thead><tr><th>No.</th><th>Stall</th><th>Status</th><th class="num">Paid</th></tr></thead>
    <tbody><?php foreach ($orders as $order): ?><tr><td><a href="/order/<?= (int) $order['id'] ?>"><?= (int) $order['id'] ?></a></td><td><?= h(STALLS[$order['stall']][0] ?? $order['stall']) ?></td><td><?= h($order['status']) ?></td><td class="num"><?= tokens((int) $order['total']) ?></td></tr><?php endforeach; ?></tbody>
  </table>
  <?php if (!$orders): ?><p class="small">Nothing yet.</p><?php endif; ?>
</section>
<?php });
}

function page_order(string $id): void
{
    $me    = need();
    $order = row('SELECT * FROM orders WHERE id = ? AND user_id = ?', [(int) $id, $me['id']]) ?? refuse('That is not one of your orders.', 404);
    $slug  = $order['stall'];
    $lines = json_decode($order['lines'], true) ?: [];
    $done  = in_array($order['status'], ['paid', 'shipped'], true);
    $prize = $done && array_filter($lines, fn(array $line): bool => $line['sku'] === STALLS[$slug][4] && $line['qty'] >= 1);
    page('Order ' . $order['id'], function () use ($order, $slug, $lines, $prize) { ?>
<section class="receipt">
  <p class="chalk"><?= h(STALLS[$slug][0]) ?></p>
  <h1>Order <?= (int) $order['id'] ?></h1>
  <ul class="lines"><?php foreach ($lines as $line): ?><li><?= (int) $line['qty'] ?> × <?= h($line['name']) ?> <span><?= tokens($line['qty'] * $line['cents']) ?></span></li><?php endforeach; ?></ul>
  <p class="sum">Paid <strong><?= tokens((int) $order['total']) ?></strong> · <?= h($order['status']) ?></p>
  <?php if ($order['extra'] !== ''): ?><p class="small">Gift card codes: <code><?= h($order['extra']) ?></code></p><?php endif; ?>
  <?php if ($prize): ?>
  <p class="small">Tucked in with today's special, a note from the stallholder:</p>
  <p class="prize"><?= h((string) (row('SELECT v FROM secrets WHERE k = ?', [$slug])['v'] ?? '')) ?></p>
  <?php endif; ?>
  <?php if ($slug === 'loyalty' && $order['status'] === 'paid'): ?>
  <form method="post" action="/stall/loyalty/refund"><input type="hidden" name="order" value="<?= (int) $order['id'] ?>"><button class="button plain">Return this order</button></form>
  <?php endif; ?>
  <p><a href="/stall/<?= h($slug) ?>">Back to the stall</a></p>
</section>
<?php });
}
