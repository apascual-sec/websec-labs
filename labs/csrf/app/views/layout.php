<?php
/** @var string $body @var array $page */
$member = me();
$area   = explode('/', trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'))[0];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page['title']) ?></title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
<?php if ($area === 'admin'): ?><script src="/assets/admin.js" defer></script><?php endif; ?>
</head>
<body class="area-<?= h($area === '' ? 'home' : $area) ?>">
<header class="bar">
  <a class="brand" href="/"><span class="note">10</span>tenner</a>
  <?php if ($member): ?>
  <nav>
    <a href="/houses">Houses</a>
    <a href="/statement">Statement</a>
    <a href="/contacts">Contacts</a>
    <a href="/pay">Pay</a>
    <a href="/inbox">Inbox</a>
  </nav>
  <div class="me">
    <a href="/account"><?= h($member['display']) ?></a>
    <form method="post" action="/account/logout"><button class="ghost">Sign out</button></form>
  </div>
  <?php else: ?>
  <div class="me"><a href="/account/login">Sign in</a> <a class="button small" href="/account/register">Join</a></div>
  <?php endif; ?>
</header>
<main>
<?= $body ?>
</main>
<footer class="foot">
  <span>Tenner · the house kitty, since 2016</span>
  <span><a href="/legacy/settings">Old settings page</a> · <a href="/admin">Operators</a></span>
</footer>
</body>
</html>
