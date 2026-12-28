<?php
// websec-labs hub: what it knows and where it gets it from.
//
//   /srv/labs/<lab>/lab.json        the manifest of each v2 lab (copied in when the image is built)
//   /run/websec/registry/*.json     SHA-256 of every flag, published by the labs when they start
//   /var/lib/websec-hub/            progress: the hashes of the flags captured so far
//
// The hub never sees a flag in clear until a player submits it.
declare(strict_types=1);

const LABS_DIR     = '/srv/labs';
const REGISTRY_DIR = '/run/websec/registry';
const STATE_FILE   = '/var/lib/websec-hub/progress.json';
const TIERS        = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard', 'final' => 'Final'];

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// `code` in backticks, nothing else. Manifest text is trusted, but escape it anyway.
function prose(string $text): string
{
    return preg_replace('/`([^`]+)`/', '<code>$1</code>', h($text));
}

function labs(): array
{
    static $labs = null;
    if ($labs !== null) {
        return $labs;
    }
    $labs = [];
    foreach (glob(LABS_DIR . '/*/lab.json') ?: [] as $file) {
        $lab = json_decode((string) file_get_contents($file), true);
        if (is_array($lab) && isset($lab['id'], $lab['challenges']) && preg_match('/^[a-z0-9-]+$/', $lab['id'])) {
            $labs[$lab['id']] = $lab;
        }
    }
    uasort($labs, fn ($a, $b) => ($a['order'] ?? 999) <=> ($b['order'] ?? 999));
    return $labs;
}

function extras(): array
{
    static $extras = null;
    return $extras ??= json_decode((string) file_get_contents(__DIR__ . '/catalogue.json'), true);
}

// lab id => [challenge id => sha256]
function registry(): array
{
    static $registry = null;
    if ($registry !== null) {
        return $registry;
    }
    $registry = [];
    foreach (glob(REGISTRY_DIR . '/*.json') ?: [] as $file) {
        $entry = json_decode((string) @file_get_contents($file), true);
        if (is_array($entry) && isset($entry['lab'], $entry['hashes'])) {
            $registry[$entry['lab']] = ($registry[$entry['lab']] ?? []) + $entry['hashes'];
        }
    }
    return $registry;
}

/** A running lab touches a heartbeat file in the registry every few seconds. */
function lab_alive(string $id): bool
{
    foreach (glob(REGISTRY_DIR . '/' . $id . '.*.alive') ?: [] as $beat) {
        if (time() - (int) @filemtime($beat) < 30) {
            return true;
        }
    }
    return false;
}

function status_tag(string $id): string
{
    return lab_alive($id)
        ? '<span class="status is-up">running</span>'
        : '<span class="status is-down">stopped</span>';
}

// sha256 => ['lab' => ..., 'challenge' => ..., 'at' => unix time]
function progress(): array
{
    static $progress = null;
    if ($progress === null) {
        $progress = json_decode((string) @file_get_contents(STATE_FILE), true);
        $progress = is_array($progress) ? $progress : [];
    }
    return $progress;
}

// Challenge ids of a lab whose current flag has been captured.
function solved(string $lab): array
{
    $done = [];
    foreach (registry()[$lab] ?? [] as $challenge => $hash) {
        if (isset(progress()[$hash])) {
            $done[] = $challenge;
        }
    }
    return $done;
}

function score(array $lab): array
{
    $done   = solved($lab['id']);
    $points = 0;
    $total  = 0;
    foreach ($lab['challenges'] as $challenge) {
        $total += $challenge['points'];
        if (in_array($challenge['id'], $done, true)) {
            $points += $challenge['points'];
        }
    }
    return ['done' => count($done), 'of' => count($lab['challenges']), 'points' => $points, 'max' => $total];
}

