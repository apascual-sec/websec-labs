<?php
/** The public pages of Staplebound. */
declare(strict_types=1);

const TAGS = ['nature', 'food', 'travel', 'photo', 'diy', 'comics', 'poetry', 'music'];

function listed_zines(string $where = '', array $args = [], int $limit = 60): array
{
    return rows("SELECT z.*, m.username, m.display FROM zines z JOIN members m ON m.id = z.member_id
                 WHERE z.status = 'listed' $where ORDER BY z.created DESC LIMIT $limit", $args);
}

function page_home(): never
{
    render('home', [
        'zines'   => listed_zines('', [], 5),
        'letters' => rows("SELECT l.created, z.id AS zine_id, z.title, m.display FROM letters l
                           JOIN zines z ON z.id = l.zine_id JOIN members m ON m.id = l.member_id
                           WHERE m.role = 'maker' ORDER BY l.created DESC LIMIT 3"),
    ], ['title' => 'Staplebound · swap zines by post']);
}

function page_shelf(): never
{
    $tag   = text_param('tag', 400, $_GET);
    $zines = $tag === '' ? listed_zines() : listed_zines('AND z.tags LIKE ?', ['%' . $tag . '%']);
    render('shelf', ['tag' => $tag, 'zines' => $zines], ['title' => 'The shelf · Staplebound']);
}

function page_search(): never
{
    $q     = text_param('q', 400, $_GET);
    $found = $q === '' ? [] : listed_zines('AND (z.title LIKE ? OR z.tagline LIKE ?)', ["%$q%", "%$q%"]);
    render('search', ['q' => $q, 'found' => $found], ['title' => 'Search · Staplebound']);
}

function find_zine(string $id): array
{
    $zine = row('SELECT z.*, m.username, m.display FROM zines z JOIN members m ON m.id = z.member_id WHERE z.id = ?', [(int) $id]);
    return $zine ?? not_found();
}

function page_zine(string $id): never
{
    $zine = find_zine($id);
    render('zine', [
        'zine'    => $zine,
        'letters' => rows('SELECT l.body, l.created, m.username, m.display FROM letters l JOIN members m ON m.id = l.member_id
                           WHERE l.zine_id = ? ORDER BY l.created DESC LIMIT 20', [$zine['id']]),
    ], ['title' => $zine['title'] . ' · Staplebound']);
}

function post_letter(string $id): never
{
    $member = need_member();
    $zine   = find_zine($id);
    $body   = text_param('body', 3000);
    if ($zine['status'] !== 'listed' || $body === '') {
        flash('Letters open once a zine is on the shelf, and they need some words in them.');
        redirect('/zine/' . $zine['id']);
    }
    q('INSERT INTO letters (zine_id, member_id, body, created) VALUES (?, ?, ?, ?)', [$zine['id'], $member['id'], $body, time()]);
    if ($zine['username'] === 'oona') {
        send_visitor('letters', 'oona', [['goto', '/zine/' . $zine['id']], ['wait', 3.5]]);
        flash('Posted. Oona reads every letter as soon as it arrives.');
    } else {
        flash('Posted. ' . explode(' ', $zine['display'])[0] . ' is away for now and will see it later.');
    }
    redirect('/zine/' . $zine['id'] . '#letters');
}

function post_feature(string $id): never
{
    $member = need_member();
    $zine   = find_zine($id);
    if ((int) $zine['member_id'] !== (int) $member['id']) {
        not_found();
    }
    send_visitor('description', 'edith', [['goto', '/zine/' . $zine['id']], ['wait', 3.5]]);
    flash('Sent to Edith, who picks the front page. She opens every zine she is sent.');
    redirect('/zine/' . $zine['id']);
}

function page_member(string $username): never
{
    $member = row('SELECT * FROM members WHERE username = ?', [$username]) ?? not_found();
    render('member', [
        'member' => $member,
        'zines'  => listed_zines('AND z.member_id = ?', [$member['id']]),
    ], ['title' => $member['display'] . ' · Staplebound']);
}

/** The members directory was locked down after an incident: nothing runs here without the nonce. */
function strict_policy(): string
{
    $nonce = base64_encode(random_bytes(12));
    header("Content-Security-Policy: default-src 'self'; script-src 'nonce-$nonce'; style-src 'self'; "
         . "img-src 'self' data:; object-src 'none'; frame-ancestors 'none'");
    return $nonce;
}

function page_members(): never
{
    $nonce = strict_policy();
    render('members', [
        'members' => rows("SELECT * FROM members WHERE role IN ('member', 'maker') ORDER BY id DESC LIMIT 60"),
        'nonce'   => $nonce,
    ], ['title' => 'Members · Staplebound', 'nonce' => $nonce]);
}

function page_board(): never
{
    header("Content-Security-Policy: script-src 'self'");
    render('board', [
        'notices' => rows('SELECT n.body, n.created, m.username, m.display FROM notices n JOIN members m ON m.id = n.member_id
                           ORDER BY n.created DESC LIMIT 12'),
    ], ['title' => 'The board · Staplebound']);
}

function post_board(): never
{
    $member = need_member();
    $body   = text_param('body', 2000);
    if ($body !== '') {
        q('INSERT INTO notices (member_id, body, created) VALUES (?, ?, ?)', [$member['id'], $body, time()]);
        send_visitor('board', 'agnes', [['goto', '/board'], ['wait', 3.5]]);
        flash('Pinned. Agnes keeps the board and reads every new notice.');
    }
    redirect('/board');
}

function page_meets(): never
{
    render('meets', ['meets' => rows('SELECT * FROM meets ORDER BY day')], ['title' => 'Swap meets · Staplebound']);
}

function page_badge(): never
{
    $name = str_replace(["\r", "\n"], ' ', text_param('name', 300, $_GET));
    render('badge', ['name' => $name === '' ? 'Your name here' : $name], ['title' => 'Fair badge · Staplebound']);
}

function page_widget(): never
{
    render('widget', [], ['title' => 'Shelf widget · Staplebound']);
}

function page_support(): never
{
    render('support', [], ['title' => 'Support · Staplebound']);
}

function post_support(): never
{
    $body = text_param('message', 4000);
    if ($body === '') {
        flash('Write a message first.');
        redirect('/support');
    }
    q('INSERT INTO tickets (name, email, body, created) VALUES (?, ?, ?, ?)',
      [text_param('name', 80) ?: 'Somebody', text_param('email', 120), $body, time()]);
    send_visitor('support', 'dot', [['goto', '/backroom/inbox'], ['wait', 4]], 'staff');
    flash('Sent. Dot is in the back room today and opens the inbox whenever something new lands.');
    redirect('/support');
}

function page_report(): never
{
    render('report', ['url' => text_param('page', 2000, $_GET)], ['title' => 'Report a page · Staplebound']);
}

function post_report(): never
{
    $url   = text_param('url', 4000);
    $ours  = parse_url(cfg('app_url'));
    $parts = parse_url($url);
    $same  = is_array($parts)
        && ($parts['scheme'] ?? '') === $ours['scheme']
        && ($parts['host'] ?? '') === $ours['host']
        && ($parts['port'] ?? 80) === ($ours['port'] ?? 80)
        && !isset($parts['user']) && !isset($parts['pass']);
    if (!$same) {
        flash('We can only look at pages on Staplebound: the address has to start with ' . cfg('app_url') . '/');
        redirect('/report');
    }
    [$challenge, $reader] = report_reader($parts['path'] ?? '/');
    $person = row('SELECT display, bio FROM members WHERE username = ?', [$reader]);
    $sent   = send_visitor($challenge, $reader, [['goto', $url], ['wait', 3.5]]);
    flash($sent
        ? 'Thanks. ' . explode(' ', $person['display'])[0] . ' looks after that part of the site and will open the page in a moment.'
        : 'The volunteers have a queue right now. Try again in a few seconds.');
    redirect('/report');
}

/** JSONP, because the shelf widget predates CORS. */
function api_zines(): never
{
    $list = array_map(
        fn(array $zine): array => ['id' => (int) $zine['id'], 'title' => $zine['title'], 'maker' => $zine['display']],
        listed_zines('', [], 8)
    );
    $callback = $_GET['callback'] ?? null;
    if (is_string($callback) && $callback !== '') {
        header('Content-Type: application/javascript; charset=utf-8');
        echo $callback . '(' . json_encode($list) . ');';
    } else {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($list);
    }
    exit;
}

/**
 * "Simple formatting is allowed" in zine descriptions. This is the filter that decides what
 * simple means: a list of things somebody once thought of.
 */
function tidy_html(string $html): string
{
    $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
    $html = preg_replace('#</?(script|iframe|object|embed|base|form)\b[^>]*>#i', '', $html);
    $html = preg_replace('#\son\w+\s*=#i', ' data-removed=', $html);
    $html = preg_replace('#javascript:#i', '', $html);
    return (string) $html;
}
