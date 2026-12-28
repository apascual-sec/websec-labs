<?php
/**
 * One section of the Cairn site. Twelve copies of this program run, each as its own system
 * user in its own folder (FEATURE says which). The section's own code is in features/<name>.php:
 * a few lines that choose a file and show it.
 */
declare(strict_types=1);

require '/srv/app/lib/layout.php';

$slug = (string) getenv('FEATURE');
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
chdir(CAIRN_HOME . '/' . $slug);
cfg('app_url');                                    // read the site's settings while every folder is still open

// Pictures that visitors uploaded are sent as files. They are never run from here.
if (preg_match('#^/' . $slug . '/uploads/([a-f0-9]{8}\.(jpe?g|png|gif))$#', $path, $found) && is_file('uploads/' . $found[1])) {
    header('Content-Type: image/' . ['jpg' => 'jpeg', 'jpeg' => 'jpeg', 'png' => 'png', 'gif' => 'gif'][$found[2]]);
    header('X-Content-Type-Options: nosniff');
    readfile('uploads/' . $found[1]);
    exit;
}
if ($path !== '/' . $slug) {
    cairn_page('Not found', '<section class="sheet"><p class="kicker">404</p><h1>Off the map</h1><p>There is no page here. <a href="/">Back to the club</a>.</p></section>', 404);
}
foreach ($_GET as $value) {
    if (!is_string($value) || strlen($value) > 600) {
        cairn_page('Too long', '<section class="sheet"><p class="kicker">400</p><h1>That is a long way round</h1><p>Addresses on this site are short: 600 characters per parameter at most.</p></section>', 400);
    }
}

/** The top of a section's page: where you are, its name, a line about it. */
function section_head(string $slug, string $lead): void
{
    echo '<p class="crumbs"><a href="/">The club</a> / ', h(SECTIONS[$slug][0]), '</p>', "\n";
    echo '<h1>', h(SECTIONS[$slug][0]), '</h1>', "\n", '<p class="lead">', $lead, '</p>', "\n";
}

/** A row of links that each choose a file: ['coast.html' => 'The coast path', ...]. */
function picks(string $slug, string $parameter, array $choices, string $current): void
{
    echo '<ul class="picks">';
    foreach ($choices as $value => $label) {
        echo '<li', $value === $current ? ' class="on"' : '', '><a href="/', $slug, '?', $parameter, '=', h(rawurlencode((string) $value)), '">', h($label), '</a></li>';
    }
    echo "</ul>\n";
}

function refuse(string $why): void
{
    echo '<p class="refused">', h($why), "</p>\n";
}

/** Keeps a picture somebody uploaded: uploads/<8 hex>.<extension>. Returns its name, or says why not. */
function keep_upload(array $file, bool $look_inside): string
{
    $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK || $file['size'] > 262144) {
        throw new RuntimeException('Choose a picture of 256 KB at most.');
    }
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif'], true)) {
        throw new RuntimeException('Pictures only: .jpg, .jpeg, .png or .gif.');
    }
    if ($look_inside) {
        $start = (string) file_get_contents($file['tmp_name'], false, null, 0, 8);
        if (!str_starts_with($start, "\xFF\xD8\xFF") && !str_starts_with($start, "\x89PNG") && !str_starts_with($start, 'GIF8')) {
            throw new RuntimeException('That file does not start like a JPEG, a PNG or a GIF.');
        }
    }
    $kept = glob('uploads/*') ?: [];
    usort($kept, fn ($a, $b) => filemtime($a) <=> filemtime($b));
    foreach (array_slice($kept, 0, max(0, count($kept) - 39)) as $old) {
        unlink($old);                              // forty pictures at most: the oldest make room
    }
    $name = bin2hex(random_bytes(4)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], 'uploads/' . $name)) {
        throw new RuntimeException('The picture could not be saved.');
    }
    return $name;
}

function back_to(string $address): never
{
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Location: ' . $address, true, 303);
    exit;
}

ob_start();
try {
    require __DIR__ . '/features/' . $slug . '.php';
} catch (Throwable $problem) {
    printf("<br />\n<b>%s</b>:  %s in <b>%s</b> on line <b>%d</b><br />\n", $problem instanceof ParseError ? 'Parse error' : 'Fatal error',
        h($problem->getMessage()), h($problem->getFile()), $problem->getLine());
}
cairn_page(SECTIONS[$slug][0], (string) ob_get_clean(), 200, $slug);
