<?php /** @var string $body @var array $page */ $member = me(); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page['title']) ?></title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<div class="airmail" aria-hidden="true"></div>
<header class="top">
  <a class="brand" href="/">Pigeonpost<span>par avion</span></a>
  <nav>
    <?php if ($member): ?><a href="/">Dashboard</a><a href="/team">Team</a><a href="/settings">Settings</a><?php endif; ?>
    <a href="/docs">API</a>
    <a href="<?= h(substr(cfg('app_url'), 0, -1)) ?>2/">Status</a>
  </nav>
  <div class="who">
    <?php if ($member): ?>
    <span><?= h($member['display']) ?></span>
    <form method="post" action="/logout"><button class="link">sign out</button></form>
    <?php else: ?>
    <a href="/login">Sign in</a><a class="button" href="/register">Create an account</a>
    <?php endif; ?>
  </div>
</header>
<main>
<?= $body ?>
</main>
<footer class="bottom">Pigeonpost · transactional email, delivered · <a href="/docs">API reference</a></footer>
</body>
</html>
