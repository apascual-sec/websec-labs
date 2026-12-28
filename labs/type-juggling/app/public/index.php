<?php
/** Close Enough: every request comes through here. A round's own code is in rounds/<name>.php. */
declare(strict_types=1);

require '/srv/app/lib/bootstrap.php';

$path   = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/') {
    $cards = '';
    foreach (ROUNDS as $slug => [$title, $question]) {
        [$number, $name] = explode(' · ', $title);
        $cards .= '<li><a href="/round/' . $slug . '"><span class="no">' . h($number) . '</span><strong>' . h($name) . '</strong><span class="what">' . h($question) . '</span></a></li>';
    }
    page('Rounds', '<section class="hero"><p class="kicker">Tonight\'s show</p><h1>Nine questions. Nearly right is right.</h1><p class="lead">Every round asks for an answer you cannot possibly know, and marks it with a comparison that is a little too forgiving. Each round shows its own code.</p></section><ol class="rounds">' . $cards . '</ol>');
}

if ($path === '/about') {
    page('How answers are marked', '<section class="sheet prose"><p class="kicker">How answers are marked</p><h1>Loosely</h1>
<p>The machine is written in PHP 8.3. When it compares two things with <code>==</code> and they are not of the same type, PHP changes one of them first. Most of tonight\'s rounds turn on that.</p>
<table>
<tr><th>Sending an answer</th><td>A form field, or JSON for round 1: <code>curl -s http://127.0.0.1:8340/round/truth -H \'Content-Type: application/json\' -d \'{"answer":"kestrel"}\'</code></td></tr>
<tr><th>Types you can send</th><td>A form field is always text, or an array (<code>answer[]=x</code>). JSON can also carry numbers, <code>true</code>, <code>false</code>, <code>null</code> and lists.</td></tr>
<tr><th>The reply</th><td>The page shows what the host said. With <code>Accept: application/json</code> you get it as JSON.</td></tr>
<tr><th>The code</th><td>Under every round. <code>secret()</code> is something only the studio knows, and <code>prize()</code> is what you are here for.</td></tr>
</table></section>');
}

if (preg_match('#^/round/([a-z]+)$#', $path, $found) && isset(ROUNDS[$found[1]])) {
    $round = $found[1];
    [$title, $question, $fields] = ROUNDS[$round];
    [$number, $name] = explode(' · ', $title);
    $file = '/srv/app/rounds/' . $round . '.php';
    $said = null;
    if ($method === 'POST') {
        $body = (string) file_get_contents('php://input');
        $json = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'json') ? json_decode($body, true) : (is_string($_POST['json'] ?? null) ? json_decode($_POST['json'], true) : null);
        require $file;
        try {
            $said = play(['query' => $_GET, 'form' => $_POST, 'json' => $json, 'body' => $body]);
        } catch (Throwable $problem) {
            $said = 'PHP Fatal error:  Uncaught ' . get_class($problem) . ': ' . $problem->getMessage() . ' in ' . basename($problem->getFile()) . ':' . $problem->getLine();
        }
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['host' => $said], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
            exit;
        }
    }
    $inputs = '';
    foreach ($fields as [$field, $label, $placeholder, $extra]) {
        $value   = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        $inputs .= '<label>' . h($label) . ' <input type="text" name="' . h($field) . '" value="' . h($value) . '" placeholder="' . h($placeholder) . '" autocomplete="off" spellcheck="false" ' . $extra . '></label>';
    }
    page($name, '<p class="crumbs"><a href="/">Rounds</a> / ' . h($number) . '</p><h1>' . h($name) . '</h1><p class="lead">' . h($question) . '</p>
<div class="bench"><section class="sheet"><h2>Your answer</h2><form class="stack" method="post" action="/round/' . $round . '">' . $inputs . '<button class="button">Lock it in</button></form>'
        . ($said !== null ? '<p class="said"><b>The host</b>' . h($said) . '</p>' : '<p class="small">Or from a terminal: <code>curl -s http://127.0.0.1:8340/round/' . $round . ' -H \'Accept: application/json\' -d \'' . h($fields[0][0]) . '=…\'</code></p>')
        . '</section><section class="code"><h2>The code of this round</h2><pre>' . h((string) file_get_contents($file)) . '</pre></section></div>');
}

not_found();