// Returns the lab and challenge a flag belongs to, and records it. null if it matches nothing.
function submit_flag(string $flag): ?array
{
    $flag = trim($flag);
    if ($flag === '' || strlen($flag) > 200) {
        return null;
    }
    $hash = hash('sha256', $flag);
    foreach (registry() as $lab => $hashes) {
        foreach ($hashes as $challenge => $known) {
            if (!hash_equals($known, $hash)) {
                continue;
            }
            $handle = fopen(STATE_FILE, 'c+');
            flock($handle, LOCK_EX);
            $all = json_decode((string) stream_get_contents($handle), true);
            $all = is_array($all) ? $all : [];
            $new = !isset($all[$hash]);
            if ($new) {
                $all[$hash] = ['lab' => $lab, 'challenge' => $challenge, 'at' => time()];
                ftruncate($handle, 0);
                rewind($handle);
                fwrite($handle, json_encode($all));
            }
            flock($handle, LOCK_UN);
            fclose($handle);
            $title = $challenge;
            foreach (labs()[$lab]['challenges'] ?? [] as $entry) {
                if ($entry['id'] === $challenge) {
                    $title = $entry['title'];
                }
            }
            return ['lab' => $lab, 'challenge' => $challenge, 'title' => $title, 'new' => $new];
        }
    }
    return null;
}

function mode(): string
{
    return ($_COOKIE['mode'] ?? '') === 'blackbox' ? 'blackbox' : 'guided';
}

function flash(?array $message = null): ?array
{
    if ($message !== null) {
        setcookie('flash', json_encode($message), ['path' => '/', 'samesite' => 'Lax']);
        return null;
    }
    $message = json_decode($_COOKIE['flash'] ?? '', true);
    if (isset($_COOKIE['flash'])) {
        setcookie('flash', '', ['expires' => 1, 'path' => '/']);
    }
    return is_array($message) ? $message : null;
}

function page_open(string $title, string $current = ''): void
{
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · websec-labs</title>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/hub.css">
</head>
<body>
<header class="bar">
  <a class="brand" href="/">websec<span>-labs</span></a>
  <nav>
    <a href="/"<?= $current === 'labs' ? ' aria-current="page"' : '' ?>>Labs</a>
    <a href="/how-it-works"<?= $current === 'how' ? ' aria-current="page"' : '' ?>>How it works</a>
    <a href="https://github.com/apascual-sec/websec-labs">GitHub</a>
  </nav>
</header>
<main>
<?php
    $flash = flash();
    if ($flash !== null) {
        echo '<p class="flash flash-' . h($flash['kind'] ?? 'ok') . '" role="status">' . h($flash['text'] ?? '') . '</p>';
    }
}

function page_close(): void
{
    ?>
</main>
<footer class="foot">
  <p>Everything behind these links is vulnerable on purpose. Keep it on 127.0.0.1 and never publish the ports.</p>
  <p>websec-labs is released under the MIT license. Use what you learn on systems you are allowed to test.</p>
</footer>
<script src="/assets/hub.js" defer></script>
</body>
</html>
<?php
}

function flag_form(string $back): string
{
    return '<form class="flagform" method="post" action="/submit">'
         . '<label for="flag">Found a flag?</label>'
         . '<div><input id="flag" name="flag" placeholder="FLAG{…}" autocomplete="off" spellcheck="false" required>'
         . '<input type="hidden" name="back" value="' . h($back) . '">'
         . '<button>Check flag</button></div></form>';
}

// One dot per challenge, grouped by tier; filled when solved.
function tier_dots(array $lab, array $done): string
{
    $out = '';
    foreach (TIERS as $tier => $label) {
        $dots = '';
        foreach ($lab['challenges'] as $challenge) {
            if ($challenge['tier'] === $tier) {
                $dots .= '<i' . (in_array($challenge['id'], $done, true) ? ' class="on"' : '') . '></i>';
            }
        }
        if ($dots !== '') {
            $out .= '<span class="dots dots-' . $tier . '" title="' . $label . '">' . $dots . '</span>';
        }
    }
    return $out;
}
