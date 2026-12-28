<?php
/**
 * Usher seed, run as root on every start: the flags (the tickets of the regulars) and the two
 * keys of the site. The keys are derived from the flags: different in every container, the
 * same after a restart.
 */
declare(strict_types=1);

$flags = json_decode((string) getenv('LAB_FLAGS'), true);
ksort($flags);
$seed  = implode('|', $flags);

$settings = ['flags' => $flags, 'keys' => [
    'cookie' => hash('sha256', 'cookie|' . $seed),
    'visit'  => hash('sha256', 'visit|' . $seed),
]];
file_put_contents('/etc/websec/app.php', "<?php\nreturn " . var_export($settings, true) . ";\n");
chgrp('/etc/websec/app.php', 'www-data');
chmod('/etc/websec/app.php', 0640);
