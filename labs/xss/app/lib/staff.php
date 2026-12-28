<?php
/** The back room (support staff) and the console (the admin). Each has its own door. */
declare(strict_types=1);

function door_login(string $door, string $role, string $home): never
{
    $member = row('SELECT * FROM members WHERE username = ? AND role = ?', [strtolower(text_param('username', 40)), $role]);
    if ($member === null || !password_verify(text_param('password', 200), $member['password'])) {
        flash('No.');
        redirect($home . '/login');
    }
    sign_in((int) $member['id'], $door);
    redirect($home);
}

function need_door(string $door, string $home): array
{
    return who($door) ?? redirect($home . '/login');
}

// ---- back room ---------------------------------------------------------------------------
function page_backroom(): never
{
    need_door('staff', '/backroom');
    redirect('/backroom/inbox');
}

function page_backroom_login(): never
{
    render('door', ['name' => 'The back room', 'action' => '/backroom/login'], ['title' => 'Back room · Staplebound']);
}

function post_backroom_login(): never
{
    door_login('staff', 'staff', '/backroom');
}

function page_inbox(): never
{
    $staff = need_door('staff', '/backroom');
    render('inbox', [
        'staff'   => $staff,
        'tickets' => rows('SELECT * FROM tickets ORDER BY id DESC LIMIT 6'),
    ], ['title' => 'Inbox · Back room', 'door' => 'backroom']);
}

function page_lockers(): never
{
    $staff = need_door('staff', '/backroom');
    render('lockers', [
        'staff'  => $staff,
        'master' => row("SELECT v FROM secrets WHERE k = 'locker_master'")['v'],
    ], ['title' => 'Lockers · Back room', 'door' => 'backroom']);
}

// ---- console -----------------------------------------------------------------------------
function page_console(): never
{
    need_door('admin', '/console');
    redirect('/console/requests');
}

function page_console_login(): never
{
    render('door', ['name' => 'Console', 'action' => '/console/login'], ['title' => 'Console · Staplebound']);
}

function post_console_login(): never
{
    door_login('admin', 'admin', '/console');
}

function page_requests(): never
{
    need_door('admin', '/console');
    $nonce = strict_policy();
    render('requests', [
        'members' => rows('SELECT * FROM members WHERE maker_request = 1 ORDER BY id DESC LIMIT 20'),
        'nonce'   => $nonce,
    ], ['title' => 'Maker requests · Console', 'nonce' => $nonce, 'door' => 'console']);
}

function page_settings(): never
{
    need_door('admin', '/console');
    $nonce = strict_policy();
    render('settings', [
        'key'   => row("SELECT v FROM secrets WHERE k = 'console_key'")['v'],
        'nonce' => $nonce,
    ], ['title' => 'Settings · Console', 'nonce' => $nonce, 'door' => 'console']);
}
