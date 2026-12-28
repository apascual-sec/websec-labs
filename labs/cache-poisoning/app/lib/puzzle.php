<?php
/**
 * The crossword. These pages came over from the old site in one piece, and still behave as
 * if they sat behind the old site's proxy.
 */
declare(strict_types=1);

function puzzle(string $path): never
{
    // The crossword was an applet once, and the applet never worked over https. The old proxy
    // said how a reader had arrived, and anybody who had come that way was sent back.
    $scheme = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? 'http'));
    $host   = (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8520');
    if ($scheme !== 'http') {
        header('Location: http://' . $host . $_SERVER['REQUEST_URI'], true, 301);
        exit;
    }

    if ($path === '/puzzle') {
        go('/puzzle/');
    }
    if ($path === '/puzzle/assets/crossword.js') {
        header('Content-Type: application/javascript; charset=utf-8');
        readfile(__DIR__ . '/../puzzle/crossword.js');
        exit;
    }
    if ($path !== '/puzzle/') {
        not_found();
    }

    $puzzle = crossword();
    $grid   = '';
    foreach ($puzzle['grid'] as $line) {
        foreach (str_split($line) as $letter) {
            $grid .= $letter === '#' ? '<span class="black"></span>' : '<input maxlength="1" autocomplete="off" data-letter="' . h($letter) . '">';
        }
    }
    $clues = '';
    foreach ($puzzle['clues'] as $direction => $list) {
        $clues .= '<h2>' . h($direction) . '</h2><ol class="clues">' . implode('', array_map(fn (string $clue): string => '<li>' . h($clue) . '</li>', $list)) . '</ol>';
    }
    page('Crossword', '<section class="sheet">
  <p class="kicker">Crossword</p>
  <h1>The Thursday five by five</h1>
  <div class="crossword"><div class="grid" id="grid">' . $grid . '</div><div>' . $clues . '<p class="small" id="solved"></p></div></div>
</section>', ['here' => '/puzzle/', 'scripts' => ['/puzzle/assets/crossword.js']]);
}
