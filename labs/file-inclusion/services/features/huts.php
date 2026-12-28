<?php
// Mountain huts. Names with ".." or "/" are refused. Some old links arrive encoded twice,
// so the name is decoded once more before the file is opened.
$hut = $_GET['hut'] ?? 'corrie.txt';

section_head('huts', 'The four huts the club looks after, and how to find the key.');
picks('huts', 'hut', ['corrie.txt' => 'Corrie hut', 'saddle.txt' => 'Saddle bothy', 'lochan.txt' => 'Lochan shelter', 'birchwood.txt' => 'Birchwood'], $hut);

if (str_contains($hut, '..') || str_contains($hut, '/')) {
    refuse('Hut names cannot contain ".." or "/".');
} else {
    echo '<pre class="doc">';
    readfile('huts/' . urldecode($hut));
    echo '</pre>';
}
