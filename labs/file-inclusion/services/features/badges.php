<?php
// Badges. The visitor's trail name is remembered in the session. Each badge is a small page
// in badges/. This section may open its own folder and the session folder, nothing else.
session_save_path('/var/lib/cairn/sessions');
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['name'] = substr((string) ($_POST['name'] ?? ''), 0, 200);
    session_write_close();
    back_to('/badges');
}
$name  = $_SESSION['name'] ?? '';
$badge = $_GET['badge'] ?? 'first-summit.html';
session_write_close();

section_head('badges', $name === '' ? 'Tell us your trail name and see the badges you can earn.' : 'Welcome back, <strong>' . h($name) . '</strong>. Here is what you can earn.');
echo '<form class="strip" method="post" action="/badges"><label>Your trail name <input type="text" name="name" value="', h($name), '" maxlength="200" autocomplete="off"></label><button class="button">Remember me</button></form>', "\n";
picks('badges', 'badge', ['first-summit.html' => 'First summit', 'hundred-miles.html' => 'A hundred miles', 'night-out.html' => 'A night out'], $badge);

ini_set('open_basedir', '/srv/cairn/badges:/var/lib/cairn/sessions');
echo '<article class="doc">';
include 'badges/' . $badge;
echo '</article>';
