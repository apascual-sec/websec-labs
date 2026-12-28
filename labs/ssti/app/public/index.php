<?php
/** Confetti front controller. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

function posted_text(): string
{
    $text = $_POST['text'] ?? null;
    if ($text === null && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'json')) {
        $text = json_decode((string) file_get_contents('php://input'), true)['text'] ?? null;
    }
    return is_string($text) ? mb_substr($text, 0, 4000) : '';
}

if ($path === '/' && $method === 'GET') {
    page('Studio', function () { ?>
<section class="hero">
  <p class="tag">Invitations · cards · party paper</p>
  <h1>Say it on paper. We will fill in the names.</h1>
  <p class="lead">Ten small tools, each with a line for you to write. Type something and see it printed.</p>
</section>
<ol class="tools">
  <?php $number = 0; foreach (TOOLS as $slug => [$title, , $what, , , , $colour]): $number++; ?>
  <li class="<?= $colour ?>"><a href="/tool/<?= $slug ?>"><span class="no"><?= sprintf('%02d', $number) ?></span><strong><?= h($title) ?></strong><p><?= h($what) ?></p></a></li>
  <?php endforeach; ?>
</ol>
<?php });
}

if ($path === '/about' && $method === 'GET') {
    page('How it is made', function () { ?>
<p class="tag">Behind the counter</p>
<h1>How it is made</h1>
<section class="sheet prose">
  <p>Confetti started as one script that printed invitations and grew a tool at a time. Whoever built a tool picked the language they liked that year, so the studio now speaks Python, PHP, JavaScript and Ruby, and uses a different template engine almost everywhere.</p>
  <p>This website does not print anything. It hands what you type to the <strong>rendering service</strong> of the tool you are using, which pastes your text into the tool's template, renders it and sends the card back.</p>
  <p>Every rendering service is a separate program under its own system account, and keeps the key of its printer in its own folder: <code>/srv/confetti/&lt;tool&gt;/secret.txt</code>. A service can read its own key and nobody else's.</p>
  <p>Everything is scriptable: <code>curl -s <?= h(cfg('app_url')) ?>/api/thanks --data-urlencode 'text=hello'</code> answers in JSON.</p>
</section>
<?php });
}

if (preg_match('#^/api/([a-z]{3,12})$#', $path, $found) && $method === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    if (!isset(TOOLS[$found[1]])) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'No such tool.']), "\n";
        exit;
    }
    echo json_encode(render_with($found[1], posted_text()), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    exit;
}

if (preg_match('#^/tool/([a-z]{3,12})$#', $path, $found) && in_array($method, ['GET', 'POST'], true)) {
    $slug = $found[1];
    if (!isset(TOOLS[$slug])) {
        not_found();
    }
    [$title, , $what, $label, $sample, $where, $colour] = TOOLS[$slug];
    $text   = $method === 'POST' ? posted_text() : $sample;
    $result = $method === 'POST' ? render_with($slug, $text) : null;
    $number = array_search($slug, array_keys(TOOLS), true) + 1;
    page($title, function () use ($slug, $title, $what, $label, $where, $colour, $text, $result, $number) { ?>
<p class="tag">Tool <?= sprintf('%02d', $number) ?></p>
<h1><?= h($title) ?></h1>
<p class="lead"><?= h($what) ?></p>
<div class="bench">
  <section class="sheet">
    <form method="post" action="/tool/<?= $slug ?>">
      <label for="text"><?= h($label) ?></label>
      <textarea id="text" name="text" rows="<?= $slug === 'newsletter' ? 6 : 3 ?>" spellcheck="false"><?= h($text) ?></textarea>
      <button class="button">Print a proof</button>
    </form>
    <p class="small"><?= h($where) ?></p>
    <p class="small"><code>curl -s <?= h(cfg('app_url')) ?>/api/<?= $slug ?> --data-urlencode 'text=…'</code></p>
  </section>
  <section class="proof <?= $colour ?>">
    <?php if ($result === null): ?>
    <p class="waiting">Your proof will appear here.</p>
    <?php elseif (!empty($result['ok'])): ?>
    <pre class="card"><?= h((string) ($result['output'] ?? '')) ?></pre>
    <?php else: ?>
    <p class="tag">The press stopped</p>
    <pre class="jam"><?= h((string) ($result['error'] ?? 'Unknown error')) ?></pre>
    <?php endif; ?>
  </section>
</div>
<?php });
}

not_found();
