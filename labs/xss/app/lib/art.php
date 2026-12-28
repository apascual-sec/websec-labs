<?php
/** Covers. A zine without an uploaded cover gets a two-colour print drawn from its title. */
declare(strict_types=1);

function cover_art(array $zine): string
{
    if ($zine['cover'] !== '') {
        return '<img class="cover-img" src="/uploads/' . h($zine['cover']) . '" alt="">';
    }
    $seed = crc32($zine['title']);
    $inks = [['#ff5d8f', '#3148b9'], ['#3148b9', '#ffcf33'], ['#17877f', '#ff5d8f'], ['#ff5d8f', '#ffcf33'], ['#3148b9', '#17877f']];
    [$a, $b] = $inks[$seed % 5];
    $shapes = match (intdiv($seed, 5) % 6) {
        0 => "<circle class='ink' cx='92' cy='104' r='62' fill='$a'/><circle class='ink' cx='128' cy='136' r='46' fill='$b'/>",
        1 => implode('', array_map(fn($i) => "<rect class='ink' x='24' y='" . (40 + $i * 22) . "' width='152' height='10' fill='$a'/>", range(0, 6)))
             . "<path class='ink' d='M52 196 L100 60 L148 196 Z' fill='$b'/>",
        2 => implode('', array_map(fn($i) => "<circle class='ink' cx='" . (38 + ($i % 6) * 25) . "' cy='" . (48 + intdiv($i, 6) * 25) . "' r='" . (3 + ($i * 7 % 6)) . "' fill='$a'/>", range(0, 35)))
             . "<rect class='ink' x='70' y='84' width='92' height='92' fill='$b'/>",
        3 => "<rect class='ink' x='30' y='44' width='104' height='128' rx='52' fill='$a'/><rect class='ink' x='78' y='88' width='94' height='112' rx='10' fill='$b'/>",
        4 => "<path class='ink' d='M30 190 A70 70 0 0 1 170 190 Z' fill='$a'/><path class='ink' d='M56 190 A44 44 0 0 1 144 190 Z' fill='$b'/><circle class='ink' cx='146' cy='66' r='22' fill='$b'/>",
        default => "<path class='ink' d='M20 200 L120 30 L150 30 L50 200 Z' fill='$a'/><path class='ink' d='M70 200 L170 30 L184 30 L184 80 L114 200 Z' fill='$b'/>",
    };
    $lines = explode("\n", wordwrap($zine['title'], 15, "\n", true));
    $text  = '';
    foreach (array_slice($lines, 0, 3) as $i => $line) {
        $text .= "<text class='cover-title' x='20' y='" . (228 + $i * 19) . "'>" . h($line) . '</text>';
    }
    return "<svg class='cover-art' viewBox='0 0 200 280' role='img' aria-label='" . h($zine['title']) . "'>"
         . "<rect width='200' height='280' fill='#f8f4ea'/>$shapes$text"
         . "<path d='M7 92 v14 M7 176 v14' stroke='#8d8a80' stroke-width='2' stroke-linecap='round'/></svg>";
}

function tag_links(string $tags): string
{
    $out = '';
    foreach (array_filter(explode(',', $tags)) as $tag) {
        $out .= '<a class="tag" href="/shelf?tag=' . h(rawurlencode($tag)) . '">' . h($tag) . '</a>';
    }
    return $out;
}

function zine_card(array $zine): string
{
    return '<article class="zine-card"><a class="cover" href="/zine/' . (int) $zine['id'] . '">' . cover_art($zine) . '</a>'
         . '<h3><a href="/zine/' . (int) $zine['id'] . '">' . h($zine['title']) . '</a></h3>'
         . '<p class="by">by <a href="/member/' . h($zine['username']) . '">' . h($zine['display']) . '</a> · ' . (int) $zine['pages'] . ' pp</p>'
         . '<p class="tags">' . tag_links($zine['tags']) . '</p></article>';
}
