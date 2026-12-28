<?php
// websec-labs hub: front controller.
declare(strict_types=1);
require __DIR__ . '/../lib.php';

$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';

function back_to(mixed $back): string
{
    return is_string($back) && preg_match('#^/[a-z0-9/_-]*$#', $back) ? $back : '/';
}

if ($path === '/') {
    require __DIR__ . '/../views/home.php';
} elseif (preg_match('#^/lab/([a-z0-9-]+)$#', $path, $m) && isset(labs()[$m[1]])) {
    $lab = labs()[$m[1]];
    require __DIR__ . '/../views/lab.php';
} elseif ($path === '/how-it-works') {
    require __DIR__ . '/../views/how.php';
} elseif ($path === '/submit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $hit = submit_flag(is_string($_POST['flag'] ?? null) ? $_POST['flag'] : '');
    if ($hit === null) {
        flash(['kind' => 'bad', 'text' => 'That flag does not belong to any running lab. Check for a missing brace or a stray space.']);
        header('Location: ' . back_to($_POST['back'] ?? '/'));
    } else {
        $name = labs()[$hit['lab']]['title'] ?? $hit['lab'];
        flash(['kind' => 'ok', 'text' => ($hit['new'] ? 'Flag accepted: ' : 'You already had this one: ') . $name . ', ' . $hit['title'] . '.']);
        header('Location: /lab/' . $hit['lab'] . '#' . $hit['challenge']);
    }
} elseif ($path === '/mode') {
    setcookie('mode', ($_GET['set'] ?? '') === 'blackbox' ? 'blackbox' : 'guided', ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    header('Location: ' . back_to($_GET['back'] ?? '/'));
} elseif ($path === '/api/submit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode((string) file_get_contents('php://input'), true);
    $flag = is_array($body) ? ($body['flag'] ?? '') : ($_POST['flag'] ?? '');
    $hit  = submit_flag(is_string($flag) ? $flag : '');
    header('Content-Type: application/json');
    echo json_encode($hit === null ? ['ok' => false] : ['ok' => true] + $hit);
} elseif ($path === '/api/state') {
    $state = ['labs' => [], 'captured' => 0, 'total' => 0];
    foreach (labs() as $id => $lab) {
        $done = solved($id);
        $state['labs'][] = ['id' => $id, 'title' => $lab['title'], 'total' => count($lab['challenges']),
                            'registered' => count(registry()[$id] ?? []), 'solved' => $done];
        $state['captured'] += count($done);
        $state['total']    += count($lab['challenges']);
    }
    header('Content-Type: application/json');
    echo json_encode($state);
} elseif (preg_match('#^/reference/([a-z0-9-]+)(?:/(.*))?$#', $path, $m) && isset(labs()[$m[1]])) {
    // The lab's cheat sheet, served straight from the lab folder.
    $base = realpath(LABS_DIR . '/' . $m[1] . '/reference');
    $file = $base ? realpath($base . '/' . (($m[2] ?? '') === '' ? 'index.html' : $m[2])) : false;
    $types = ['html' => 'text/html; charset=utf-8', 'css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'woff2' => 'font/woff2'];
    $ext = $file ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : '';
    if ($file && str_starts_with($file, $base . '/') && is_file($file) && isset($types[$ext])) {
        if (!str_ends_with($_SERVER['REQUEST_URI'], '/') && ($m[2] ?? '') === '') {
            header('Location: /reference/' . $m[1] . '/');
            exit;
        }
        header('Content-Type: ' . $types[$ext]);
        readfile($file);
    } else {
        http_response_code(404);
        require __DIR__ . '/../views/404.php';
    }
} else {
    http_response_code(404);
    require __DIR__ . '/../views/404.php';
}
