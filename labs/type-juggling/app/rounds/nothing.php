<?php
// Round 2. Phone a friend. A contestant who phones a friend is texted a six-digit code and
// reads it out. Nobody has phoned a friend tonight, so no code has been texted.

function play(array $in): string
{
    $said   = $in['form']['code'] ?? null;
    $texted = texted_code();                 // the code we sent, or null if we sent none
    if ($said == $texted) {
        return 'That is the code. ' . prize();
    }
    return 'That is not the code we texted.';
}
