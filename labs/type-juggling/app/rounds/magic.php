<?php
// Round 3. Nobody remembers the answer to this question. Its MD5 is on the card, and the
// one answer everybody finds on the internet is not accepted.

function play(array $in): string
{
    $card   = '0e462097431906509019562988736854';
    $answer = $in['form']['answer'] ?? '';
    if (!is_string($answer) || $answer === '') {
        return 'Say something.';
    }
    if ($answer === '240610708') {
        return 'That one is in every list on the internet. Give another.';
    }
    if (md5($answer) == $card) {
        return 'Correct! ' . prize();
    }
    return 'Wrong: the MD5 of that is ' . md5($answer) . '.';
}
