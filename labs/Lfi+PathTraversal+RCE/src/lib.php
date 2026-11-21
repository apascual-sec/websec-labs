<?php
// Shared chrome + state for the inclusio range. Teaching code: intentionally minimal.
// Flags are deliberately NEUTRAL — solving a challenge must never reveal its technique.

function FLAGS(): array {
    return [
        'load'     => 'FLAG{inclusio_a3f90c17}',
        'download' => 'FLAG{inclusio_7c21b8e4}',
        'lang'     => 'FLAG{inclusio_1f6d4a90}',
        'docs'     => 'FLAG{inclusio_9b03e7c5}',
        'render'   => 'FLAG{inclusio_4e8a2f61}',
        'audit'    => 'FLAG{inclusio_c05d9342}',
        'plugins'  => getenv('RCE_FLAG') ?: 'FLAG{inclusio_6a1e7b88}',
        'theme'    => getenv('RFI_FLAG') ?: 'FLAG{inclusio_2d94f0a3}',
    ];
}

// slug, display name, path, param, difficulty (1-3), neutral default value
function CHALLENGES(): array {
    return [
        ['load',     'Page Loader',       '/load/',     'page',     1, 'home.php'],
        ['download', 'File Download',      '/download/', 'file',     1, 'home'],
        ['lang',     'Localization',       '/lang/',     'locale',   2, 'en'],
        ['docs',     'Document Viewer',    '/docs/',     'doc',      2, 'home.php'],
        ['render',   'Template Gallery',   '/render/',   'template', 2, 'home.php'],
        ['audit',    'Audit Log',          '/audit/',    'view',     2, 'home.php'],
        ['plugins',  'Plugin Loader',      '/plugins/',  'module',   3, 'pages/home.php'],
        ['theme',    'Theme Proxy',        '/theme/',    'src',      3, 'pages/home.php'],
    ];
}

function solved_set(): array {
    return array_values(array_filter(array_map('trim', explode(',', $_COOKIE['solved'] ?? ''))));
}
function is_solved(string $slug): bool { return in_array($slug, solved_set(), true); }

function page_head(string $title): void {
    $t = htmlspecialchars($title);
    echo <<<HTML
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$t · inclusio</title><link rel="stylesheet" href="/style.css"></head><body>
<div class="nav"><div class="brand">inclus<span>io</span></div>
<div class="links"><a href="/">Challenges</a><a href="/reference/">Reference</a></div></div>
<div class="wrap">
HTML;
}
function page_foot(): void {
    echo '<footer>inclusio · file inclusion range · intentionally vulnerable · loopback only</footer></div></body></html>';
}

// --- helpers for the bespoke challenge pages -------------------------------
// Each challenge renders its OWN look; these keep the shell + flag submit consistent.

function doc_open(string $title, string $css): void {
    $t = htmlspecialchars($title);
    echo "<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\">\n";
    echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n";
    echo "<title>$t · inclusio</title><link rel=\"stylesheet\" href=\"/style.css\">\n";
    echo "<style>$css</style></head><body>\n";
    echo "<div class=\"nav\"><div class=\"brand\">inclus<span>io</span></div>";
    echo "<div class=\"links\"><a href=\"/\">Challenges</a><a href=\"/reference/\">Reference</a></div></div>\n";
}
function doc_close(): void { echo "</body></html>"; }

// The URL the player is manipulating, shown as a browser-style bar is up to each page;
// this just gives the current request line.
function current_url(): string {
    return '127.0.0.1:8001' . ($_SERVER['REQUEST_URI'] ?? '/');
}

// Flag submit form (POST). Place it anywhere in a page's own layout; style via .sf/.sol.
function submit_form(string $slug): string {
    $s   = htmlspecialchars($slug);
    $sol = is_solved($slug) ? "<span class=\"sol\">solved ✓</span>" : "";
    return "<form method=\"post\" action=\"/submit.php\" class=\"sf\">$sol"
         . "<input name=\"flag\" placeholder=\"FLAG{…}\" autocomplete=\"off\">"
         . "<input type=\"hidden\" name=\"from\" value=\"$s\">"
         . "<button>Submit flag</button></form>";
}

// Quick param-change form (GET) so the player can try values without editing the URL by hand.
function try_form(string $param, string $value, string $placeholder = ''): string {
    $p = htmlspecialchars($param);
    $v = htmlspecialchars($value);
    $ph = htmlspecialchars($placeholder ?: $param . '…');
    return "<form method=\"get\" class=\"tryf\"><input name=\"$p\" value=\"$v\" placeholder=\"$ph\" autocomplete=\"off\"><button>Go</button></form>";
}

// Objective banner — states the concrete target (file/path/value) so the player isn't guessing.
function objective(string $html): string {
    return "<div class=\"obj\"><b>Objective</b><span>$html</span></div>";
}

// Collapsible "Hints" button. Each hint opens on its own, so the player takes only what they need.
// Hints nudge toward the technique — they never hand over the flag.
function hints_block(array $hints): string {
    $items = '';
    foreach ($hints as $i => $h) {
        $n = $i + 1;
        $items .= "<details class=\"hint\"><summary>Hint $n</summary><p>$h</p></details>";
    }
    return "<details class=\"hints\"><summary>Hints</summary><div class=\"hintwrap\">$items</div></details>";
}
