<?php
/**
 * Dogear: shared plumbing. Dogear saves links, and nearly everything it does starts by fetching
 * an address somebody typed. fetch() below is how every feature does it; what each feature
 * checks before calling it is where they differ.
 */
declare(strict_types=1);

const DB_FILE = '/var/lib/labapp/app.db';

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

function db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . DB_FILE);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA busy_timeout = 4000');
    }
    return $db;
}

function h(null|string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(string $name, int $max = 2000, ?array $from = null): string
{
    $value = ($from ?? $_POST)[$name] ?? '';
    return is_string($value) ? substr(trim($value), 0, $max) : '';
}

/**
 * Fetches $url on behalf of one of Dogear's components. Every component announces itself to the
 * services it talks to, and each internal service only answers the component it was built for.
 *
 * @param array $options protocols (CURLPROTO_* mask, default http and https), follow (bool)
 * @return array ok, status, type, body (first 64 KB), error, final
 */
function fetch(string $component, string $url, array $options = []): array
{
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_PROTOCOLS      => $options['protocols'] ?? (CURLPROTO_HTTP | CURLPROTO_HTTPS),
        CURLOPT_FOLLOWLOCATION => $options['follow'] ?? false,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_USERAGENT      => 'Dogear/2.4 (' . $component . ')',
        CURLOPT_HTTPHEADER     => ['X-Dogear-Component: ' . $component],
    ]);
    $body   = curl_exec($curl);
    $result = [
        'ok'     => $body !== false,
        'status' => (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
        'type'   => (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE),
        'body'   => substr((string) $body, 0, 65536),
        'error'  => curl_error($curl),
        'final'  => (string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL),
    ];
    curl_close($curl);
    return $result;
}

/** Every address a name resolves to, or the address itself if it already is one. */
function addresses_of(string $host): array
{
    $host = trim($host, '[]');
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return [$host];
    }
    return gethostbynamel($host) ?: [];
}

function in_range(string $ip, string $cidr): bool
{
    [$net, $bits] = explode('/', $cidr);
    $mask = -1 << (32 - (int) $bits);
    return (ip2long($ip) & $mask) === (ip2long($net) & $mask);
}

/** True when the address belongs to one of the given IPv4 ranges. Anything that is not IPv4 counts as inside. */
function inside(string $ip, array $ranges): bool
{
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return true;
    }
    foreach ($ranges as $range) {
        if (in_range($ip, $range)) {
            return true;
        }
    }
    return false;
}

function title_of(string $html): string
{
    return preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m) ? trim(html_entity_decode(strip_tags($m[1]))) : '';
}

function plain(string $html, int $length): string
{
    $text = preg_replace('#<(script|style)\b.*?</\1>#is', ' ', $html);
    $text = trim((string) preg_replace('/[ \t]*\n\s*/', "\n", html_entity_decode(strip_tags((string) $text))));
    return mb_substr($text, 0, $length);
}

// ---- views ------------------------------------------------------------------------------
function view(string $__view, array $__data = []): string
{
    extract($__data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../views/' . $__view . '.php';
    return (string) ob_get_clean();
}

function render(string $name, array $data = [], string $title = 'Dogear'): never
{
    echo view('layout', ['body' => view($name, $data), 'title' => $title]);
    exit;
}

/** The tools all look the same: a line of explanation, one field, and what came back. */
const TOOLS = [
    'save'     => ['Save a link',     'Paste an address. Dogear fetches the page and keeps its title and the first lines, so you remember why you saved it.', 'https://', 'Fetch a preview'],
    'import'   => ['Import bookmarks', 'Moving in from a browser? Point Dogear at your exported bookmarks file, wherever it lives.', 'https://example.com/bookmarks.html', 'Import'],
    'reader'   => ['Reader view',     'Strips a page down to its words. For articles buried under menus and banners.', 'https://', 'Read'],
    'avatar'   => ['Shelf picture',   'Give your shelf a face. Pictures are loaded from our image host, cdn.dogear.test.', 'http://cdn.dogear.test/faces/', 'Use this picture'],
    'feeds'    => ['Follow a feed',   'Add the RSS or Atom feed of a site and new posts land on your shelf.', 'https://example.com/feed.xml', 'Follow'],
    'hooks'    => ['Webhook',         'Dogear can tell another service whenever you save a link. Send a test event to check your end.', 'https://', 'Send a test event'],
    'legacy'   => ['Old sources',     'For the sources that never moved to the web: Gopher holes, dict servers, FTP mirrors.', 'gopher://gopher.floodgap.com/1/', 'Fetch'],
    'partners' => ['Partner logo',    'Partner logos are served from Dogear itself. Give the address of the logo on this site.', '', 'Load logo'],
];

function tool(string $id, ?array $result = null, string $value = ''): never
{
    [$title, $lede, $placeholder, $button] = TOOLS[$id];
    if ($id === 'partners') {
        $placeholder = cfg('app_url') . '/assets/partners/';
    }
    render('tool', compact('id', 'title', 'lede', 'placeholder', 'button', 'result', 'value'), $title . ' · Dogear');
}

function good(string $headline, string $detail = ''): array
{
    return ['good' => true, 'headline' => $headline, 'detail' => $detail];
}

function bad(string $headline, string $detail = ''): array
{
    return ['good' => false, 'headline' => $headline, 'detail' => $detail];
}
