<?php
/** Dogear's features. Each one fetches an address, and each one has its own idea of a safe address. */
declare(strict_types=1);

const PRIVATE_RANGES = ['0.0.0.0/8', '10.0.0.0/8', '127.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'];

function web_address(string $url): ?array
{
    $parts = parse_url($url);
    return is_array($parts) && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) && isset($parts['host']) ? $parts : null;
}

// 1 · Save a link: fetches whatever it is given
function post_save(): never
{
    $url = input('url');
    if (web_address($url) === null) {
        tool('save', bad('That does not look like a web address.'), $url);
    }
    $page = fetch('preview', $url);
    if (!$page['ok']) {
        tool('save', bad('Could not fetch that page.', $page['error']), $url);
    }
    $title = title_of($page['body']) ?: $url;
    db()->prepare('INSERT INTO links (url, title, note, created) VALUES (?, ?, ?, ?)')
        ->execute([$url, mb_substr($title, 0, 120), mb_substr(plain($page['body'], 160), 0, 160), time()]);
    tool('save', good('Saved: ' . $title, plain($page['body'], 1500)), $url);
}

// 2 · Import bookmarks: "wherever it lives"
function post_import(): never
{
    $url  = input('url');
    $file = fetch('import', $url, ['protocols' => CURLPROTO_HTTP | CURLPROTO_HTTPS | CURLPROTO_FTP | CURLPROTO_FILE]);
    if (!$file['ok']) {
        tool('import', bad('Could not read that file.', $file['error']), $url);
    }
    preg_match_all('#<a\s[^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', $file['body'], $found, PREG_SET_ORDER);
    if (!$found) {
        tool('import', bad('No bookmarks in that file. It starts like this:', mb_substr($file['body'], 0, 1500)), $url);
    }
    $lines = array_map(fn(array $one): string => strip_tags($one[2]) . '  ' . $one[1], array_slice($found, 0, 30));
    tool('import', good(count($found) . ' bookmarks found.', implode("\n", $lines)), $url);
}

// 3 · Reader view: refuses a list of names for "this machine"
function post_reader(): never
{
    $url   = input('url');
    $parts = web_address($url);
    if ($parts === null) {
        tool('reader', bad('That does not look like a web address.'), $url);
    }
    $host = strtolower($parts['host']);
    if (in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1', '[::1]'], true)
        || str_ends_with($host, '.localhost') || preg_match('/^127\.\d+\.\d+\.\d+$/', $host)) {
        tool('reader', bad('Reader view is for pages on the web, not for this machine.'), $url);
    }
    $page = fetch('reader', $url);
    if (!$page['ok']) {
        tool('reader', bad('Could not fetch that page.', $page['error']), $url);
    }
    tool('reader', good(title_of($page['body']) ?: 'Untitled page', plain($page['body'], 2000)), $url);
}

// 4 · Shelf picture: the address has to start with our image host
function post_avatar(): never
{
    $url = input('url');
    if (!str_starts_with($url, 'http://cdn.dogear.test')) {
        tool('avatar', bad('Pictures have to come from http://cdn.dogear.test'), $url);
    }
    $picture = fetch('avatar', $url);
    if (!$picture['ok']) {
        tool('avatar', bad('The image host did not answer.', $picture['error']), $url);
    }
    if (!str_starts_with($picture['type'], 'image/')) {
        tool('avatar', bad('That is not a picture. The image host said:', mb_substr($picture['body'], 0, 800)), $url);
    }
    tool('avatar', good('Picture set (' . strlen($picture['body']) . ' bytes).'), $url);
}

// 5 · Follow a feed: checks where the name points, then follows wherever the answer points
function post_feeds(): never
{
    $url   = input('url');
    $parts = web_address($url);
    if ($parts === null) {
        tool('feeds', bad('That does not look like a web address.'), $url);
    }
    // The exploit server stands in for "a site on the internet": it is the one local address this check lets through.
    $attacker = parse_url(cfg('exploit_url'));
    $isOurs   = strtolower($parts['host']) === $attacker['host'] && ($parts['port'] ?? 80) === $attacker['port'];
    $ips      = addresses_of($parts['host']);
    if (!$isOurs && (!$ips || array_filter($ips, fn(string $ip): bool => inside($ip, [...PRIVATE_RANGES, '169.254.0.0/16'])))) {
        tool('feeds', bad('Feeds have to be on the public web. That address points somewhere private.'), $url);
    }
    $feed = fetch('feeds', $url, ['follow' => true]);
    if (!$feed['ok']) {
        tool('feeds', bad('Could not fetch that feed.', $feed['error']), $url);
    }
    if (!preg_match('#<(rss|feed)\b#i', $feed['body'])) {
        tool('feeds', bad('That is not a feed. It starts like this:', mb_substr($feed['body'], 0, 1200)), $url);
    }
    tool('feeds', good('Following ' . (title_of($feed['body']) ?: $url) . '.'), $url);
}

