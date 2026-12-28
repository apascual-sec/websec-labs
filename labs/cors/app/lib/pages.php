<?php
/** The dashboard: pages for people. */
declare(strict_types=1);

function page_home(): never
{
    $member = me();
    $member === null
        ? render('welcome', [], ['title' => 'Pigeonpost · email that arrives'])
        : render('dashboard', ['member' => $member], ['title' => 'Dashboard · Pigeonpost']);
}

function page_docs(): never
{
    render('docs', [], ['title' => 'API · Pigeonpost']);
}

function page_login(): never
{
    render('login', ['failed' => isset($_GET['failed'])], ['title' => 'Sign in · Pigeonpost']);
}

function post_login(): never
{
    $member = member_named(input('username', 40));
    if ($member === null || !password_verify(input('password', 200), $member['password'])) {
        redirect('/login?failed=1');
    }
    sign_in((int) $member['id']);
    redirect('/');
}

function page_register(): never
{
    render('register', ['problem' => input('problem', 120, $_GET)], ['title' => 'Create an account · Pigeonpost']);
}

function post_register(): never
{
    $username = strtolower(input('username', 40));
    $password = input('password', 200);
    $problem  = match (true) {
        !preg_match('/^[a-z0-9_]{3,20}$/', $username) => 'Pick a name of 3 to 20 letters, digits or underscores.',
        strlen($password) < 4                          => 'The password needs four characters or more.',
        member_named($username) !== null               => 'Somebody already has that name.',
        default                                        => null,
    };
    if ($problem !== null) {
        redirect('/register?problem=' . rawurlencode($problem));
    }
    $key = fn(string $prefix): string => $prefix . '_' . bin2hex(random_bytes(8));
    q('INSERT INTO members (username, password, display, plan, card, sent, api_key, sending_key, invoice_token, domain_key, export_key)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
      [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), input('display', 60) ?: $username, 'Sparrow (free)',
       (string) random_int(1000, 9999), random_int(40, 900), $key('pp_live'), $key('pp_send'), $key('inv'), $key('dk'), $key('exp')]);
    $id = (int) db()->lastInsertId();
    q('INSERT INTO teams (name, signing_secret) VALUES (?, ?)', [(input('display', 60) ?: $username) . "'s team", $key('whsec')]);
    q("INSERT INTO memberships (team_id, member_id, role) VALUES (?, ?, 'owner')", [(int) db()->lastInsertId(), $id]);
    sign_in($id);
    redirect('/');
}

function post_logout(): never
{
    sign_out();
    redirect('/');
}

/** A visitor's one-time ticket: signs them in the same way the form does. */
function page_ticket(): never
{
    $ticket = row('SELECT * FROM tickets WHERE ticket = ?', [input('ticket', 64, $_GET)]);
    if ($ticket === null || $ticket['created'] < time() - 120) {
        not_found();
    }
    q('DELETE FROM tickets WHERE ticket = ?', [$ticket['ticket']]);
    sign_in((int) $ticket['member_id']);
    redirect('/');
}

function page_team(): never
{
    $member = need();
    $teams  = rows('SELECT t.*, ms.role FROM teams t JOIN memberships ms ON ms.team_id = t.id WHERE ms.member_id = ? ORDER BY t.id', [$member['id']]);
    foreach ($teams as &$team) {
        $team['people'] = rows('SELECT m.display, m.username, ms.role FROM memberships ms JOIN members m ON m.id = ms.member_id WHERE ms.team_id = ? ORDER BY ms.rowid', [$team['id']]);
    }
    render('team', ['teams' => $teams], ['title' => 'Team · Pigeonpost']);
}

// 7 · the settings pages answer other sites too ("the mobile app loads them in a web view").
// The export itself is protected by a token that is tied to the session, as it should be.
function settings_member(): array
{
    cors_reflect();
    $member = need();
    if ($member['challenge'] !== '' && $member['challenge'] !== 'export') {
        http_response_code(403);
        render('message', ['title' => 'Not available', 'text' => 'This account does not use the settings page.'], ['title' => 'Settings · Pigeonpost']);
    }
    return $member;
}

function page_settings(): never
{
    render('settings', ['member' => settings_member()], ['title' => 'Settings · Pigeonpost']);
}

function post_export(): never
{
    $member = settings_member();
    if (!hash_equals(csrf_token(), input('csrf', 64))) {
        http_response_code(403);
        render('message', ['title' => 'Expired', 'text' => 'That form has expired. Reload the settings page and try again.'], ['title' => 'Settings · Pigeonpost']);
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="subscribers.csv"');
    echo "# Pigeonpost subscriber export for {$member['username']}\n";
    echo "# export key: {$member['export_key']}\n";
    echo "email,subscribed,source\n";
    foreach (['ada@example.test,2026-03-11,signup form', 'li.wei@example.test,2026-05-02,import', 'noor@example.test,2026-08-19,signup form'] as $line) {
        echo $line . "\n";
    }
    exit;
}
