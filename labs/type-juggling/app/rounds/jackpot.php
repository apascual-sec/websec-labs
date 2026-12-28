<?php
// Round 9. The jackpot. A winning ticket is a number and its signature: the first eight
// characters of the HMAC of the number, made with a key that never leaves the studio.

function play(array $in): string
{
    $number    = $in['form']['number'] ?? '';
    $signature = $in['form']['signature'] ?? '';
    if (!is_string($number) || !ctype_digit($number) || strlen($number) > 9) {
        return 'A ticket number is one to nine digits.';
    }
    if (!is_string($signature) || $signature === '') {
        return 'A ticket needs a signature.';
    }
    if (substr(hash_hmac('sha256', $number, secret('jackpot_key')), 0, 8) == $signature) {
        return 'A winning ticket! ' . prize();
    }
    return 'That is not the signature of ticket ' . $number . '.';
}
