<?php
/**
 * Slipway seed, run as root on every start. It writes the application's settings (the flags
 * and the keys that lead to them) and leaves in the web root the folder a careless deploy
 * left there: the developers' git repository.
 */
declare(strict_types=1);

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
$key   = fn (string $slug, string $prefix, int $length): string => $prefix . substr(hash('sha256', $flags[$slug] . '|' . $prefix), 0, $length);

// Keys are derived from the flags: different in every container, the same after a restart.
$settings = ['flags' => $flags, 'keys' => [
    'invite'         => 'BETA-' . strtoupper(substr(hash('sha256', $flags['comment'] . '|invite'), 0, 6)),
    'api_key'        => $key('bundle', 'sw_live_', 16),
    'report_key'     => $key('sourcemap', 'rk_', 10),
    'internal_token' => $key('errors', 'it_', 12),
    'profiler'       => substr(hash('sha256', $flags['headers'] . '|profiler'), 0, 6),
    'crew_token'     => $key('api', 'hm_', 20),
    'device_salt'    => $key('office', 'ds_', 12),
]];
file_put_contents('/etc/websec/app.php', "<?php\nreturn " . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);

// ---- the repository: two commits, and the first one still has the secret in it --------------
$git = '/srv/app/public/.git';
exec('rm -rf ' . escapeshellarg($git));
foreach (['', '/objects', '/refs/heads', '/logs/refs/heads', '/info'] as $folder) {
    mkdir($git . $folder, 0755, true);
}

function git_object(string $git, string $type, string $body): string
{
    $raw  = $type . ' ' . strlen($body) . "\0" . $body;
    $hash = sha1($raw);
    @mkdir($git . '/objects/' . substr($hash, 0, 2), 0755, true);
    file_put_contents($git . '/objects/' . substr($hash, 0, 2) . '/' . substr($hash, 2), gzcompress($raw));
    return $hash;
}

function git_tree(string $git, array $files): string
{
    ksort($files, SORT_STRING);
    $body = '';
    foreach ($files as $name => $content) {
        $body .= '100644 ' . $name . "\0" . hex2bin(git_object($git, 'blob', $content));
    }
    return git_object($git, 'tree', $body);
}

function git_commit(string $git, string $tree, ?string $parent, string $message, int $when): string
{
    $who = 'Jory Tregear <jory@slipway.example> ' . $when . ' +0000';
    return git_object($git, 'commit', 'tree ' . $tree . "\n" . ($parent ? 'parent ' . $parent . "\n" : '') . 'author ' . $who . "\ncommitter " . $who . "\n\n" . $message . "\n");
}

$readme = "# slipway-dues\n\nThe harbour dues service: what each berth owes, and what it has paid.\n\n    ./deploy.sh production\n";
$deploy = "#!/bin/sh\n# Copies the working folder to the web server. Yes, all of it.\nrsync -a ./ deploy@slipway.example:/srv/app/public/\n";
$first  = git_commit($git, git_tree($git, [
    'README.md'  => $readme,
    'deploy.sh'  => $deploy,
    'config.php' => "<?php\nreturn [\n    'dues_api'        => 'https://dues.slipway.example/v2',\n    'dues_api_secret' => '" . $flags['git'] . "',\n    'currency'        => 'GBP',\n];\n",
]), null, 'Harbour dues service', 1764576000);
$second = git_commit($git, git_tree($git, [
    'README.md'  => $readme . "\nThe API secret is in the environment now (DUES_API_SECRET). Ask Nia for it.\n",
    'deploy.sh'  => $deploy,
    'config.php' => "<?php\nreturn [\n    'dues_api'        => 'https://dues.slipway.example/v2',\n    'dues_api_secret' => getenv('DUES_API_SECRET'),\n    'currency'        => 'GBP',\n];\n",
    '.gitignore' => ".env\n",
]), $first, 'Take the API secret out of the repository', 1764662400);

$who = 'Jory Tregear <jory@slipway.example>';
$log = str_repeat('0', 40) . " $first $who 1764576000 +0000\tcommit (initial): Harbour dues service\n" . "$first $second $who 1764662400 +0000\tcommit: Take the API secret out of the repository\n";
file_put_contents($git . '/HEAD', "ref: refs/heads/main\n");
file_put_contents($git . '/refs/heads/main', $second . "\n");
file_put_contents($git . '/logs/HEAD', $log);
file_put_contents($git . '/logs/refs/heads/main', $log);
file_put_contents($git . '/config', "[core]\n\trepositoryformatversion = 0\n\tfilemode = true\n\tbare = false\n\tlogallrefupdates = true\n");
file_put_contents($git . '/description', "Unnamed repository; edit this file 'description' to name the repository.\n");
file_put_contents($git . '/COMMIT_EDITMSG', "Take the API secret out of the repository\n");
file_put_contents($git . '/info/exclude', "# git ls-files --others --exclude-from=.git/info/exclude\n");
exec('chmod -R a+rX ' . escapeshellarg($git));
