<?php
/** Pages: everything that only shows things. */
declare(strict_types=1);

function page_home(): never
{
    $member = me();
    if ($member === null) {
        render('welcome', [], ['title' => 'Tenner · the house kitty']);
    }
    render('home', [
        'member' => $member,
        'houses' => rows('SELECT h.* FROM houses h JOIN house_members hm ON hm.house_id = h.id WHERE hm.member_id = ? ORDER BY h.name', [$member['id']]),
        'unread' => (int) row('SELECT COUNT(*) AS n FROM inbox WHERE to_id = ?', [$member['id']])['n'],
    ], ['title' => 'Tenner']);
}

/** "Done" slip. It shows the message, then walks back to the page named in ?back=. */
function page_done(): never
{
    $back = input('back', 300, $_GET);
    if (!str_starts_with($back, '/') || str_starts_with($back, '//')) {
        $back = '/';
    }
    render('done', ['message' => input('msg', 200, $_GET) ?: 'Done.', 'back' => $back], ['title' => 'Done · Tenner']);
}

function page_robots(): never
{
    header('Content-Type: text/plain');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /legacy/\nDisallow: /api/\n";
    exit;
}

function page_login(): never
{
    render('login', [], ['title' => 'Sign in · Tenner']);
}

function page_register(): never
{
    render('register', [], ['title' => 'Join · Tenner']);
}

function page_account(): never
{
    render('account', ['member' => need()], ['title' => 'Your account · Tenner']);
}

/** The settings page loads this to learn who is signed in and which token its forms must send. */
function page_session_js(): never
{
    $member = need();
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: no-store');
    echo 'window.TENNER = ' . json_encode(['member' => $member['username'], 'csrf' => csrf_token()]) . ";\n";
    exit;
}

function page_legacy(): never
{
    render('legacy', ['member' => need()], ['title' => 'Settings (old page) · Tenner']);
}

function page_contacts(): never
{
    $member = need();
    render('contacts', [
        'member'   => $member,
        'mine'     => rows('SELECT m.username, m.display FROM contacts c JOIN members m ON m.id = c.contact_id WHERE c.owner_id = ? ORDER BY m.display', [$member['id']]),
        'trust_me' => rows('SELECT m.username, m.display FROM contacts c JOIN members m ON m.id = c.owner_id WHERE c.contact_id = ? ORDER BY m.display', [$member['id']]),
        'everyone' => rows("SELECT username, display FROM members WHERE id != ? AND role = 'member' ORDER BY display LIMIT 60", [$member['id']]),
    ], ['title' => 'Trusted contacts · Tenner']);
}

function page_statement(?string $username = null): never
{
    $member = need();
    $owner  = $username === null ? $member : (member_named($username) ?? not_found());
    $trusts = $owner['id'] === $member['id']
        || row('SELECT 1 FROM contacts WHERE owner_id = ? AND contact_id = ?', [$owner['id'], $member['id']]) !== null;
    if (!$trusts) {
        refuse(403, $owner['display'] . ' has not added you as a trusted contact.');
    }
    render('statement', [
        'member' => $member,
        'owner'  => $owner,
        'lines'  => rows('SELECT b.label, b.cents, h.name FROM bills b JOIN houses h ON h.id = b.house_id
                          JOIN house_members hm ON hm.house_id = h.id WHERE hm.member_id = ? ORDER BY b.id', [$owner['id']]),
    ], ['title' => 'Statement · Tenner']);
}

function page_inbox(): never
{
    $member = need();
    render('inbox', [
        'messages' => rows('SELECT i.*, m.display FROM inbox i JOIN members m ON m.id = i.from_id WHERE i.to_id = ? ORDER BY i.id DESC LIMIT 30', [$member['id']]),
    ], ['title' => 'Inbox · Tenner']);
}

function page_houses(): never
{
    need();
    render('houses', [
        'houses' => rows('SELECT h.*, m.display AS owner, (SELECT COUNT(*) FROM house_members hm WHERE hm.house_id = h.id) AS people
                          FROM houses h JOIN members m ON m.id = h.owner_id ORDER BY h.name'),
    ], ['title' => 'Houses · Tenner']);
}

function find_house(string $id): array
{
    return row('SELECT h.*, m.display AS owner, m.username AS owner_username FROM houses h JOIN members m ON m.id = h.owner_id WHERE h.id = ?', [(int) $id]) ?? not_found();
}

/** A house has one or more keepers: whoever started it, and anybody a keeper has added. */
function is_keeper(array $house, array $member): bool
{
    return row('SELECT 1 FROM house_members WHERE house_id = ? AND member_id = ? AND keeper = 1', [$house['id'], $member['id']]) !== null;
}

function page_house(string $id): never
{
    $member = need();
    $house  = find_house($id);
    render('house', [
        'member'   => $member,
        'house'    => $house,
        'inside'   => row('SELECT 1 FROM house_members WHERE house_id = ? AND member_id = ?', [$house['id'], $member['id']]) !== null,
        'owner'    => is_keeper($house, $member),
        'people'   => rows('SELECT m.username, m.display FROM house_members hm JOIN members m ON m.id = hm.member_id WHERE hm.house_id = ? ORDER BY m.display', [$house['id']]),
        'bills'    => rows('SELECT * FROM bills WHERE house_id = ? ORDER BY id', [$house['id']]),
        'requests' => rows("SELECT r.id, r.member_id, m.username, m.display FROM join_requests r JOIN members m ON m.id = r.member_id
                            WHERE r.house_id = ? AND r.status = 'waiting' ORDER BY r.id", [$house['id']]),
    ], ['title' => $house['name'] . ' · Tenner']);
}

function page_pay(): never
{
    $member = need('tn_pay');
    render('pay', [
        'member' => $member,
        'in'     => rows('SELECT p.*, m.display FROM payments p JOIN members m ON m.id = p.from_id WHERE p.to_id = ? ORDER BY p.id DESC LIMIT 20', [$member['id']]),
        'out'    => rows('SELECT p.*, m.display FROM payments p JOIN members m ON m.id = p.to_id WHERE p.from_id = ? ORDER BY p.id DESC LIMIT 20', [$member['id']]),
    ], ['title' => 'Tenner Pay']);
}

function page_admin(): never
{
    $member = need('tn_admin');
    if ($member['role'] !== 'staff') {
        http_response_code(403);
        render('admin_closed', [], ['title' => 'Operator console · Tenner']);
    }
    render('admin', [
        'members' => rows('SELECT username, display, role FROM members ORDER BY id DESC LIMIT 40'),
        'key'     => row("SELECT v FROM secrets WHERE k = 'operator_key'")['v'],
    ], ['title' => 'Operator console · Tenner']);
}
