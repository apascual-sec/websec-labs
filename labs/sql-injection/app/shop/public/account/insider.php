<?php
require __DIR__ . '/../../lib/bootstrap.php';
require __DIR__ . '/../../lib/layout.php';
boot();

$me = customer();
if (!$me || $me['tier'] !== 'insider') {
    http_response_code(403);
    page_open('Insider drops');
    echo '<section class="notice-page"><div class="big-key">i</div><h1>Insider members only</h1>'
       . '<p>Insider is our invite-only tier: early access to limited runs, a few days before they go public. '
       . 'Invitations go out by email to long-standing customers.</p>'
       . '<p>' . ($me ? 'Your account is on the <span class="tag">' . h($me['tier']) . '</span> tier.' : '<a class="btn" href="/account/login">Sign in</a>') . '</p></section>';
    page_close();
    exit;
}

$drops = db('insider')->query('SELECT title, unlock_code, opens_on FROM insider_drops ORDER BY opens_on')->fetch_all(MYSQLI_ASSOC);

page_open('Insider drops');
?>
<section class="narrow">
  <nav class="crumbs"><a href="/account/">Your account</a> / Insider drops</nav>
  <h1>Insider drops</h1>
  <p class="lead">Enter the unlock code at checkout on the day the drop opens. Codes are personal to Insider members.</p>
  <table class="lines">
    <thead><tr><th>Drop</th><th>Opens</th><th>Unlock code</th></tr></thead>
    <tbody>
<?php foreach ($drops as $drop): ?>
      <tr><td><?= h($drop['title']) ?></td><td><?= h($drop['opens_on']) ?></td><td><code><?= h($drop['unlock_code']) ?></code></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php page_close();
