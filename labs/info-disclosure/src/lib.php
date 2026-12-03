<?php
// Shared chrome + state for the leakhunt (information-disclosure) range.
// Teaching code: intentionally minimal and intentionally leaky. Flags are NEUTRAL.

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
        ['htmlsecret', 'LaunchPad',    '/u_htmlsecret/', 'Product site · coming soon',        1],
        ['jsbundle',   'TaskFlow',     '/u_jsbundle/',   'SaaS app · JS bundle',              2],
        ['obfuscated', 'CryptoWidget', '/u_obfuscated/', 'Embeddable widget · obfuscated JS', 3],
        ['sourcemap',  'DashKit',      '/u_sourcemap/',  'Analytics dashboard · SPA',         2],
        ['gitexposed', 'DevBlog',      '/u_gitexposed/', 'Personal blog · deployed from git', 3],
        ['dsstore',    'StudioFiles',  '/u_dsstore/',    'Design studio · shared assets',     2],
        ['backups',    'LegacyPortal', '/u_backups/',    'Old intranet · PHP',                1],
        ['verbose',    'ShopCart',     '/u_verbose/',    'E-commerce · product API',          2],
        ['phpinfo',    'OpsHub',       '/u_phpinfo/',    'Server monitoring · ops panel',     2],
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
<title>$t · leakhunt</title><link rel="stylesheet" href="/style.css"></head><body>
<div class="nav"><div class="brand">leak<span>hunt</span></div>
<div class="links"><a href="/">Labs</a><a href="/reference/">Reference</a></div></div>
<div class="wrap">
HTML;
}
function page_foot(): void {
    echo '<footer>leakhunt · information-disclosure range · intentionally leaky · PHP + Apache · loopback only</footer></div></body></html>';
}

// ---- bespoke lab-page chrome ----------------------------------------------
function doc_open(string $title, string $css): void {
    $t = htmlspecialchars($title);
    echo "<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\">\n";
    echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n";
    echo "<title>$t · leakhunt</title><link rel=\"stylesheet\" href=\"/style.css\">\n";
    echo "<style>$css</style></head><body>\n";
    echo "<div class=\"nav\"><div class=\"brand\">leak<span>hunt</span></div>";
    echo "<div class=\"links\"><a href=\"/\">Labs</a><a href=\"/reference/\">Reference</a></div></div>\n";
}
function doc_close(): void { echo "</body></html>"; }

function objective(string $html): string {
    return "<div class=\"obj\"><b>Objective</b><span>$html</span></div>";
}
function hints_block(array $hints): string {
    $items = '';
    foreach ($hints as $i => $h) {
        $n = $i + 1;
        $items .= "<details class=\"hint\"><summary>Hint $n</summary><p>$h</p></details>";
    }
    return "<details class=\"hints\"><summary>Hints</summary><div class=\"hintwrap\">$items</div></details>";
}
function submit_form(string $slug): string {
    $s   = htmlspecialchars($slug);
    $sol = is_solved($slug) ? "<span class=\"sol\">solved ✓</span>" : "";
    return "<form method=\"post\" action=\"/submit.php\" class=\"sf\">$sol"
         . "<input name=\"flag\" placeholder=\"FLAG{…}\" autocomplete=\"off\">"
         . "<input type=\"hidden\" name=\"from\" value=\"$s\">"
         . "<button>Submit flag</button></form>";
}
function result_ok(string $html): string {
    return "<div class=\"result ok\">$html</div>";
}
function reject_panel(string $msg): string {
    return "<div class=\"result bad\">".htmlspecialchars($msg)."</div>";
}
