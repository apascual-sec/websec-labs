<?php
/**
 * One tray of the Stopbath lab. Eleven copies of this program run, each as its own system user
 * in its own folder (TRAY says which). What a tray does with an upload is in features/<name>.php:
 * a few lines that decide whether the file is welcome and where it is kept.
 *
 * This file is the web server of the tray: it shows the page, and it answers for the files the
 * tray keeps. A kept file whose name ends in .php, .phtml or .phar is run. Everything else is
 * sent as it is.
 */
declare(strict_types=1);

require '/srv/app/lib/layout.php';

$slug = (string) getenv('TRAY');
$tray = TRAYS[$slug];
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
chdir(SB_HOME . '/' . $slug);

const KINDS = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'svg' => 'image/svg+xml',
               'txt' => 'text/plain; charset=utf-8', 'html' => 'text/html; charset=utf-8', 'zip' => 'application/zip'];

function nothing_here(): never
{
    sb_page('Not found', '<section class="sheet"><p class="kicker">404</p><h1>Nothing developed here</h1><p><a href="/">Back to the trays</a>.</p></section>', 404);
}

// ---- the files this tray keeps -----------------------------------------------------------
if (str_starts_with($path, "/$slug/files/")) {
    $root = (string) realpath('files');
    $real = realpath('files/' . rawurldecode(substr($path, strlen("/$slug/files/"))));
    if ($real === false || !is_file($real) || !str_starts_with($real, $root . '/')) {
        nothing_here();
    }
    $folder = strstr(substr($real, strlen($root) + 1), '/', true);          // the folder right under files/, if any
    if (preg_match('/\.(php|phtml|phar)$/', $real) && !in_array($folder, $tray['still'], true)) {
        require $real;                                                      // this is what "run as PHP" means
        exit;
    }
    header('Content-Type: ' . (KINDS[strtolower(pathinfo($real, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Content-Security-Policy: sandbox');
    readfile($real);
    exit;
}
if ($path !== '/' . $slug) {
    nothing_here();
}

/** Does the file start like a JPEG, a PNG or a GIF? */
function starts_like_picture(string $file): bool
{
    $start = (string) file_get_contents($file, false, null, 0, 8);
    return str_starts_with($start, "\xFF\xD8\xFF") || str_starts_with($start, "\x89PNG") || str_starts_with($start, 'GIF8');
}

function refuse(string $why): never
{
    throw new RuntimeException($why);
}

/** The files of a zip archive, as name => bytes: stored and deflated entries, twenty at most. */
function zip_entries(string $archive): array
{
    $data = (string) file_get_contents($archive);
    $end  = strrpos($data, "PK\x05\x06");
    if ($end === false) {
        refuse('That is not a zip archive.');
    }
    $directory = unpack('vdisk/vfirst/vhere/vtotal/Vsize/Voffset', substr($data, $end + 4, 16));
    $at    = $directory['offset'];
    $files = [];
    for ($i = 0; $i < min($directory['total'], 20) && substr($data, $at, 4) === "PK\x01\x02"; $i++) {
        $entry = unpack('vmade/vneeds/vflags/vmethod/vtime/vdate/Vcrc/Vpacked/Vsize/vname/vextra/vcomment/vdisk/vinside/Voutside/Vlocal', substr($data, $at + 4, 42));
        $name  = substr($data, $at + 46, $entry['name']);
        $at   += 46 + $entry['name'] + $entry['extra'] + $entry['comment'];
        $local = unpack('vname/vextra', substr($data, $entry['local'] + 26, 4));
        $bytes = substr($data, $entry['local'] + 30 + $local['name'] + $local['extra'], $entry['packed']);
        if ($entry['method'] === 8) {
            $bytes = @gzinflate($bytes, 262144);
        } elseif ($entry['method'] !== 0) {
            $bytes = false;
        }
        if (is_string($bytes) && strlen($bytes) <= 262144) {
            $files[$name] = $bytes;
        }
    }
    return $files;
}

/** Every file under files/, newest first: [path under files/, the still folder it is in or ''] */
function on_the_line(array $still): array
{
    $found = [];
    $walk  = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('files', FilesystemIterator::SKIP_DOTS));
    foreach ($walk as $file) {
        if ($file->isFile()) {
            $found[substr($file->getPathname(), 6)] = $file->getMTime();
        }
    }
    arsort($found);
    foreach (array_slice(array_keys($found), 40) as $old) {
        @unlink('files/' . $old);                                           // the forty newest stay
    }
    $list = [];
    foreach (array_slice(array_keys($found), 0, 40) as $name) {
        $folder = strstr($name, '/', true);
        $list[] = [$name, in_array($folder, $still, true) ? $folder : ''];
    }
    return $list;
}

function address_of(string $slug, string $name): string
{
    return '/' . $slug . '/files/' . implode('/', array_map('rawurlencode', explode('/', $name)));
}

// ---- the tray's page ---------------------------------------------------------------------
$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $file = $_FILES['file'] ?? null;
        if (!is_array($file) || !is_string($file['name'] ?? null) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            refuse('Choose a file first (256 KB at most).');
        }
        if ($file['size'] > 262144 || $file['name'] === '' || $file['name'] === '.' || $file['name'] === '..' || strlen($file['name']) > 120) {
            refuse('256 KB at most, and a name of 120 characters at most.');
        }
        $accept = require __DIR__ . '/features/' . $slug . '.php';
        $result = $accept($file, $_POST) + ['kept' => null, 'said' => ''];
    } catch (RuntimeException $problem) {
        $result = ['refused' => $problem->getMessage()];
    }
}

ob_start();
echo '<p class="crumbs"><a href="/">Trays</a> / ', h($tray['title']), '</p>', "\n";
echo '<h1>', h($tray['title']), '</h1>', "\n", '<p class="lead">', h($tray['what']), '</p>', "\n";
echo '<div class="bench"><section class="sheet">', "\n";
echo '<form class="drop" id="drop" method="post" action="/', $slug, '" enctype="multipart/form-data">', "\n";
echo '  <label>', h($tray['field']), ' <input type="file" name="file"', $tray['accept'] !== '' ? ' accept="' . h($tray['accept']) . '"' : '', '></label>', "\n";
if ($slug === 'albums') {
    echo '  <label>Save as <input type="text" name="save_as" placeholder="holiday-01.jpg" autocomplete="off" spellcheck="false"></label>', "\n";
}
echo '  <button class="button">Hand it over</button>', "\n</form>\n";
if ($slug === 'counter') {
    // The front counter checks the file in the browser, before it is sent.
    echo <<<'SCRIPT'
<p class="said no" id="sorry" hidden>Pictures only at the front counter: .jpg, .jpeg, .png or .gif.</p>
<script>
document.getElementById('drop').addEventListener('submit', function (event) {
  var picked = this.file.files[0];
  if (!picked || !/\.(jpe?g|png|gif)$/i.test(picked.name)) {
    event.preventDefault();
    document.getElementById('sorry').hidden = false;
  }
});
</script>

SCRIPT;
}
if (isset($result['refused'])) {
    echo '<p class="said no"><strong>Not accepted.</strong> ', h($result['refused']), '</p>', "\n";
} elseif ($result !== null) {
    echo '<div class="said"><strong>Accepted.</strong>';
    if ($result['kept'] !== null) {
        echo ' Kept as <a href="', h(address_of($slug, $result['kept'])), '"><code>files/', h($result['kept']), '</code></a>.';
    }
    if ($result['said'] !== '') {
        echo '<pre>', h($result['said']), '</pre>';
    }
    echo "</div>\n";
}
echo '</section><section class="sheet">', "\n", '<h2>On the line</h2>', "\n";
$line = on_the_line($tray['still']);
if (!$line) {
    echo '<p class="empty">Nothing yet. What this tray keeps shows up here, with its address.</p>', "\n";
} else {
    echo '<ul class="line">';
    foreach ($line as [$name, $still]) {
        echo '<li><a href="', h(address_of($slug, $name)), '">files/', h($name), '</a>', $still !== '' ? '<span class="still">never run</span>' : '', '</li>';
    }
    echo "</ul>\n";
}
echo "</section></div>\n";
sb_page($tray['title'], (string) ob_get_clean(), 200, $slug);
