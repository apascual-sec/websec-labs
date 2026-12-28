<?php
// Summit photos. Albums are pages in albums/. Members can add a picture: it has to be a
// JPEG, a PNG or a GIF, by its name and by its first bytes, and it is kept in uploads/.
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        back_to('/photos?added=' . keep_upload($_FILES['picture'] ?? ['error' => 4, 'name' => '', 'size' => 0], true));
    } catch (RuntimeException $problem) {
        $said = $problem->getMessage();
    }
}
$album = $_GET['album'] ?? 'summits.html';

section_head('photos', 'Albums from the tops, and a place to add your own picture.');
if ($said !== '') {
    refuse($said);
}
echo '<form class="strip" method="post" action="/photos" enctype="multipart/form-data"><label>Add a picture <input type="file" name="picture" accept="image/*"></label><button class="button">Upload</button></form>', "\n";
$pictures = array_map('basename', glob('uploads/*') ?: []);
if ($pictures) {
    echo '<p class="small">Added by members, kept in <code>uploads/</code>:</p><ul class="thumbs">';
    foreach ($pictures as $picture) {
        echo '<li><a href="/photos/uploads/', h($picture), '">', h($picture), '</a></li>';
    }
    echo "</ul>\n";
}
picks('photos', 'album', ['summits.html' => 'Summits', 'weather.html' => 'Weather', 'dogs.html' => 'Dogs of the club'], $album);

ini_set('open_basedir', '/srv/cairn/photos');
echo '<article class="doc">';
include 'albums/' . $album;
echo '</article>';
