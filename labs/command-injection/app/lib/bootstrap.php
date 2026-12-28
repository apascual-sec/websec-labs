<?php
/**
 * Nightshift: the on-call toolbox's website. It shows the tools and passes what the operator
 * typed to the service of each tool. It never runs a command itself: that happens in the
 * services (services/tool.php), each one a separate process with its own user and its own key.
 */
declare(strict_types=1);

const HOME = '/srv/nightshift';

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

function h(null|string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// slug => [title, port, what it does, [[field, label, sample], ...], a note about the tool]
const TOOLS = [
    'check'     => ['Is it up?', 8242, 'Asks a site for its front page and reports the status and the time it took.',
                    [['url', 'Address', 'http://127.0.0.1:8240/']], 'Output is shown as it comes.'],
    'quoted'    => ['Search the access log', 8243, 'Counts the lines of last night\'s access log that contain a term, and shows the last three.',
                    [['term', 'Search for', 'checkout']], 'The term is quoted, so spaces in it are fine.'],
    'validated' => ['Reverse lookup', 8244, 'Looks up the name on record for an IP address.',
                    [['address', 'IP address', '127.0.0.1']], 'The address is checked before it is used.'],
    'blind'     => ['Does it resolve?', 8245, 'Tells you whether a host name resolves. Yes or no, nothing more.',
                    [['name', 'Host name', 'localhost']], 'The lookup\'s own output is thrown away.'],
    'report'    => ['Weekly report', 8246, 'Writes the weekly report in the background. Reports are kept in a folder the website serves.',
                    [['title', 'Title of the report', 'Week 52']], 'You get the address of the report, not the report.'],
    'webhook'   => ['Test a webhook', 8247, 'Posts a test event to a webhook address, in the background.',
                    [['url', 'Webhook address', 'http://localhost:8241/hooks/test']], 'Nothing comes back and nothing is written to disk. The exploit server on localhost:8241 logs what it receives.'],
    'words'     => ['Word count', 8248, 'Counts the words of a page of the handbook.',
                    [['page', 'Page', 'oncall.md']], 'Page names are checked for spaces and for a short list of words.'],
    'chars'     => ['Disk usage', 8249, 'Shows how much room a data folder takes.',
                    [['folder', 'Folder', 'exports']], 'Characters that chain or substitute commands are refused.'],
    'backup'    => ['Back up folders', 8250, 'Makes a compressed archive of the data folders you name.',
                    [['folders', 'Folders, separated by commas', 'notes,invoices']], 'No shell is involved: the archiver is started directly, with each folder as an argument of its own.'],
    'hidden'    => ['Restart a service', 8251, 'Restarts one of the three services of the platform.',
                    [['service', 'Service', 'web']], 'Only web, db and cache can be restarted.'],
    'label'     => ['Label printer', 8252, 'Prints a short label for a server or a cable. The naming scheme is in the printer\'s shared folder.',
                    [['text', 'Label text', 'rack-3/switch-b']], 'Up to 32 characters from a fixed set. The printer answers "Printed." and nothing else. Its shared/ folder is served at /labels/<file>, for example /labels/naming.txt.'],
];

/** Asks a tool's service to do its job. Returns ['ok' => bool, 'output' | 'error' => string]. */
function run_tool(string $slug, array $fields): array
{
    $context = stream_context_create(['http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => json_encode($fields, JSON_INVALID_UTF8_SUBSTITUTE),
        'timeout' => 20,
        'ignore_errors' => true,
    ]]);
    $answer = @file_get_contents('http://127.0.0.1:' . TOOLS[$slug][1] . '/', false, $context);
    $data   = json_decode((string) $answer, true);
    return is_array($data) ? $data : ['ok' => false, 'error' => 'This tool is busy or restarting. Give it a few seconds and try again.'];
}

function page(string $title, callable $body, int $status = 200): never
{
    http_response_code($status);
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Nightshift</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="name" href="/">Nightshift</a>
  <p class="sub">on-call toolbox · platform team</p>
  <nav><a href="/">Runbook</a><a href="/about">How it works</a></nav>
</header>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Nightshift · if it is three in the morning and you are reading this, the pager was right</span>
  <span>Internal tool. Be kind to production.</span>
</footer>
</body>
</html>
<?php
    exit;
}

function not_found(): never
{
    page('Not found', function () { ?>
<section class="sheet narrow"><p class="tag">404</p><h1>Not in the runbook</h1><p><a class="button" href="/">Back to the runbook</a></p></section>
<?php }, 404);
}
