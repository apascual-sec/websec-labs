<?php
// Welcome, in the languages of the valley. "../" is taken out of the name before it is used.
$lang = $_GET['lang'] ?? 'en.txt';
$file = str_replace('../', '', $lang);

section_head('lang', 'A word of welcome, in the languages of the valley.');
picks('lang', 'lang', ['en.txt' => 'English', 'es.txt' => 'Castellano', 'ca.txt' => 'Català', 'fr.txt' => 'Français'], $lang);

echo '<pre class="doc">';
readfile('lang/' . $file);
echo '</pre>';
