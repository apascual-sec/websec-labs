<?php
// Trail guide. Each trail is a page in pages/.
$page = $_GET['page'] ?? 'coast.html';

section_head('guide', 'One page per trail, written by the people who walk them.');
picks('guide', 'page', ['coast.html' => 'The coast path', 'ridge.html' => 'The long ridge', 'tarns.html' => 'Three tarns'], $page);

echo '<article class="doc">';
readfile('pages/' . $page);
echo '</article>';
