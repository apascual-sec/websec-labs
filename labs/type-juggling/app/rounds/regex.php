<?php
// Round 5. Stage names are small letters only, and "host" is taken. The badge printer
// trims the name before it prints it.

function play(array $in): string
{
    $name = $in['form']['name'] ?? '';
    if (!is_string($name) || !preg_match('/^[a-z]+$/', $name)) {
        return 'Small letters only.';
    }
    if ($name === 'host') {
        return 'That name is taken.';
    }
    $badge = trim($name);
    if ($badge === 'host') {
        return 'Good evening, host. ' . prize();
    }
    return 'Welcome to the show, ' . $badge . '.';
}
