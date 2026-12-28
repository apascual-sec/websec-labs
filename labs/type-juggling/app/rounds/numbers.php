<?php
// Round 4. "How many seats are there in the studio?" There are 1000. The last contestant
// said so, and an answer cannot be used twice: nothing with 1000 in it is accepted.

function play(array $in): string
{
    $answer = $in['form']['answer'] ?? '';
    if (!is_string($answer) || $answer === '') {
        return 'Say something.';
    }
    if (str_contains($answer, '1000')) {
        return 'Somebody has already said that.';
    }
    if ($answer == 1000) {
        return 'Correct! ' . prize();
    }
    return 'Wrong.';
}
