<?php
/**
 * Close Enough: the quiz machine that marks generously. This file holds what every page
 * shares: the settings, the rounds, a few helpers and the look of the site.
 */
declare(strict_types=1);

// slug => title, the question, the fields of its form [name, label, placeholder, extra attributes]
const ROUNDS = [
    'truth'     => ['Round 1 · The secret word', 'What is the word in the sealed envelope? Answers are sent as JSON.', [['json', 'Your answer, as JSON', '{"answer": "kestrel"}', '']]],
    'nothing'   => ['Round 2 · Phone a friend', 'Read out the six-digit code we texted to your friend.', [['code', 'The code', '000000', 'required pattern="\d{6}" maxlength="6"']]],
    'magic'     => ['Round 3 · The lost answer', 'Nobody remembers the answer to this question. Only its MD5 is on the card.', [['answer', 'Your answer', '', '']]],
    'numbers'   => ['Round 4 · Seats in the studio', 'How many seats are there in the studio? The last contestant said 1000 and was right, so that answer is used up.', [['answer', 'Your answer', '', '']]],
    'regex'     => ['Round 5 · Stage names', 'Choose a stage name: small letters only. One name is taken.', [['name', 'Stage name', 'kestrel', '']]],
    'extract'   => ['Round 6 · A new answer every time', 'The right answer is drawn at random for every contestant, after the buzzer.', [['answer', 'Your answer', '', '']]],
    'bcrypt'    => ['Round 7 · The producer\'s door', 'The producer\'s password opens the control room. Its first eight characters are no secret: studio8-', [['password', 'Password', '', '']]],
    'collision' => ['Round 8 · The tie-break', 'Two different entries with the same MD5 win the tie-break. Entries are sent in hexadecimal.', [['one', 'First entry (hex)', '', ''], ['two', 'Second entry (hex)', '', '']]],
    'jackpot'   => ['Round 9 · The jackpot', 'A winning ticket is a number and its signature. Only the studio can sign.', [['number', 'Ticket number', '1', ''], ['signature', 'Signature', '', '']]],
];

function app(string $group, string $name): string
{
    static $settings = null;
    $settings ??= require '/etc/websec/app.php';
    return (string) ($settings[$group][$name] ?? '');
}

/** Something only the studio knows. */
function secret(string $name): string
{
    return app('secrets', $name);
}

/** What the winner of the round being played takes home. */
function prize(): string
{
    return 'You win: ' . app('flags', $GLOBALS['round']);
}

/** The code that was texted for "phone a friend": null as long as nobody has phoned one. */
function texted_code(): ?string
{
    return null;
}

function h(null|string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Sends a whole page. $body is HTML. */
function page(string $title, string $body, int $status = 200): never
{
    http_response_code($status);
    echo '<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>', h($title), ' · Close Enough</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="show" href="/"><span>Close</span><span>Enough</span><small>the quiz that marks generously</small></a>
  <nav><a href="/">Rounds</a><a href="/about">How answers are marked</a></nav>
</header>
<main>
', $body, '
</main>
<footer class="foot">
  <span>Close Enough · recorded in front of a live audience of one</span>
  <span>The judges\' decision is final, and loosely typed</span>
</footer>
</body>
</html>
';
    exit;
}

function not_found(): never
{
    page('Not found', '<section class="sheet"><p class="kicker">404</p><h1>No such round</h1><p><a href="/">Back to the rounds</a>.</p></section>', 404);
}
