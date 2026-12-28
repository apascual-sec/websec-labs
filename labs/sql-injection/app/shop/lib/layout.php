<?php
// Page chrome shared by the whole storefront.
declare(strict_types=1);

function cart_count(): int
{
    return array_sum($_SESSION['cart'] ?? []);
}

function page_open(string $title, string $section = ''): void
{
    $user = customer();
    $q    = isset($_GET['q']) && is_string($_GET['q']) && $section === 'search' ? $_GET['q'] : '';
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Thockwell</title>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/shop.css">
</head>
<body>
<p class="announce">Free shipping in the EU over €120. The winter group buy closes on 9 January.</p>
<header class="top">
  <a class="logo" href="/" aria-label="Thockwell, home"><span class="logo-key">T</span>hockwell</a>
  <nav class="cats" aria-label="Categories">
<?php foreach (CATEGORIES as $slug => $label): ?>
    <a href="/shop?cat=<?= $slug ?>"<?= $section === $slug ? ' aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
  </nav>
  <form class="search" action="/search" method="get" role="search">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Search products" aria-label="Search products">
    <button>Search</button>
  </form>
  <nav class="me" aria-label="Account">
    <a href="<?= $user ? '/account/' : '/account/login' ?>"><?= $user ? h(mb_strimwidth($user['username'], 0, 18, '…')) : 'Sign in' ?></a>
    <a class="cart" href="/cart">Cart <b><?= cart_count() ?></b></a>
  </nav>
</header>
<main>
<?php
    $flash = flash();
    if ($flash !== null) {
        echo '<p class="flash" role="status">' . h($flash) . '</p>';
    }
}

function page_close(): void
{
    ?>
</main>
<footer class="foot">
  <div>
    <b>Shop</b>
<?php foreach (CATEGORIES as $slug => $label): ?>
    <a href="/shop?cat=<?= $slug ?>"><?= $label ?></a>
<?php endforeach; ?>
  </div>
  <div>
    <b>Help</b>
    <a href="/track">Track an order</a>
    <a href="/account/register">Create an account</a>
    <a href="/pulse">Shop pulse</a>
    <a href="/about">About and contact</a>
  </div>
  <div>
    <b>Business</b>
    <a href="<?= h(config()['trade_url']) ?>/">Trade portal for resellers</a>
    <a href="/account/insider">Insider drops</a>
    <a href="/staff/login">Staff</a>
  </div>
  <p class="fine">Thockwell Supply Co. is a fictional shop used for security training. Nothing here is for sale.</p>
</footer>
</body>
</html>
<?php
}
