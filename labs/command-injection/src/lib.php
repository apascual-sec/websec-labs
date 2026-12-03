<?php
// Shared chrome + state for the Command Injection range. Teaching code: intentionally
// minimal and intentionally vulnerable. Flags are NEUTRAL so solving one never reveals
// which technique it needed.

// ---- flags -------------------------------------------------------------------
// The container generates a random set of flags on its first start (docker/entrypoint.sh).
// This code only ever sees their SHA-256, so reading lib.php or the hash file never gives a
// flag away. Labs whose own endpoint hands the flag out read it with flag_value().
const FLAG_STATE = '/var/lib/websec';

function flag_hashes(): array {
    static $hashes = null;
    if ($hashes === null) {
        $raw = @file_get_contents(FLAG_STATE . '/hashes.json');
        $hashes = $raw ? (json_decode($raw, true) ?: []) : [];
    }
    return $hashes;
}

// Which lab does this flag belong to? null if it matches none.
function flag_slug(string $flag): ?string {
    if ($flag === '') return null;
    $hash = hash('sha256', $flag);
    foreach (flag_hashes() as $slug => $h) {
        if (hash_equals($h, $hash)) return $slug;
    }
    return null;
}

function flag_value(string $slug): string {
    return trim((string) @file_get_contents(FLAG_STATE . "/flags/$slug.flag"));
}

// slug, display name, path, theme/teaser, difficulty (1-3)
function LABS(): array {
    return [
        ['inband',      'NetPing',     '/u_inband/',      'Network tools · host diagnostics',     1],
        ['blindtime',   'DomainCheck', '/u_blindtime/',   'Domain availability checker',          2],
        ['redirect',    'ReportGen',   '/u_redirect/',    'Report builder · exports',             2],
        ['oob',         'HookTest',    '/u_oob/',         'Webhook & uptime tester',              3],
        ['bypasswords', 'WordCount',   '/u_bypasswords/', 'Text tools · file statistics',         2],
        ['bypasschars', 'StatusBot',   '/u_bypasschars/', 'URL status monitor',                   2],
        ['arginject',   'BackupTool',  '/u_arginject/',   'Backup & archive utility',             3],
        ['disablefunc', 'SysPanel',    '/u_disablefunc/', 'Server diagnostics console',           3],
        ['capstone',    'OpsConsole',  '/u_capstone/',    'Internal ops console · deploy',        3],
        ['commix',      'ServerTools', '/u_commix/',      'Server maintenance utilities',         2],
    ];
}

function solved_set(): array {
    return array_values(array_filter(array_map('trim', explode(',', $_COOKIE['solved'] ?? ''))));
}
function is_solved(string $slug): bool { return in_array($slug, solved_set(), true); }

// ---- landing chrome -------------------------------------------------------
function page_head(string $title): void {
    $t = htmlspecialchars($title);
    echo <<<HTML
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$t · shellbox</title><link rel="stylesheet" href="/style.css"></head><body>
<div class="nav"><div class="brand">shell<span>box</span></div>
<div class="links"><a href="/">Labs</a><a href="/reference/">Reference</a></div></div>
<div class="wrap">
HTML;
}
function page_foot(): void {
    echo '<footer>shellbox · command-injection range · intentionally vulnerable · PHP + Apache · loopback only</footer></div></body></html>';
}

// ---- bespoke lab-page chrome ----------------------------------------------
// Each lab renders its OWN look; doc_open injects the per-page accent/theme CSS.
function doc_open(string $title, string $css): void {
    $t = htmlspecialchars($title);
    echo "<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\">\n";
    echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n";
    echo "<title>$t · shellbox</title><link rel=\"stylesheet\" href=\"/style.css\">\n";
    echo "<style>$css</style></head><body>\n";
    echo "<div class=\"nav\"><div class=\"brand\">shell<span>box</span></div>";
    echo "<div class=\"links\"><a href=\"/\">Labs</a><a href=\"/reference/\">Reference</a></div></div>\n";
}
function doc_close(): void { echo "</body></html>"; }

// Objective banner — states the concrete goal (what to achieve, which flag file).
function objective(string $html): string {
    return "<div class=\"obj\"><b>Objective</b><span>$html</span></div>";
}

// Collapsible, progressive hints. They nudge toward the technique, never hand the flag.
function hints_block(array $hints): string {
    $items = '';
    foreach ($hints as $i => $h) {
        $n = $i + 1;
        $items .= "<details class=\"hint\"><summary>Hint $n</summary><p>$h</p></details>";
    }
    return "<details class=\"hints\"><summary>Hints</summary><div class=\"hintwrap\">$items</div></details>";
}

// Flag submit form (POST). Style via .sf / .sol.
function submit_form(string $slug): string {
    $s   = htmlspecialchars($slug);
    $sol = is_solved($slug) ? "<span class=\"sol\">solved ✓</span>" : "";
    return "<form method=\"post\" action=\"/submit.php\" class=\"sf\">$sol"
         . "<input name=\"flag\" placeholder=\"FLAG{…}\" autocomplete=\"off\">"
         . "<input type=\"hidden\" name=\"from\" value=\"$s\">"
         . "<button>Submit flag</button></form>";
}

// ---- command-lab helpers --------------------------------------------------
// Run a shell command and return stdout+stderr. Uses proc_open (NOT shell_exec/
// system/exec) so the labs keep working even when those functions are disabled —
// which they are, globally, in this range (see docker/php.ini). The user input is
// still concatenated into the shell string by each lab: the injection is intact.
function run_sh(string $cmd): string {
    $desc = [1 => ['pipe','w'], 2 => ['pipe','w']];
    $p = proc_open(['/bin/sh','-c',$cmd], $desc, $pipes);
    if (!is_resource($p)) return '';
    $out = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
    return $out;
}

// Terminal-style output panel for reflected command output (in-band labs).
function term(string $cmd, string $out): string {
    $c = htmlspecialchars($cmd);
    $o = htmlspecialchars($out);
    return "<div class=\"term\"><div class=\"tbar\"><i></i><i></i><i></i>"
         . "<span>sh</span></div><pre><span class=\"ps\">$ </span>$c\n$o</pre></div>";
}
// Plain reflected-output panel (no shell framing).
function out_panel(string $out, string $label = 'Output'): string {
    $l = htmlspecialchars($label);
    $o = htmlspecialchars($out);
    return "<div class=\"outp\"><div class=\"muted\">$l</div><pre>$o</pre></div>";
}
