<?php
// Shared chrome + state for the FileUpload range. Teaching code: intentionally minimal
// and intentionally vulnerable. Flags are NEUTRAL so solving one never reveals the technique.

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
        ['clientside',  'PixelFrame',  '/u_clientside/',  'Photo gallery · avatar uploader',        1],
        ['contenttype', 'MemeForge',   '/u_contenttype/', 'Meme maker · image host',                1],
        ['extension',   'CareerDrop',  '/u_extension/',   'Jobs portal · CV upload',                2],
        ['magic',       'SnapID',      '/u_magic/',       'ID photo booth · passport snaps',        2],
        ['traversal',   'DriveNest',   '/u_traversal/',   'Cloud drive · file manager',             2],
        ['htaccess',    'HostBay',     '/u_htaccess/',    'Static hosting · asset upload',          3],
        ['ssrfpdf',     'InvoiceForge','/u_ssrfpdf/',     'Billing · invoice → PDF',                3],
        ['svgxxe',      'VectorLab',   '/u_svgxxe/',      'Brand kit · logo (SVG) upload',          3],
        ['race',        'SafeVault',   '/u_race/',        'Document vault · AV-scanned',            3],
        ['zipslip',     'BulkPix',     '/u_zipslip/',     'Bulk importer · zip of photos',          3],
        ['putdav',      'DevShare',    '/u_putdav/',      'Dev file server · WebDAV',               3],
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
<title>$t · dropzone</title><link rel="stylesheet" href="/style.css"></head><body>
<div class="nav"><div class="brand">drop<span>zone</span></div>
<div class="links"><a href="/">Labs</a><a href="/reference/">Reference</a></div></div>
<div class="wrap">
HTML;
}
function page_foot(): void {
    echo '<footer>dropzone · file-upload range · intentionally vulnerable · PHP + Apache · loopback only</footer></div></body></html>';
}

// ---- bespoke lab-page chrome ----------------------------------------------
// Each lab renders its OWN look; doc_open injects the per-page accent/theme CSS.
function doc_open(string $title, string $css): void {
    $t = htmlspecialchars($title);
    echo "<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\">\n";
    echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n";
    echo "<title>$t · dropzone</title><link rel=\"stylesheet\" href=\"/style.css\">\n";
    echo "<style>$css</style></head><body>\n";
    echo "<div class=\"nav\"><div class=\"brand\">drop<span>zone</span></div>";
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

// ---- upload helpers -------------------------------------------------------
// Where the current request is hitting, for the browser-style bar some pages show.
function here(string $extra = ''): string {
    return '127.0.0.1:8080' . ($_SERVER['REQUEST_URI'] ?? '/');
}

// Standard "stored at" result panel: after an accepted upload, show the URL so the
// player can go trigger the file (realistic — many apps echo the path back).
function stored_panel(string $url, string $note = ''): string {
    $u = htmlspecialchars($url);
    $n = $note ? "<div class=\"muted\">$note</div>" : '';
    return "<div class=\"result ok\"><div class=\"muted\">Saved to</div>"
         . "<a class=\"storedlink\" href=\"$u\">$u</a>$n</div>";
}
function reject_panel(string $msg): string {
    return "<div class=\"result bad\">".htmlspecialchars($msg)."</div>";
}

// Make the per-lab store directory and return its absolute path (writable by www-data).
function lab_store(string $dir): string {
    $p = rtrim($dir, '/').'/store';
    if (!is_dir($p)) @mkdir($p, 0777, true);
    return $p;
}
