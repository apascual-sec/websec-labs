<?php
/**
 * Hands visit jobs to the victim browser (kit/victim/victim.py).
 *
 * A lab calls victim_enqueue() whenever somebody else should look at a page: a moderator opening
 * a reported link, a seller reading a new comment, a user who follows the attacker's link.
 */
const VICTIM_SPOOL       = '/var/spool/websec-victim';
const VICTIM_MAX_WAITING = 12;

/**
 * @param string $label   shown in the victim's log, e.g. "xss/search"
 * @param array  $cookies DevTools cookie objects: name, value, url, httpOnly, secure, sameSite
 * @param array  $steps   [['goto', $url], ['wait', 2], ['click', 'a.site'], ...]
 * @return string|null job id, or null when the queue is full
 */
function victim_enqueue(string $label, array $cookies, array $steps, int $timeout = 25): ?string
{
    $waiting = glob(VICTIM_SPOOL . '/*.json') ?: [];
    if (count($waiting) >= VICTIM_MAX_WAITING) {
        return null;
    }
    $id  = bin2hex(random_bytes(6));
    $job = ['id' => $id, 'label' => $label, 'created' => time(), 'timeout' => $timeout,
            'cookies' => $cookies, 'steps' => $steps];
    $tmp = VICTIM_SPOOL . "/.$id.tmp";
    if (@file_put_contents($tmp, json_encode($job, JSON_UNESCAPED_SLASHES)) === false) {
        return null;
    }
    rename($tmp, VICTIM_SPOOL . "/$id.json");
    return $id;
}

/** queued | visiting | done | timeout | error | unknown */
function victim_status(string $id): string
{
    if (!preg_match('/^[0-9a-f]{12}$/', $id)) {
        return 'unknown';
    }
    if (is_file(VICTIM_SPOOL . "/$id.json")) {
        return 'queued';
    }
    if (is_file(VICTIM_SPOOL . "/$id.run")) {
        return 'visiting';
    }
    $done = @file_get_contents(VICTIM_SPOOL . "/done/$id.json");
    if ($done === false) {
        return 'unknown';
    }
    return (string) (json_decode($done, true)['status'] ?? 'unknown');
}
