<?php require __DIR__.'/lib.php';
// Flag submission: match the posted flag to a challenge, persist progress in a cookie.
$flag = trim($_POST['flag'] ?? '');
$slug = null;
foreach (FLAGS() as $s => $f) {
    if (hash_equals($f, $flag)) { $slug = $s; break; }
}
if ($slug !== null) {
    $set = solved_set();
    if (!in_array($slug, $set, true)) $set[] = $slug;
    setcookie('solved', implode(',', $set), ['path' => '/', 'samesite' => 'Lax']);
    header('Location: /?ok=' . urlencode($slug));
} else {
    header('Location: /?bad=1');
}
exit;
