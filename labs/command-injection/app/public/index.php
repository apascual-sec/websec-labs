<?php
/** Nightshift front controller. */
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

/** Every field of the form, as text. Tools pick the ones they know. */
function posted(): array
{
    $sent = $_POST;
    if (str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'json')) {
        $sent = json_decode((string) file_get_contents('php://input'), true) ?: [];
    }
    return array_filter(array_map(fn($value) => is_string($value) ? mb_substr($value, 0, 2000) : null, $sent), 'is_string');
}

/** A file from a folder that a tool shares with the website. */
function shared_file(string $folder, string $name): never
{
    $file = HOME . '/' . $folder . '/' . $name;
    if (!preg_match('/^[A-Za-z0-9._-]{1,40}$/', $name) || $name[0] === '.' || !is_file($file) || !is_readable($file)) {
        not_found();
    }
    header('Content-Type: text/plain; charset=utf-8');
    readfile($file);
    exit;
}

if ($path === '/' && $method === 'GET') {
    page('Runbook', function () { ?>
<section class="intro">
  <p class="tag">Runbook</p>
  <h1>Eleven small tools for a long night.</h1>
  <p class="lead">Each one does a single job by running a single command on the server. Fill in the blank and press the button.</p>
</section>
<ol class="tools">
  <?php $number = 0; foreach (TOOLS as $slug => [$title, , $what]): $number++; ?>
  <li><a href="/tool/<?= $slug ?>"><span class="box" aria-hidden="true"></span><span class="no">Step <?= $number ?></span><strong><?= h($title) ?></strong><span class="what"><?= h($what) ?></span></a></li>
  <?php endforeach; ?>
</ol>
<?php });
}

if ($path === '/about' && $method === 'GET') {
    page('How it works', function () { ?>
<p class="tag">For whoever inherits this</p>
<h1>How it works</h1>
<section class="sheet prose">
  <p>Nightshift is a web page in front of eleven small programs. Each program belongs to one tool, runs under its own system account in its own folder, <code>/srv/nightshift/&lt;tool&gt;/</code>, and does its job by running a command there with <code>/bin/sh</code>.</p>
  <p>Every tool keeps the key it needs for its job in <code>secret.txt</code>, in its own folder. A tool can read its own key and nobody else's.</p>
  <p>Two folders are shared with this website: the <code>reports/</code> folder of the weekly report, at <code>/reports/&lt;file&gt;</code>, and the <code>shared/</code> folder of the label printer, at <code>/labels/&lt;file&gt;</code>.</p>
  <p>Everything is scriptable: <code>curl -s <?= h(cfg('app_url')) ?>/api/check --data-urlencode 'url=http://127.0.0.1:8240/'</code> answers in JSON. Fields are the same as in the forms.</p>
</section>
<?php });
}

if (preg_match('#^/reports/([^/]+)$#', $path, $found) && $method === 'GET') {
    shared_file('report/reports', $found[1]);
}
if (preg_match('#^/labels/([^/]+)$#', $path, $found) && $method === 'GET') {
    shared_file('label/shared', $found[1]);
}

if (preg_match('#^/api/([a-z]{3,12})$#', $path, $found) && $method === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    if (!isset(TOOLS[$found[1]])) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'No such tool.']), "\n";
        exit;
    }
    echo json_encode(run_tool($found[1], posted()), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE), "\n";
    exit;
}

if (preg_match('#^/tool/([a-z]{3,12})$#', $path, $found) && in_array($method, ['GET', 'POST'], true)) {
    $slug = $found[1];
    if (!isset(TOOLS[$slug])) {
        not_found();
    }
    [$title, , $what, $fields, $note] = TOOLS[$slug];
    $sent   = $method === 'POST' ? posted() : [];
    $result = $method === 'POST' ? run_tool($slug, $sent) : null;
    $number = array_search($slug, array_keys(TOOLS), true) + 1;
    page($title, function () use ($slug, $title, $what, $fields, $note, $sent, $result, $number) { ?>
<p class="tag">Step <?= $number ?> of <?= count(TOOLS) ?></p>
<h1><?= h($title) ?></h1>
<p class="lead"><?= h($what) ?></p>
<div class="bench">
  <section class="sheet">
    <form method="post" action="/tool/<?= $slug ?>">
      <?php foreach ($fields as [$name, $label, $sample]): ?>
      <label for="<?= $name ?>"><?= h($label) ?></label>
      <?php if ($slug === 'hidden'): ?>
      <select id="<?= $name ?>" name="<?= $name ?>"><?php foreach (['web', 'db', 'cache'] as $option): ?><option<?= ($sent[$name] ?? '') === $option ? ' selected' : '' ?>><?= $option ?></option><?php endforeach; ?></select>
      <!-- <label for="tag">Tag for the changelog</label> <input id="tag" name="tag">  hidden until the changelog page is finished -->
      <?php else: ?>
      <input id="<?= $name ?>" name="<?= $name ?>" value="<?= h($sent[$name] ?? $sample) ?>" spellcheck="false" autocomplete="off">
      <?php endif; ?>
      <?php endforeach; ?>
      <button class="button">Run</button>
    </form>
    <p class="small"><?= h($note) ?></p>
    <p class="small">This tool's key: <code><?= HOME ?>/<?= $slug ?>/secret.txt</code></p>
    <p class="small"><code>curl -s <?= h(cfg('app_url')) ?>/api/<?= $slug ?> --data-urlencode '<?= h($fields[0][0]) ?>=…'</code></p>
  </section>
  <section class="screen">
    <p class="bar"><span></span><span></span><span></span> <?= h($slug) ?>@nightshift</p>
    <?php if ($result === null): ?>
    <pre class="idle">$ _</pre>
    <?php elseif (!empty($result['ok'])): ?>
    <pre><?= h((string) ($result['output'] ?? '')) ?></pre>
    <?php else: ?>
    <pre class="refused"><?= h((string) ($result['error'] ?? 'Unknown error')) ?></pre>
    <?php endif; ?>
  </section>
</div>
<?php });
}

not_found();
