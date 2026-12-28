<?php
/**
 * Pigeonpost Status. A small page on its own port, written by the support team.
 * It shows the components and, when the address names an incident, the updates for it.
 */
$incident = isset($_GET['incident']) && is_string($_GET['incident']) ? $_GET['incident'] : '';
$parts    = ['API' => 'operational', 'Dashboard' => 'operational', 'Delivery' => 'operational', 'Webhooks' => 'degraded'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pigeonpost Status</title>
<style>
  body { margin: 0; font: 16px/1.5 system-ui, sans-serif; background: #f8f4ea; color: #1b2748; }
  main { max-width: 680px; margin: 0 auto; padding: 40px 20px; }
  h1 { font: 800 30px Georgia, serif; margin: 0 0 6px; }
  ul { list-style: none; padding: 0; margin: 24px 0; border: 1px solid #d9d2c0; background: #fffdf8; }
  li { display: flex; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid #d9d2c0; }
  li:last-child { border-bottom: 0; }
  .operational { color: #1d7a46; } .degraded { color: #b9621b; }
  .incident { background: #fff5d6; border-left: 4px solid #b9621b; padding: 12px 16px; }
  a { color: #24479b; }
</style>
</head>
<body>
<main>
  <h1>Pigeonpost Status</h1>
  <p>Is it us? Usually not. <a href="/?incident=PP-2291">Latest incident: PP-2291</a></p>
  <?php if ($incident !== ''): ?>
  <div class="incident">
    <p><strong>Incident <?= $incident ?></strong></p>
    <p>Webhook deliveries are delayed by up to two minutes. We are working on it.</p>
  </div>
  <?php endif; ?>
  <ul>
    <?php foreach ($parts as $name => $state): ?>
    <li><span><?= $name ?></span><span class="<?= $state ?>"><?= $state ?></span></li>
    <?php endforeach; ?>
  </ul>
</main>
</body>
</html>
