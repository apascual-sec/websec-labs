<?php
// Postcards. A card is a PHP template in cards/: the name comes in the address and ".php" is
// added to it. Members upload the picture for the front: any file called .jpg, .jpeg, .png or
// .gif, kept in uploads/. This section may open its own folder, nothing else.
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        back_to('/postcards?picture=' . keep_upload($_FILES['picture'] ?? ['error' => 4, 'name' => '', 'size' => 0], false));
    } catch (RuntimeException $problem) {
        $said = $problem->getMessage();
    }
}
$card    = $_GET['card'] ?? 'cards/summit';
$picture = preg_match('/^[a-f0-9]{8}\.(jpe?g|png|gif)$/', $_GET['picture'] ?? '') ? $_GET['picture'] : '';

section_head('postcards', 'Put your picture on a postcard and send it home.');
if ($said !== '') {
    refuse($said);
}
echo '<form class="strip" method="post" action="/postcards" enctype="multipart/form-data"><label>Picture for the front <input type="file" name="picture" accept="image/*"></label><button class="button">Upload</button></form>', "\n";
$pictures = array_map('basename', glob('uploads/*') ?: []);
if ($pictures) {
    echo '<p class="small">Pictures kept in <code>uploads/</code>:</p><ul class="thumbs">';
    foreach ($pictures as $kept) {
        echo '<li><a href="/postcards?picture=', h($kept), '">', h($kept), '</a></li>';
    }
    echo "</ul>\n";
}
picks('postcards', 'card', ['cards/summit' => 'From the summit', 'cards/rain' => 'Wish you were here (it is raining)'], $card);

if (strlen($card) > 120 || preg_match('#^(php|data|https?|ftps?|zip|glob|expect|file):#i', $card)) {
    refuse('That is not a card. Card names are short and are not addresses.');
} else {
    ini_set('open_basedir', '/srv/cairn/postcards');
    include $card . '.php';
}
