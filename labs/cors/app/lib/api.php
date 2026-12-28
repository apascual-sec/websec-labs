<?php
/** The customer API. Every endpoint has its own idea of who may read the answer. */
declare(strict_types=1);

// 1 · account: reflects any Origin, with credentials
function api_account(): never
{
    cors_reflect();
    $member = api_member('reflect');
    json_out(['member' => $member['username'], 'name' => $member['display'], 'plan' => $member['plan'], 'api_key' => $member['api_key']]);
}

// 2 · usage: no CORS at all, but it speaks JSONP for the old embeddable counter
function api_usage(): never
{
    $member = api_member('jsonp');
    $data   = ['member' => $member['username'], 'sent_this_month' => (int) $member['sent'], 'sending_key' => $member['sending_key']];
    $name   = $_GET['callback'] ?? null;
    if (is_string($name) && preg_match('/^[A-Za-z_$][\w$.]{0,60}$/', $name)) {
        header('Content-Type: application/javascript; charset=utf-8');
        echo $name . '(' . json_encode($data) . ");\n";
        exit;
    }
    json_out($data);
}

// 3 · billing: trusts the dashboard and "null"
function api_billing(): never
{
    cors_billing();
    $member = api_member('null');
    json_out(['plan' => $member['plan'], 'card' => '•••• ' . $member['card'], 'invoice_token' => $member['invoice_token']]);
}

// 4 · domains (v2): trusts any origin that starts like ours
function api_domains(): never
{
    cors_ours_prefix();
    $member = api_member('prefix');
    json_out(['domains' => [['name' => $member['username'] . '-mail.test', 'dkim_selector' => 'pp1']], 'domain_key' => $member['domain_key']]);
}

// 6 · team: readable and writable from anywhere, preflight included
function my_team(array $member): array
{
    return row("SELECT t.* FROM teams t JOIN memberships ms ON ms.team_id = t.id WHERE ms.member_id = ? AND ms.role = 'owner' ORDER BY t.id LIMIT 1", [$member['id']])
        ?? json_out(['error' => 'you do not own a team'], 403);
}

function api_team_list(): never
{
    cors_reflect();
    $member = api_member('team');
    $team   = my_team($member);
    json_out(['team' => $team['name'], 'members' => rows('SELECT m.username AS member, ms.role FROM memberships ms JOIN members m ON m.id = ms.member_id WHERE ms.team_id = ? ORDER BY ms.rowid', [$team['id']])]);
}

function api_team_add(): never
{
    cors_reflect();
    $member = api_member('team');
    $team   = my_team($member);
    if (!str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        json_out(['error' => 'send application/json'], 415);
    }
    $data  = json_decode((string) file_get_contents('php://input'), true);
    $other = is_array($data) && is_string($data['member'] ?? null) ? member_named($data['member']) : null;
    $role  = is_array($data) && in_array($data['role'] ?? 'member', ['member', 'owner'], true) ? ($data['role'] ?? 'member') : 'member';
    if ($other === null) {
        json_out(['error' => 'send {"member": "<name>", "role": "member|owner"}'], 422);
    }
    q('INSERT OR REPLACE INTO memberships (team_id, member_id, role) VALUES (?, ?, ?)', [$team['id'], $other['id'], $role]);
    json_out(['ok' => true, 'team' => $team['name'], 'member' => $other['username'], 'role' => $role]);
}

// 8 · admin: trusts the dashboard and every other Pigeonpost service
function api_admin_master(): never
{
    cors_services();
    $member = api_member('status');
    if ($member['role'] !== 'admin') {
        json_out(['error' => 'admins only'], 403);
    }
    json_out(['master_key' => row("SELECT v FROM secrets WHERE k = 'master_key'")['v'], 'rotated' => '2026-11-02']);
}
