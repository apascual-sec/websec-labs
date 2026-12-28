<?php
// Round 8. The tie-break: two different entries with the same MD5. Every comparison here is
// strict. Entries are sent in hexadecimal, so that they can be any bytes.

function play(array $in): string
{
    $one = $in['form']['one'] ?? '';
    $two = $in['form']['two'] ?? '';
    foreach ([$one, $two] as $entry) {
        if (!is_string($entry) || $entry === '' || strlen($entry) % 2 || !ctype_xdigit($entry)) {
            return 'Send both entries in hexadecimal: one=…&two=…';
        }
    }
    $one = hex2bin($one);
    $two = hex2bin($two);
    if ($one === $two) {
        return 'Those are the same entry.';
    }
    if (md5($one) === md5($two)) {
        return 'A tie! ' . prize();
    }
    return 'No tie: ' . md5($one) . ' and ' . md5($two) . '.';
}
