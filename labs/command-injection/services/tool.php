<?php
/**
 * One of Nightshift's tools. Each tool has its own copy of this program, running as its own
 * system user on a loopback port, in its own folder, with its own key on disk.
 *
 *     TOOL=check php -S 127.0.0.1:8242 tool.php        (started from /srv/nightshift/check)
 *
 * POST / with a JSON body of the form fields answers {"ok": true, "output": "..."} or
 * {"ok": false, "error": "..."}. Every tool here builds a command line out of what the
 * operator typed, which is the whole point of this lab.
 */
declare(strict_types=1);

/** Runs a command line with /bin/sh and returns [what it printed, its exit status]. */
function sh(string $command, int $seconds = 12): array
{
    $process = proc_open(['timeout', (string) $seconds, '/bin/sh', '-c', $command], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
    $output  = (string) stream_get_contents($pipes[1]);
    return [mb_substr($output, 0, 6000), proc_close($process)];
}

final class Refused extends RuntimeException
{
}

$tools = [
    // 1. Is it up? The address goes straight into the command line.
    'check' => function (array $in): string {
        return sh("curl -s -o /dev/null -m 4 -w 'HTTP %{http_code} in %{time_total}s' " . $in['url'])[0];
    },

    // 2. Search the access log. The term goes between double quotes, so spaces in it are safe.
    'quoted' => function (array $in): string {
        return sh('echo "matches: $(grep -c -i "' . $in['term'] . '" access.log)"; grep -i "' . $in['term'] . '" access.log | tail -n 3')[0];
    },

    // 3. Reverse lookup. Checked first: it has to look like an IP address.
    'validated' => function (array $in): string {
        if (!preg_match('/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/', $in['address'])) {
            throw new Refused('That does not look like an IP address.');
        }
        [$output] = sh('getent hosts ' . $in['address']);
        return $output === '' ? 'No name on record for that address.' : $output;
    },

    // 4. Does the name resolve? Only yes or no comes back.
    'blind' => function (array $in): string {
        return sh('getent hosts ' . $in['name'] . ' > /dev/null 2>&1')[1] === 0 ? 'Yes: that name resolves.' : 'No: that name does not resolve.';
    },

    // 5. Weekly report, written in the background into the folder the website serves.
    'report' => function (array $in): string {
        $id = bin2hex(random_bytes(4));
        sh('(echo Weekly report: ' . $in['title'] . '; date -u; df -h / | tail -n 1) > reports/' . $id . '.txt 2>&1 &');
        return "Queued. In a moment the report will be at /reports/$id.txt";
    },

    // 6. Webhook test. Sent in the background: nothing comes back, and nothing is written anywhere.
    'webhook' => function (array $in): string {
        sh("(curl -s -m 4 -o /dev/null -X POST -d 'event=test' " . $in['url'] . ') > /dev/null 2>&1 &');
        return 'Sent. Webhooks are delivered in the background.';
    },

    // 7. Word count. No spaces, and none of the words people use to read files.
    'words' => function (array $in): string {
        if (preg_match('/\s/', $in['page']) || preg_match('/cat|more|less|head|tail|secret|key/i', $in['page'])) {
            throw new Refused('Page names have no spaces, and that one contains a word we do not allow.');
        }
        return sh('wc -w pages/' . $in['page'])[0];
    },

    // 8. Disk usage. Every character that chains or substitutes commands is refused.
    'chars' => function (array $in): string {
        if (preg_match('/[;|&$`()<>]/', $in['folder'])) {
            throw new Refused('Folder names cannot contain ; | & $ ` ( ) < >');
        }
        return sh('du -sh data/' . $in['folder'])[0];
    },

    // 9. Backup. No shell at all: tar gets the folder names as separate arguments.
    'backup' => function (array $in): string {
        $folders = array_values(array_filter(array_map('trim', explode(',', $in['folders'])), 'strlen'));
        if (!$folders || count($folders) > 8) {
            throw new Refused('Name one to eight folders, separated by commas.');
        }
        $process = proc_open(array_merge(['timeout', '12', 'tar', '-czf', '/tmp/nightshift-backup.tgz', '-C', 'data'], $folders),
                             [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
        $output  = mb_substr((string) stream_get_contents($pipes[1]), 0, 6000);
        return proc_close($process) === 0 ? trim("Backup written.\n" . $output) : $output;
    },

    // 10. Restart a service. The service comes from a list. The tag was added later, for the changelog.
    'hidden' => function (array $in): string {
        if (!in_array($in['service'], ['web', 'db', 'cache'], true)) {
            throw new Refused('Unknown service. Choose web, db or cache.');
        }
        $tag = str_replace(' ', '', $in['tag'] ?? '');
        return sh('echo restarted ' . $in['service'] . ' at $(date -u +%H:%M) ' . $tag)[0];
    },

    // 11. Label printer. Short, a strict set of characters, and nothing comes back.
    'label' => function (array $in): string {
        if (!preg_match('#^[A-Za-z0-9$(){}<>./*?_=-]{1,32}$#', $in['text'])) {
            throw new Refused('Labels are 1 to 32 characters: letters, digits and $ ( ) { } < > . / * ? _ = -');
        }
        sh('echo "' . $in['text'] . '" >> printed.log');
        return 'Printed.';
    },
];

$tool = (string) getenv('TOOL');
$sent = json_decode((string) file_get_contents('php://input'), true);
$in   = [];
foreach (is_array($sent) ? $sent : [] as $name => $value) {
    if (is_string($name) && is_string($value)) {
        $in[$name] = mb_substr($value, 0, 2000);
    }
}
foreach (['url', 'term', 'address', 'name', 'title', 'page', 'folder', 'folders', 'service', 'text'] as $field) {
    $in[$field] ??= '';
}

header('Content-Type: application/json');
try {
    if (!isset($tools[$tool])) {
        throw new Refused('No such tool.');
    }
    echo json_encode(['ok' => true, 'output' => $tools[$tool]($in)], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Refused $problem) {
    echo json_encode(['ok' => false, 'error' => $problem->getMessage()]);
}
