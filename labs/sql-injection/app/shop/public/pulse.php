<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
boot();

function browser_name(string $agent): string
{
    foreach (['Edg/' => 'Edge', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari', 'curl/' => 'curl'] as $needle => $name) {
        if (str_contains($agent, $needle)) {
            return $name;
        }
    }
    return 'Another browser';
}

function device_name(string $agent): string
{
    foreach (['iPhone' => 'iPhone', 'Android' => 'Android', 'Macintosh' => 'Mac', 'Windows' => 'Windows', 'Linux' => 'Linux'] as $needle => $name) {
        if (str_contains($agent, $needle)) {
            return $name;
        }
    }
    return 'unknown device';
}

function ago(string $when): string
{
    $seconds = max(0, time() - strtotime($when));
    return $seconds < 90 ? 'just now' : ($seconds < 5400 ? round($seconds / 60) . ' min ago' : round($seconds / 3600) . ' h ago');
}

$views = db('traffic')->query('SELECT path, agent, seen_at FROM pageviews ORDER BY id DESC LIMIT 14')->fetch_all(MYSQLI_ASSOC);

page_open('Shop pulse');
?>
<section class="narrow">
  <h1>Shop pulse</h1>
  <p class="lead">What people are looking at right now. No names, no addresses: just the page and the kind of browser.</p>
  <ol class="pulse">
<?php foreach ($views as $view): ?>
    <li>
      <span class="pulse-path"><?= h($view['path']) ?></span>
      <span class="pulse-who"><?= browser_name($view['agent']) ?> on <?= device_name($view['agent']) ?></span>
      <time><?= ago($view['seen_at']) ?></time>
    </li>
<?php endforeach; ?>
  </ol>
</section>
<?php page_close();
