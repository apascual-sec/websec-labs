<?php
/**
 * Other people use Staplebound too. When something needs a second pair of eyes (a report, a new
 * letter, a support message) one of them opens the page in a real browser, signed in as
 * themselves. These helpers hand that visit to the victim browser.
 */
require_once '/opt/websec/victim/queue.php';

function visitor_cookie(string $username, string $door = 'member'): ?array
{
    $member = row('SELECT id FROM members WHERE username = ?', [$username]);
    if ($member === null) {
        return null;
    }
    $spec = DOORS[$door];
    return [
        'name'     => $spec['cookie'],
        'value'    => open_session((int) $member['id'], $door),
        'url'      => cfg('app_url') . $spec['path'],
        'path'     => $spec['path'],
        'httpOnly' => $spec['httponly'],
        'sameSite' => 'Lax',
    ];
}

/** $steps use paths ("/zine/3") or full URLs; a short stay is added at the end. */
function send_visitor(string $challenge, string $username, array $steps, string $door = 'member'): bool
{
    $cookie = visitor_cookie($username, $door);
    if ($cookie === null) {
        return false;
    }
    foreach ($steps as &$step) {
        if ($step[0] === 'goto' && str_starts_with($step[1], '/')) {
            $step[1] = cfg('app_url') . $step[1];
        }
    }
    return victim_enqueue(cfg('lab') . '/' . $challenge, [$cookie], $steps) !== null;
}

/**
 * Reports go to whichever volunteer looks after that part of the site.
 * Returns [challenge, username] for a path on this site.
 */
function report_reader(string $path): array
{
    $path = '/' . trim($path, '/');
    return match (true) {
        $path === '/search'                    => ['search', 'ines'],
        $path === '/shelf'                     => ['shelf', 'teo'],
        $path === '/badge'                     => ['badge', 'mika'],
        $path === '/meets'                     => ['meets', 'juno'],
        str_starts_with($path, '/uploads/')    => ['cover', 'pax'],
        default                                => ['general', 'sam'],
    };
}
