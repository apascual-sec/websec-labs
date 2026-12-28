<?php
/**
 * Other customers use Pigeonpost too, and they follow links. A visit starts with a one-time ticket that
 * signs the visitor in exactly as the login form would, so their cookies are the real thing.
 */
require_once '/opt/websec/victim/queue.php';

function visit_ticket(string $username): string
{
    $member = member_named($username);
    $ticket = bin2hex(random_bytes(16));
    q('INSERT INTO tickets (ticket, member_id, created) VALUES (?, ?, ?)', [$ticket, $member['id'], time()]);
    return cfg('app_url') . '/auth/visit?ticket=' . $ticket;
}

/** Steps for "sign in as $username, then open $url and stay a while". */
function visit_steps(string $username, string $url, array $after = []): array
{
    return array_merge([['goto', visit_ticket($username)], ['goto', $url], ['wait', 5.5]], $after);
}
