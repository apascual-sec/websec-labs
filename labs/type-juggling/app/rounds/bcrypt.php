<?php
// Round 7. The producer's password is hashed with bcrypt. For extra safety a pepper is put
// in front of it first: 64 characters, kept in the studio safe.

function play(array $in): string
{
    $password = $in['form']['password'] ?? '';
    if (!is_string($password) || $password === '') {
        return 'Type a password.';
    }
    if (password_verify(secret('pepper') . $password, secret('producer_hash'))) {
        return 'Good evening, producer. ' . prize();
    }
    return 'Wrong password.';
}
