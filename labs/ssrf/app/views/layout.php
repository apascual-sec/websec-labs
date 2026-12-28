<?php /** @var string $body @var string $title */ ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="masthead">
  <p class="dateline">Monday 28 December 2026 · your shelf, 12 links</p>
  <a class="nameplate" href="/">Dogear</a>
  <p class="motto">Keep your place on the web</p>
  <nav class="sections">
    <?php foreach (TOOLS as $id => $tool): ?>
    <a href="/<?= h($id) ?>"><?= h($tool[0]) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<main>
<?= $body ?>
</main>
<footer class="imprint">
  <span>Dogear · a reading shelf, since 2019</span>
  <span><a href="/health">Service health</a></span>
</footer>
</body>
</html>
