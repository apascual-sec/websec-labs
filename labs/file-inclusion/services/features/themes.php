<?php
// Seasons. A theme is a file of this site, so addresses of other sites are refused.
// This section may open its own folder, nothing else.
$theme = $_GET['theme'] ?? 'themes/heather.html';

section_head('themes', 'The site wears a different coat every season. Try them on.');
picks('themes', 'theme', ['themes/heather.html' => 'Heather', 'themes/bracken.html' => 'Bracken', 'themes/first-snow.html' => 'First snow'], $theme);

if (preg_match('#^(https?|ftps?)://#i', $theme)) {
    refuse('Themes are files of this site. Addresses of other sites are not loaded.');
} else {
    ini_set('open_basedir', '/srv/cairn/themes');
    echo '<article class="doc">';
    include $theme;
    echo '</article>';
}
