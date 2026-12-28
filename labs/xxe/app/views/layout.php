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
<div class="bars" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
<header class="head">
  <a class="logo" href="/"><span class="target" aria-hidden="true"></span>Paperjam</a>
  <nav>
    <?php foreach (TOOLS as $id => $tool): ?>
    <a href="/<?= h($id) ?>"><?= h($tool[1]) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<main>
<?= $body ?>
</main>
<footer class="foot">
  <span>Paperjam back office · Calle Imprenta 14 · build 4.2.1</span>
  <a href="/about">About this system</a>
</footer>
</body>
</html>
