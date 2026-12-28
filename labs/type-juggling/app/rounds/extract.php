<?php
// Round 6. The right answer is drawn at random for every contestant. To save typing, the
// programmer turned everything in the request into a variable.

function play(array $in): string
{
    $correct = bin2hex(random_bytes(8));
    extract($in['query']);
    extract($in['form']);
    if (isset($answer) && $answer === $correct) {
        return 'Correct! ' . prize();
    }
    return 'Wrong. It was ' . $correct . ' this time.';
}
