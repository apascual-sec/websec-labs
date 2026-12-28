<?php
/** @var string $body @var array $page */
$member = me();
$nonce  = $page['nonce'] ? ' nonce="' . h($page['nonce']) . '"' : '';
$door   = $page['door'] ?? null;
$notice = flash();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page['title']) ?></title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
<script src="/assets/site.js" defer<?= $nonce ?>></script>
</head>
<body<?= $door ? ' class="door door-' . h($door) . '"' : '' ?>>
<?php if ($door === 'backroom'): ?>
<header class="doorbar">
  <a class="doorname" href="/backroom/inbox">Staplebound · back room</a>
  <nav><a href="/backroom/inbox">Inbox</a><a href="/backroom/lockers">Lockers</a><a href="/">Back to the site</a></nav>
</header>
<?php elseif ($door === 'console'): ?>
<header class="doorbar">
  <a class="doorname" href="/console/requests">Staplebound · console</a>
  <nav><a href="/console/requests">Maker requests</a><a href="/console/settings">Settings</a><a href="/">Back to the site</a></nav>
</header>
<?php else: ?>
<p class="strip">Swap zines by post · no money changes hands · stapled, folded or sewn</p>
<header class="masthead">
  <a class="wordmark" href="/">Staplebound</a>
  <nav class="mainnav">
    <a href="/shelf">Shelf</a>
    <a href="/board">Board</a>
    <a href="/meets">Meets</a>
    <a href="/members">Members</a>
  </nav>
  <form class="quicksearch" action="/search" role="search">
    <input name="q" type="search" placeholder="Search the shelf" aria-label="Search the shelf">
  </form>
  <div class="who">
    <?php if ($member): ?>
    <a href="/account"><?= h($member['username']) ?></a>
    <form method="post" action="/account/logout"><button class="plain">sign out</button></form>
    <?php else: ?>
    <a href="/account/login">Sign in</a>
    <a class="btn small" href="/account/register">Join</a>
    <?php endif; ?>
  </div>
</header>
<?php endif; ?>

<main>
<?php if ($notice !== null): ?>
<p class="flash" role="status"><?= h($notice) ?></p>
<?php endif; ?>
<?= $body ?>
</main>

<?php if (!$door): ?>
<footer class="colophon">
  <div>
    <p class="foot-title">Staplebound</p>
    <p>A swap board for self-published things. Run by volunteers since 2021.</p>
  </div>
  <nav>
    <p class="foot-title">Handy</p>
    <a href="/badge">Fair badge maker</a>
    <a href="/widget">Shelf widget</a>
    <a href="/support">Support</a>
  </nav>
  <nav>
    <p class="foot-title">Something wrong?</p>
    <a href="/report" data-report>Report this page</a>
    <a href="/backroom/login">Back room</a>
    <a href="/console/login">Console</a>
  </nav>
</footer>
<?php endif; ?>
</body>
</html>
