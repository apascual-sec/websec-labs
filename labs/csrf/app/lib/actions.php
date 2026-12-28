<?php
/**
 * Actions: everything that changes something. Each one decides for itself how it tells a real
 * request from a forged one, and most of them get it wrong in a different way.
 */
declare(strict_types=1);

// ---- signing in and out ------------------------------------------------------------------
function post_login(): never
{
    // No token here: "there is nothing to protect before you are signed in".
    $member = member_named(input('username', 40));
    if ($member === null || !password_verify(input('password', 200), $member['password'])) {
        done('That name and password do not match.', '/account/login');
    }
    sign_in((int) $member['id']);
    redirect('/');
}

function post_register(): never
{
    $username = strtolower(input('username', 40));
    $password = input('password', 200);
    if (!preg_match('/^[a-z0-9_]{3,20}$/', $username)) {
        done('Pick a name of 3 to 20 letters, digits or underscores.', '/account/register');
    }
    if (strlen($password) < 4) {
        done('The password needs four characters or more.', '/account/register');
    }
    if (member_named($username) !== null) {
        done('Somebody already has that name.', '/account/register');
    }
    q('INSERT INTO members (username, password, display, email, reference, memo, joined) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), input('display', 60) ?: $username,
       $username . '@tenner.test', 'TN-' . random_int(100000, 999999), 'my share', date('Y')]);
    sign_in((int) db()->lastInsertId());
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

// ---- the account page: done properly -------------------------------------------------------
function post_profile(): never
{
    $member = need();
    csrf_check();
    q('UPDATE members SET display = ?, email = ? WHERE id = ?', [input('display', 60) ?: $member['username'], input('email', 120), $member['id']]);
    done('Profile saved.', '/account');
}

function post_note(): never
{
    $member = need();
    csrf_check();
    q('UPDATE members SET note = ? WHERE id = ?', [input('note', 500), $member['id']]);
    done('Note saved.', '/account');
}

function post_payout(): never
{
    $member = need();
    csrf_check();
    q('UPDATE members SET iban = ? WHERE id = ?', [input('iban', 60), $member['id']]);
    done('Payout account saved.', '/account');
}

/** Password, current version: a token, tied to the session, checked every time. */
function post_password(): never
{
    $member = door('token-leak');
    csrf_check();
    set_password($member, input('password', 200), '/account');
}

function set_password(array $member, string $password, string $back): never
{
    if (strlen($password) < 4) {
        done('The password needs four characters or more.', $back);
    }
    q('UPDATE members SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), $member['id']]);
    done('Password changed.', $back);
}

// ---- 1 · the old settings page: nothing at all ---------------------------------------------
function post_legacy_password(): never
{
    $member = door('password');
    set_password($member, input('password', 200), '/legacy/settings');
}

// ---- 2 · trusted contacts: a link that changes things ---------------------------------------
function get_contact_add(): never
{
    $member = door('contact');
    add_contact($member, input('user', 40, $_GET));
    done('Contact added.', '/contacts');
}

function add_contact(array $member, string $username): void
{
    $other = member_named($username);
    if ($other === null || $other['id'] === $member['id']) {
        done('Nobody here goes by that name.', '/contacts');
    }
    q('INSERT OR IGNORE INTO contacts (owner_id, contact_id) VALUES (?, ?)', [$member['id'], $other['id']]);
}

function post_contact_remove(): never
{
    $member = need();
    csrf_check();
    $other = member_named(input('user', 40));
    if ($other !== null) {
        q('DELETE FROM contacts WHERE owner_id = ? AND contact_id = ?', [$member['id'], $other['id']]);
    }
    done('Contact removed.', '/contacts');
}

// ---- 3 · webhook: a token that is only checked when it is there ------------------------------
function post_webhook(): never
{
    $member = door('webhook');
    if (isset($_POST['csrf']) && !hash_equals(csrf_token(), (string) $_POST['csrf'])) {
        refuse(403, 'That form has expired. Go back, reload the page and try again.');
    }
    $url = input('url', 300);
    if ($url !== '' && !preg_match('#^https?://[^\s]+$#i', $url)) {
        done('A webhook is an http:// or https:// address.', '/account');
    }
    q('UPDATE members SET webhook = ? WHERE id = ?', [$url, $member['id']]);
    if ($url !== '') {
        // Tenner greets a new webhook with a snapshot of the account, so you can test your parser.
        $fresh = row('SELECT * FROM members WHERE id = ?', [$member['id']]);
        $event = ['event' => 'account.snapshot', 'member' => $fresh['username'], 'display' => $fresh['display'],
                  'email' => $fresh['email'], 'reference' => $fresh['reference'], 'note' => $fresh['note']];
        @file_get_contents($url, false, stream_context_create(['http' => [
            'method' => 'POST', 'timeout' => 3, 'ignore_errors' => true,
            'header' => "Content-Type: application/json\r\nUser-Agent: Tenner-Webhook/1.0\r\n",
            'content' => json_encode($event),
        ]]));
    }
    done('Webhook saved. We sent it a snapshot of your account.', '/account');
}

// ---- 4 · joining a house: a token, but anybody's token ---------------------------------------
function post_house_join(string $id): never
{
    $member = need();
    csrf_check();
    $house = find_house($id);
    $known = row("SELECT id FROM join_requests WHERE house_id = ? AND member_id = ? AND status = 'waiting'", [$house['id'], $member['id']]);
    if ($known === null) {
        q("INSERT INTO join_requests (house_id, member_id, status) VALUES (?, ?, 'waiting')", [$house['id'], $member['id']]);
    }
    done('Request sent. ' . explode(' ', $house['owner'])[0] . ' has to approve it.', '/house/' . $house['id']);
}

function post_house_approve(string $id, string $request): never
{
    $member = door('house-join');
    $house  = find_house($id);
    if (!is_keeper($house, $member)) {
        refuse(403, 'Only a keeper of the house approves requests.');
    }
    // "Is this one of our tokens?"
    if (row('SELECT 1 FROM csrf WHERE token = ?', [input('csrf', 64)]) === null) {
        refuse(403, 'That form has expired. Go back, reload the page and try again.');
    }
    $waiting = row("SELECT * FROM join_requests WHERE id = ? AND house_id = ? AND status = 'waiting'", [(int) $request, $house['id']]);
    if ($waiting !== null) {
        q("UPDATE join_requests SET status = 'approved' WHERE id = ?", [$waiting['id']]);
        q('INSERT OR IGNORE INTO house_members (house_id, member_id) VALUES (?, ?)', [$house['id'], $waiting['member_id']]);
    }
    done('Approved.', '/house/' . $house['id']);
}

// ---- 5 · a second keeper for the house: the Referer, when there is one ------------------------
function post_house_owner(string $id): never
{
    $member = door('owner');
    $house  = find_house($id);
    if (!is_keeper($house, $member)) {
        refuse(403, 'Only a keeper of the house can add another one.');
    }
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '' && !str_starts_with($referer, cfg('app_url') . '/')) {
        refuse(403, 'That request did not come from Tenner.');
    }
    $next = member_named(input('member', 40));
    if ($next === null) {
        done('Nobody here goes by that name.', '/house/' . $house['id']);
    }
    q('INSERT OR IGNORE INTO house_members (house_id, member_id) VALUES (?, ?)', [$house['id'], $next['id']]);
    q('UPDATE house_members SET keeper = 1 WHERE house_id = ? AND member_id = ?', [$house['id'], $next['id']]);
    done($next['display'] . ' now keeps the house with you.', '/house/' . $house['id']);
}

