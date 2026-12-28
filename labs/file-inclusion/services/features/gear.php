<?php
// Gear lists. The address carries the whole path of the list, so it is checked: it has to
// start with the folder where the lists are.
$list = $_GET['list'] ?? '/srv/cairn/gear/lists/summer.txt';

section_head('gear', 'What to carry, season by season. Nobody ever regretted the spare socks.');
picks('gear', 'list', ['/srv/cairn/gear/lists/summer.txt' => 'Summer', '/srv/cairn/gear/lists/winter.txt' => 'Winter', '/srv/cairn/gear/lists/overnight.txt' => 'A night out'], $list);

if (!str_starts_with($list, '/srv/cairn/gear/lists/')) {
    refuse('Lists are kept in /srv/cairn/gear/lists/ and nowhere else.');
} else {
    echo '<pre class="doc">';
    readfile($list);
    echo '</pre>';
}