// 6 · Webhook: nothing comes back, only whether it was delivered
function post_hooks(): never
{
    $url = input('url');
    if (web_address($url) === null) {
        tool('hooks', bad('That does not look like a web address.'), $url);
    }
    $curl = curl_init('http://127.0.0.1:8154/send');
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['url' => $url]),
        CURLOPT_HTTPHEADER => ['X-Dogear-Component: hooks'],
    ]);
    $answer = json_decode((string) curl_exec($curl), true);
    curl_close($curl);
    tool('hooks', !empty($answer['delivered'])
        ? good('Delivered. Your end answered ' . (int) $answer['status'] . '.')
        : bad('Not delivered. Your end did not answer.'), $url);
}

// 7 · Image proxy: resolves the name and refuses private ranges. No redirects.
function get_img(): never
{
    $url   = input('url', 2000, $_GET);
    $parts = web_address($url);
    $ips   = $parts === null ? [] : addresses_of($parts['host']);
    if (!$ips || array_filter($ips, fn(string $ip): bool => inside($ip, PRIVATE_RANGES))) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        exit("The image proxy only fetches from the public web.\n");
    }
    $image = fetch('imageproxy', $url);
    if (!$image['ok']) {
        http_response_code(502);
        header('Content-Type: text/plain; charset=utf-8');
        exit("Upstream did not answer: {$image['error']}\n");
    }
    http_response_code($image['status'] ?: 200);
    header('Content-Type: ' . ($image['type'] ?: 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    echo $image['body'];
    exit;
}

// 8 · Old sources: the protocols that came before the web, away from web ports
function post_legacy(): never
{
    $url    = input('url');
    $parts  = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    if (!is_array($parts) || !in_array($scheme, ['gopher', 'dict', 'ftp'], true) || !isset($parts['host'])) {
        tool('legacy', bad('Old sources speak gopher://, dict:// or ftp://'), $url);
    }
    $host = strtolower($parts['host']);
    if (in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1', '[::1]'], true) || str_ends_with($host, '.localhost')) {
        tool('legacy', bad('Old sources are out on the network, not on this machine.'), $url);
    }
    $port = $parts['port'] ?? ['gopher' => 70, 'dict' => 2628, 'ftp' => 21][$scheme];
    if ($port === 80 || $port === 443 || ($port >= 8000 && $port <= 8999)) {
        tool('legacy', bad('That is a web port. Use Save a link for web pages.'), $url);
    }
    $answer = fetch('legacy', $url, ['protocols' => CURLPROTO_GOPHER | CURLPROTO_DICT | CURLPROTO_FTP]);
    if (!$answer['ok'] && $answer['body'] === '') {
        tool('legacy', bad('The source did not answer.', $answer['error']), $url);
    }
    tool('legacy', good('The source answered:', mb_substr($answer['body'], 0, 3000)), $url);
}

// 9 · Partner logo: only this site, exactly. And this site has a link tracker.
function post_partners(): never
{
    $url   = input('url');
    $parts = web_address($url);
    $ours  = parse_url(cfg('app_url'));
    if ($parts === null || $parts['host'] !== $ours['host'] || ($parts['port'] ?? 80) !== $ours['port'] || isset($parts['user'])) {
        tool('partners', bad('Partner logos live on ' . cfg('app_url') . ' and nowhere else.'), $url);
    }
    $logo = fetch('partners', $url, ['follow' => true]);
    if (!$logo['ok']) {
        tool('partners', bad('Could not load that logo.', $logo['error']), $url);
    }
    if (!str_starts_with($logo['type'], 'image/')) {
        tool('partners', bad('That is not an image. It starts like this:', mb_substr($logo['body'], 0, 1200)), $url);
    }
    tool('partners', good('Logo loaded (' . strlen($logo['body']) . ' bytes).'), $url);
}

/** Click tracker for saved links: counts the click and sends the reader on. */
function get_out(): never
{
    $to = input('to', 2000, $_GET);
    if (web_address($to) === null) {
        http_response_code(400);
        exit('Nowhere to go.');
    }
    header('Location: ' . $to, true, 302);
    exit;
}

function get_health(): never
{
    header('Content-Type: text/plain; charset=utf-8');
    echo <<<TEXT
    dogear-web      ok
    database        ok    sqlite
    cache           ok    redis 127.0.0.1:6379
    hook-sender     ok    http://127.0.0.1:8154
    staff-wiki      ok    http://127.0.0.1:8155
    render-farm     ok    http://127.0.0.1:8156
    picture-store   ok    http://127.0.0.1:8157
    feed-worker     ok    http://127.0.0.1:8158
    deploy-api      ok    http://127.0.0.1:8159
    import-key      ok    /etc/dogear/import.key
    cloud           ok    aws eu-west-3, instance metadata v1

    TEXT;
    exit;
}

function page_home(): never
{
    render('home', ['links' => db()->query('SELECT * FROM links ORDER BY id DESC LIMIT 12')->fetchAll()], 'Dogear · keep your place on the web');
}