// ---- 6 · Tenner Pay: "the cookie is Lax, that is our protection" -----------------------------
function post_pay_send(): never
{
    $member = door('settle', 'tn_pay');
    $to     = member_named(input('to', 40));
    $cents  = (int) round(((float) str_replace(',', '.', input('amount', 12))) * 100);
    if ($to === null || $to['id'] === $member['id'] || $cents < 1 || $cents > 50000) {
        done('Pick somebody else on Tenner and an amount up to €500.', '/pay');
    }
    q('INSERT INTO payments (from_id, to_id, cents, memo, created) VALUES (?, ?, ?, ?, ?)', [$member['id'], $to['id'], $cents, $member['memo'], time()]);
    done('Sent ' . euros($cents) . ' to ' . $to['display'] . '.', '/pay');
}

function post_pay_memo(): never
{
    $member = need('tn_pay');
    csrf_check();
    q('UPDATE members SET memo = ? WHERE id = ?', [input('memo', 80), $member['id']]);
    done('Memo saved.', '/pay');
}

// ---- 7 · sending a statement: the Referer has to mention us ----------------------------------
function post_statement_send(): never
{
    $member = door('statement');
    $ours   = parse_url(cfg('app_url'), PHP_URL_HOST) . ':' . parse_url(cfg('app_url'), PHP_URL_PORT);
    if (!str_contains($_SERVER['HTTP_REFERER'] ?? '', $ours)) {
        refuse(403, 'That request did not come from Tenner.');
    }
    $to = member_named(input('to', 40));
    if ($to === null || $to['id'] === $member['id']) {
        done('Nobody here goes by that name.', '/statement');
    }
    q('INSERT INTO inbox (to_id, from_id, subject, body, created) VALUES (?, ?, ?, ?, ?)',
      [$to['id'], $member['id'], 'Statement from ' . $member['display'],
       'Standing order reference: ' . $member['reference'] . "\nShared on " . date('j M Y') . '.', time()]);
    done('Statement sent to ' . $to['display'] . '.', '/statement');
}

// ---- 8 · the API: JSON in, and no questions about who is asking -------------------------------
function api_contacts(): never
{
    header('Content-Type: application/json');
    $member = member_by('tn_session');
    if ($member === null) {
        http_response_code(401);
        exit(json_encode(['error' => 'sign in first']));
    }
    if ($member['challenge'] !== '' && $member['challenge'] !== 'json') {
        http_response_code(403);
        exit(json_encode(['error' => 'this account does not use the API']));
    }
    $data  = json_decode((string) file_get_contents('php://input'), true);
    $other = is_array($data) && is_string($data['user'] ?? null) ? member_named($data['user']) : null;
    if ($other === null || $other['id'] === $member['id']) {
        http_response_code(422);
        exit(json_encode(['error' => 'send {"user": "<name>"}']));
    }
    q('INSERT OR IGNORE INTO contacts (owner_id, contact_id) VALUES (?, ?)', [$member['id'], $other['id']]);
    exit(json_encode(['ok' => true, 'contact' => $other['username']]));
}

// ---- 11 · the operator console: "the cookie is Strict, nothing can reach this" ----------------
function get_admin_role(): never
{
    $member = door('staff', 'tn_admin');
    if ($member['role'] !== 'staff') {
        refuse(403, 'Operators only.');
    }
    $target = member_named(input('member', 40, $_GET));
    $role   = input('role', 10, $_GET);
    if ($target !== null && in_array($role, ['member', 'staff'], true)) {
        q('UPDATE members SET role = ? WHERE id = ?', [$role, $target['id']]);
    }
    done('Role updated.', '/admin');
}
