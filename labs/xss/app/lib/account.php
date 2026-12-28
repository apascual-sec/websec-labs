<?php
/** Accounts: sign-up, sign-in, the member's own page and what they can do from it. */
declare(strict_types=1);

function page_login(): never
{
    render('login', [], ['title' => 'Sign in · Staplebound']);
}

function post_login(): never
{
    $member = row('SELECT * FROM members WHERE username = ?', [strtolower(text_param('username', 40))]);
    if ($member === null || !password_verify(text_param('password', 200), $member['password'])) {
        flash('That name and password do not match.');
        redirect('/account/login');
    }
    sign_in((int) $member['id'], 'member');
    redirect('/account');
}

function page_register(): never
{
    render('register', [], ['title' => 'Join · Staplebound']);
}

function post_register(): never
{
    $username = strtolower(text_param('username', 40));
    $password = text_param('password', 200);
    $display  = text_param('display', 80) ?: $username;
    if (!preg_match('/^[a-z0-9_]{3,20}$/', $username)) {
        flash('Pick a name of 3 to 20 letters, digits or underscores.');
        redirect('/account/register');
    }
    if (strlen($password) < 4) {
        flash('The password needs four characters or more.');
        redirect('/account/register');
    }
    if (row('SELECT 1 FROM members WHERE username = ?', [$username]) !== null) {
        flash('Somebody already has that name.');
        redirect('/account/register');
    }
    $code = 'SB-' . random_int(1000, 9999) . '-' . strtoupper(bin2hex(random_bytes(1)));
    q('INSERT INTO members (username, password, display, code, verified, joined) VALUES (?, ?, ?, ?, 0, ?)',
      [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), $display, $code, date('Y-m-d')]);
    sign_in((int) db()->lastInsertId(), 'member');
    flash('Welcome to Staplebound.');
    redirect('/account');
}

function post_logout(): never
{
    sign_out('member');
    redirect('/');
}

function page_account(): never
{
    $member = need_member();
    render('account', [
        'member' => $member,
        'zines'  => rows('SELECT * FROM zines WHERE member_id = ? ORDER BY created DESC', [$member['id']]),
    ], ['title' => 'Your account · Staplebound']);
}

function post_profile(): never
{
    $member  = need_member();
    $website = text_param('website', 300);
    // "Does it look like a link?"
    if ($website !== '' && !preg_match('#https?://#i', $website)) {
        flash('A website needs http:// or https:// in it.');
        redirect('/account');
    }
    q('UPDATE members SET display = ?, bio = ?, city = ?, website = ? WHERE id = ?',
      [text_param('display', 80) ?: $member['username'], text_param('bio', 600), text_param('city', 60), $website, $member['id']]);
    flash('Profile saved.');
    redirect('/account');
}

function post_verify(): never
{
    $member = need_member();
    send_visitor('website', 'bram', [['goto', '/member/' . $member['username']], ['wait', 1], ['click', 'a.website'], ['wait', 3.5]]);
    flash('Bram says hello to every new member. He will read your profile and follow your link.');
    redirect('/account');
}

function post_maker_request(): never
{
    $member = need_member();
    q('UPDATE members SET maker_request = 1 WHERE id = ?', [$member['id']]);
    send_visitor('console', 'root', [['goto', '/console/requests'], ['wait', 4.5]], 'admin');
    flash('Request filed. Maker requests are reviewed in the console, usually straight away.');
    redirect('/account');
}

function post_zine(): never
{
    $member = need_member();
    $title  = text_param('title', 80);
    if ($title === '') {
        flash('A zine needs a title.');
        redirect('/account');
    }
    $cover = '';
    $file  = $_FILES['cover'] ?? null;
    if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'svg'], true) || $file['size'] > 300 * 1024) {
            flash('Covers are PNG, JPG, GIF or SVG, up to 300 KB.');
            redirect('/account');
        }
        $cover = bin2hex(random_bytes(8)) . '.' . $extension;
        move_uploaded_file($file['tmp_name'], __DIR__ . '/../public/uploads/' . $cover);
    }
    $tags = array_intersect(TAGS, (array) ($_POST['tags'] ?? []));
    q("INSERT INTO zines (member_id, title, tagline, description, tags, pages, year, cover, status, created)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)",
      [$member['id'], $title, text_param('tagline', 140), tidy_html(text_param('description', 4000)),
       implode(',', $tags), max(1, min(400, (int) ($_POST['pages'] ?? 16))), (int) date('Y'), $cover, time()]);
    redirect('/zine/' . db()->lastInsertId());
}
