<?php
/**
 * Close Enough seed, run as root on every start: the flags, and the things only the studio
 * knows. They are derived from the flags, so they differ in every container and stay the
 * same after a restart.
 */
declare(strict_types=1);

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
$from  = fn (string $round, string $what, int $length): string => substr(hash('sha256', $flags[$round] . '|' . $what) . hash('sha256', $what . '|' . $flags[$round]), 0, $length);

// The producer's password starts with studio8- (the public part) and goes on for a while.
// bcrypt reads 72 bytes: the 64 of the pepper and the first 8 of the password.
$pepper   = $from('bcrypt', 'pepper', 64);
$password = 'studio8-' . $from('bcrypt', 'password', 24);

// The jackpot key is picked so that the first ticket whose signature PHP reads as the number
// zero is a few thousand tickets away: far enough to need a script, near enough to finish.
for ($try = 0; ; $try++) {
    $key = $from('jackpot', 'key' . $try, 40);
    for ($first = 1; $first <= 6000; $first++) {
        $signature = substr(hash_hmac('sha256', (string) $first, $key), 0, 8);
        if (is_numeric($signature) && $signature == '0') {
            break;
        }
    }
    if ($first >= 1500 && $first <= 6000) {
        break;
    }
}

$settings = ['flags' => $flags, 'secrets' => [
    'word'          => 'w' . $from('truth', 'word', 13),
    'pepper'        => $pepper,
    'producer_hash' => password_hash($pepper . $password, PASSWORD_BCRYPT, ['cost' => 8]),
    'jackpot_key'   => $key,
]];
file_put_contents('/etc/websec/app.php', "<?php\nreturn " . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);
