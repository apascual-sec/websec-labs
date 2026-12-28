<?php
// Round 1. Answers arrive as JSON: {"answer": "…"}. The right answer is the word in the
// sealed envelope, which only the studio knows.

function play(array $in): string
{
    $given = $in['json'];
    if (!is_array($given) || !array_key_exists('answer', $given)) {
        return 'Send your answer as JSON: {"answer": "…"}';
    }
    if ($given['answer'] == secret('word')) {
        return 'Correct! ' . prize();
    }
    return 'Wrong. The word is not ' . json_encode($given['answer']) . '.';
}
