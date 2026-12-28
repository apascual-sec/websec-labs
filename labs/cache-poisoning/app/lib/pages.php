<?php
/**
 * The pages of the paper. Each function answers one address and stops.
 */
declare(strict_types=1);

require __DIR__ . '/content.php';

function story_card(array $story, string $level = 'h2'): string
{
    return '<article class="item"><p class="kicker">' . h($story['kicker']) . '</p><' . $level . '><a href="/story/' . h($story['slug']) . '">' . h($story['title'])
        . '</a></' . $level . '><p>' . h($story['standfirst']) . '</p></article>';
}

// ---- the front page ---------------------------------------------------------------------

function front(): never
{
    $stories = stories();
    $lead    = array_shift($stories);
    $rest    = implode("\n", array_map(fn (array $story): string => story_card($story), $stories));
    // The script is given with its host, because the same markup goes out in the newsletter
    // and has to work from there. The host is the one the reader came in by.
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8520';
    page('Front page', '<section class="front">
  <article class="lead">
    <p class="kicker">' . h($lead['kicker']) . '</p>
    <h1><a href="/story/' . h($lead['slug']) . '">' . h($lead['title']) . '</a></h1>
    <p class="standfirst">' . h($lead['standfirst']) . '</p>
    <p class="byline">' . h($lead['by']) . ' · ' . h($lead['day']) . '</p>
  </article>
  <div class="columns">' . $rest . '</div>
</section>', ['here' => '/', 'scripts' => ['//' . $host . '/assets/js/edition.js']]);
}

function story(string $slug): never
{
    foreach (stories() as $story) {
        if ($story['slug'] === $slug) {
            $body = implode('', array_map(fn (string $paragraph): string => '<p>' . h($paragraph) . '</p>', $story['body']));
            page($story['title'], '<article class="sheet">
  <p class="kicker">' . h($story['kicker']) . ' · <a href="/section/' . h($story['section']) . '">' . h(SECTIONS[$story['section']]) . '</a></p>
  <h1>' . h($story['title']) . '</h1>
  <p class="standfirst">' . h($story['standfirst']) . '</p>
  <p class="byline">' . h($story['by']) . ' · ' . h($story['day']) . '</p>
  <div class="body">' . $body . '</div>
</article>');
        }
    }
    not_found();
}

// ---- sections ---------------------------------------------------------------------------

function section(string $name): never
{
    if (!isset(SECTIONS[$name])) {
        not_found();
    }
    $all   = array_values(array_filter(stories(), fn (array $story): bool => $story['section'] === $name));
    $pages = max(1, (int) ceil(count($all) / 3));
    $page  = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $cards = implode("\n", array_map(fn (array $story): string => story_card($story), array_slice($all, ($page - 1) * 3, 3)));
    $pager = '';
    for ($n = 1; $n <= $pages; $n++) {
        $pager .= $n === $page ? "<b>$n</b>" : "<a href=\"/section/$name?page=$n\">$n</a>";
    }
    // search engines are told which address is the one that counts: this one, as it was asked for
    $canonical = cfg('app_url') . $_SERVER['REQUEST_URI'];
    page(SECTIONS[$name], '<section class="sheet wide">
  <p class="kicker">Section</p>
  <h1>' . h(SECTIONS[$name]) . '</h1>
  <div class="columns">' . $cards . '</div>
  <p class="pager">Page ' . $pager . '</p>
</section>', ['here' => '/section/' . $name, 'head' => '<link rel="canonical" href="' . $canonical . '">']);
}

// ---- weather ----------------------------------------------------------------------------

function weather(): never
{
    // readers choose their edition once, and the choice is kept in a cookie
    $edition = $_COOKIE['edition'] ?? 'coast';
    $edition = is_string($edition) ? $edition : 'coast';
    $data    = json_encode(forecasts(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    page('Weather', '<section class="sheet">
  <p class="kicker">Weather</p>
  <h1>The next three days</h1>
  <form method="post" action="/weather/edition" class="row">
    <label>Edition <select name="edition"><option value="coast">Coast</option><option value="valley">Valley</option></select></label>
    <button>Show mine</button>
  </form>
  <table class="plain" id="forecast"><thead><tr><th>Day</th><th>Forecast</th><th>°C</th></tr></thead><tbody></tbody></table>
</section>
<script>
var EDITION = "' . addslashes($edition) . '";
var FORECASTS = ' . $data . ';
(function () {
  var days = FORECASTS[EDITION] || FORECASTS.coast;
  var body = document.querySelector("#forecast tbody");
  days.forEach(function (day) {
    var line = document.createElement("tr");
    day.forEach(function (cell) { var td = document.createElement("td"); td.textContent = cell; line.appendChild(td); });
    body.appendChild(line);
  });
  var choice = document.querySelector("select[name=edition]");
  if (FORECASTS[EDITION]) { choice.value = EDITION; }
})();
</script>', ['here' => '/weather']);
}

function weather_edition(): never
{
    $edition = param($_POST, 'edition', 20);
    if (isset(forecasts()[$edition])) {
        setcookie('edition', $edition, ['path' => '/', 'expires' => time() + 86400 * 90, 'samesite' => 'Lax']);
    }
    go('/weather');
}

// ---- tides ------------------------------------------------------------------------------

function tides_page(): never
{
    page('Tides', '<section class="sheet">
  <p class="kicker">Tides</p>
  <h1>High and low water at Tidewick bar</h1>
  <table class="plain" id="tides"><thead><tr><th>Day</th><th>High water</th><th>Metres</th><th>Low water</th></tr></thead><tbody></tbody></table>
  <p class="small">The table comes from the harbour office as a script, the way the harbour office has always sent it.</p>
</section>
<script>
function showTides(table) {
  var body = document.querySelector("#tides tbody");
  table.forEach(function (day) {
    var line = document.createElement("tr");
    [day.day, day.high, day.metres, day.low].forEach(function (cell) { var td = document.createElement("td"); td.textContent = cell; line.appendChild(td); });
    body.appendChild(line);
  });
}
</script>
<script src="/js/tides.js?callback=showTides"></script>', ['here' => '/tides']);
}

function tides_script(): never
{
    // JSONP: the page says which of its functions gets the table
    $callback = $_GET['callback'] ?? 'showTides';
    $callback = is_string($callback) && $callback !== '' ? $callback : 'showTides';
    header('Content-Type: application/javascript; charset=utf-8');
    echo $callback . '(' . json_encode(tides()) . ');' . "\n";
    exit;
}

// ---- letters ----------------------------------------------------------------------------

function letters(): never
{
    // phones get one column, and a copy of their own in every cache that respects this header
    header('Vary: User-Agent');
    $narrow = (bool) preg_match('/Mobile|Android|iPhone/i', $_SERVER['HTTP_USER_AGENT'] ?? '');
    // when the paper is served under a folder of somebody else's site, the proxy says which
    $prefix = $_SERVER['HTTP_X_FORWARDED_PREFIX'] ?? '';
    $list   = '';
    foreach (rows('SELECT * FROM letters ORDER BY id DESC LIMIT 12') as $letter) {
        $picture = $letter['picture'] !== '' ? '<img class="picture" src="' . h($letter['picture']) . '" alt="">' : '';
        $list   .= '<article class="letter">' . $picture . '<p>' . nl2br(h($letter['body'])) . '</p><p class="byline">' . h($letter['name']) . ', ' . h($letter['town']) . '</p></article>';
    }
    $sent = isset($_GET['sent']) ? '<p class="note">Thank you. Your letter is with the others, and on the page the next time it is printed.</p>' : '';
    page('Letters', '<section class="sheet">
  <p class="kicker">Letters</p>
  <h1>To the editor</h1>
  ' . $sent . '
  <div class="letters">' . $list . '</div>
  <h2>Write to us</h2>
  <form method="post" action="' . $prefix . '/letters" class="stack">
    <label>Name <input name="name" maxlength="40" required></label>
    <label>Town or village <input name="town" maxlength="40" required></label>
    <label>Your letter <textarea name="text" rows="4" maxlength="600" required></textarea></label>
    <label>A picture, if you have one (its address) <input name="picture" maxlength="200" placeholder="http://…"></label>
    <button>Send it</button>
  </form>
</section>', ['here' => '/letters', 'class' => $narrow ? 'narrow' : 'wide']);
}

function letters_post(): never
{
    $name    = param($_POST, 'name', 40);
    $town    = param($_POST, 'town', 40);
    $text    = param($_POST, 'text', 600);
    $picture = param($_POST, 'picture', 200);
    if ($picture !== '' && !preg_match('~^https?://[A-Za-z0-9.-]+(:\d+)?/[A-Za-z0-9._/?=&%-]*$~', $picture)) {
        $picture = '';
    }
    if ($name !== '' && $town !== '' && $text !== '') {
        q('INSERT INTO letters (name, town, body, picture, created) VALUES (?, ?, ?, ?, ?)', [$name, $town, $text, $picture, time()]);
        q('DELETE FROM letters WHERE id NOT IN (SELECT id FROM letters ORDER BY id DESC LIMIT 30)');
    }
    go('/letters?sent=1');
}

// ---- classifieds and the monitor --------------------------------------------------------

function classifieds_page(): never
{
    $list = '';
    foreach (classifieds() as [$heading, $text]) {
        $list .= '<p class="ad"><b>' . h($heading) . '.</b> ' . h($text) . '</p>';
    }
    page('Classifieds', '<section class="sheet">
  <p class="kicker">Classifieds</p>
  <h1>Small ads</h1>
  <div class="ads">' . $list . '</div>
  <p class="small">Twenty words for a pound, at the office on Quay Street before Tuesday noon.</p>
</section>', ['here' => '/classifieds']);
}

/**
 * The monitor asks for the classifieds page at the front door, the way a reader would, and
 * opens an incident when the answer is not the page. It runs when somebody looks at the
 * status page, at most once every three seconds.
 */
function status_page(): never
{
    for_this_reader_only();
    $last = row('SELECT * FROM checks ORDER BY id DESC LIMIT 1');
    if ($last === null || time() - (int) $last['at'] >= 3) {
        $context = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 4, 'ignore_errors' => true, 'follow_location' => 0,
                                                     'header' => "User-Agent: LateEdition-Monitor/1.0\r\nConnection: close\r\n"]]);
        $body = @file_get_contents(cfg('app_url') . '/classifieds', false, $context);
        if ($body !== false && preg_match('~^HTTP/\S+ (\d{3})~', $http_response_header[0] ?? '', $found)) {
            $code = (int) $found[1];
            q('INSERT INTO checks (at, code) VALUES (?, ?)', [time(), $code]);
            q('DELETE FROM checks WHERE id NOT IN (SELECT id FROM checks ORDER BY id DESC LIMIT 40)');
            $open = row('SELECT * FROM incidents WHERE closed = 0');
            if ($code !== 200 && $open === null) {
                q('INSERT INTO incidents (opened, code, closed) VALUES (?, ?, 0)', [time(), $code]);
            } elseif ($code === 200 && $open !== null) {
                q('UPDATE incidents SET closed = ? WHERE id = ?', [time(), $open['id']]);
            }
        }
    }
    $checks = '';
    foreach (rows('SELECT * FROM checks ORDER BY id DESC LIMIT 6') as $check) {
        $checks .= '<tr><td>' . date('H:i:s', (int) $check['at']) . '</td><td>/classifieds</td><td>' . ((int) $check['code'] === 200 ? '200, the page' : h($check['code']) . ', not the page') . '</td></tr>';
    }
    $incidents = '';
    foreach (rows('SELECT * FROM incidents ORDER BY id DESC LIMIT 5') as $incident) {
        $incidents .= '<p class="incident"><b>Incident ' . h($incident['id']) . '</b>, opened ' . date('H:i:s', (int) $incident['opened']) . ': the classifieds page answered ' . h($incident['code'])
            . ' to a reader. ' . ((int) $incident['closed'] === 0 ? 'Still open.' : 'Closed ' . date('H:i:s', (int) $incident['closed']) . '.')
            . ' Reference for the printer’s night line: <code>' . h(app('flags', 'outage')) . '</code></p>';
    }
    page('Status', '<section class="sheet">
  <p class="kicker">Status</p>
  <h1>Is the paper up?</h1>
  <p class="standfirst">A monitor asks for the classifieds page at the front door, the way a reader would, each time this page is opened.</p>
  ' . ($incidents === '' ? '<p class="note">No incidents since the last restart.</p>' : $incidents) . '
  <table class="plain"><thead><tr><th>Checked</th><th>Page</th><th>Answer</th></tr></thead><tbody>' . $checks . '</tbody></table>
</section>');
}

// ---- the newsroom -----------------------------------------------------------------------

function proofs(): never
{
    only_staff();
    page('Proofs', '<section class="sheet">
  <p class="kicker">Proofs · not for publication</p>
  <h1>Thursday’s front page, as it stands</h1>
  <p class="standfirst">Lead: the dredger. Second: the raffle drum, if it is found by Wednesday.</p>
  <p class="note">Held back until the harbour board confirms: the dredging contract was signed without a tender. Source file <code>' . h(app('flags', 'proofs')) . '</code></p>
</section>');
}

function newsroom_sign_in(): never
{
    for_this_reader_only();
    $wrong = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $staff = row('SELECT * FROM readers WHERE username = ? AND staff = 1', [param($_POST, 'username', 40)]);
        if ($staff !== null && password_verify(param($_POST, 'password', 100), $staff['password'])) {
            sign_in((int) $staff['id']);
            go('/newsroom/desk');
        }
        $wrong = '<p class="note">The newsroom does not know that name and password.</p>';
    }
    page('Newsroom', '<section class="sheet narrow">
  <p class="kicker">Newsroom</p>
  <h1>Staff only</h1>
  ' . $wrong . '
  <form method="post" action="/newsroom/sign-in" class="stack">
    <label>Name <input name="username" required></label>
    <label>Password <input name="password" type="password" required></label>
    <button>Sign in</button>
  </form>
</section>');
}

function desk(string $tab): never
{
    $editor = only_staff();
    $tabs   = ['today' => 'Today', 'rota' => 'Rota', 'corrections' => 'Corrections'];
    $tab    = isset($tabs[$tab]) ? $tab : 'today';          // anything else is today's desk
    $links  = '';
    foreach ($tabs as $slug => $label) {
        $links .= '<a href="/newsroom/desk/' . $slug . '"' . ($slug === $tab ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    }
    $panel = [
        'today'       => '<p>Lead is set. Page three needs forty lines by four o’clock.</p>',
        'rota'        => '<p>Thursday night: Nell on the desk, Sam at the printer’s.</p>',
        'corrections' => '<p>Last week we gave the treasurer’s scarecrow a moustache it did not have. We are happy to put that right.</p>',
    ][$tab];
    page('The desk', '<section class="sheet">
  <p class="kicker">Newsroom · ' . h($editor['name']) . '</p>
  <h1>The desk</h1>
  <nav class="tabs">' . $links . '</nav>
  ' . $panel . '
  <p class="note">Embargoed until Thursday, six in the morning: the name of the new harbour master. The envelope is in the safe. Combination <code>' . h(app('flags', 'static')) . '</code></p>
</section>');
}

// ---- readers ----------------------------------------------------------------------------

function join_page(): never
{
    for_this_reader_only();
    $wrong = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = strtolower(param($_POST, 'username', 20));
        $password = param($_POST, 'password', 100);
        if (!preg_match('/^[a-z0-9]{3,20}$/', $username) || strlen($password) < 8) {
            $wrong = '<p class="note">A name of three to twenty letters or digits, and a password of at least eight characters.</p>';
        } elseif (row('SELECT id FROM readers WHERE username = ?', [$username]) !== null) {
            $wrong = '<p class="note">Somebody already reads the paper under that name.</p>';
        } else {
            q('INSERT INTO readers (username, password, name, town, delivery_code, card_number, staff) VALUES (?, ?, ?, ?, ?, ?, 0)',
                [$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), ucfirst($username), 'Tidewick', 'DC-' . bin2hex(random_bytes(5)), 'LE-' . random_int(100000, 999999)]);
            sign_in((int) db()->lastInsertId());
            go('/account');
        }
    }
    page('Subscribe', '<section class="sheet narrow">
  <p class="kicker">Readers</p>
  <h1>Subscribe</h1>
  ' . $wrong . '
  <form method="post" action="/join" class="stack">
    <label>Name to sign in with <input name="username" required pattern="[a-z0-9]{3,20}"></label>
    <label>Password <input name="password" type="password" required minlength="8"></label>
    <button>Start my subscription</button>
  </form>
  <p class="small">Already a reader? <a href="/sign-in">Sign in</a>.</p>
</section>');
}

function sign_in_page(): never
{
    for_this_reader_only();
    $wrong = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $reader = row('SELECT * FROM readers WHERE username = ? AND staff = 0', [strtolower(param($_POST, 'username', 20))]);
        if ($reader !== null && password_verify(param($_POST, 'password', 100), $reader['password'])) {
            sign_in((int) $reader['id']);
            go('/account');
        }
        $wrong = '<p class="note">We do not know that name and password.</p>';
    }
    page('Sign in', '<section class="sheet narrow">
  <p class="kicker">Readers</p>
  <h1>Sign in</h1>
  ' . $wrong . '
  <form method="post" action="/sign-in" class="stack">
    <label>Name <input name="username" required></label>
    <label>Password <input name="password" type="password" required></label>
    <button>Sign in</button>
  </form>
  <p class="small">New here? <a href="/join">Subscribe</a>.</p>
</section>');
}

function sign_out(): never
{
    q('DELETE FROM sessions WHERE token = ?', [(string) ($_COOKIE['le_session'] ?? '')]);
    setcookie('le_session', '', ['path' => '/', 'expires' => 1, 'httponly' => true, 'samesite' => 'Lax']);
    go('/');
}

/** A reader's own page. Everything under /account/ is this page: the sections of it used to be pages of their own. */
function account(): never
{
    $reader = only_readers();
    page('Your account', '<section class="sheet">
  <p class="kicker">Your account</p>
  <h1>' . h($reader['name']) . '</h1>
  <table class="plain"><tbody>
    <tr><th>Signs in as</th><td>' . h($reader['username']) . '</td></tr>
    <tr><th>Delivered to</th><td>' . h($reader['town']) . '</td></tr>
    <tr><th>Delivery code</th><td><code>' . h($reader['delivery_code']) . '</code></td></tr>
  </tbody></table>
  <p class="small">The driver asks for the delivery code when the paper is left with a neighbour. Your <a href="/members/card">reader’s card</a> is on a page of its own.</p>
  <form method="post" action="/sign-out"><button class="quiet">Sign out</button></form>
</section>');
}

function card(): never
{
    $reader = only_readers();
    page('Reader’s card', '<section class="sheet narrow">
  <p class="kicker">Reader’s card</p>
  <h1>' . h($reader['name']) . '</h1>
  <p class="card">Late Edition · reader<br><b id="card-number">' . h($reader['card_number']) . '</b></p>
  <p class="small">Show the number at the office on Quay Street for back issues and the Christmas draw.</p>
</section>');
}

/** How the readers who follow the lab's links get in: the lab opens the door. */
function door(): never
{
    for_this_reader_only();
    $name = param($_GET, 'as', 20);
    $pass = param($_GET, 'pass', 80);
    $who  = row('SELECT * FROM readers WHERE username = ?', [$name]);
    if ($who === null || !hash_equals(hash_hmac('sha256', 'visit|' . $name, app('secrets', 'visit_key')), $pass)) {
        http_response_code(403);
        exit("not this way\n");
    }
    sign_in((int) $who['id']);
    header('Content-Type: text/plain');
    exit("in\n");
}

// ---- about ------------------------------------------------------------------------------

function colophon(): never
{
    page('Colophon', '<article class="sheet">
  <p class="kicker">Colophon</p>
  <h1>How this site is put together</h1>
  <div class="body">
    <p>The newsroom writes the pages. Readers never ask the newsroom for one: in front of it stands the press, an nginx that prints a page the first time it is asked for and hands the same copy to everybody after that.</p>
    <p>A page is kept for fifteen seconds, a file for a minute, and “nothing on this page” for fifteen seconds too, so that a mistyped link in the newsletter does not wake the newsroom a thousand times.</p>
    <p>Every answer says whether it is a copy, in a header called <code>X-Cache-Status</code>: <code>MISS</code> was printed for you, <code>HIT</code> was printed for somebody before you, <code>EXPIRED</code> was printed again because the copy was old.</p>
    <p>What makes two requests “the same page” is decided by the press, section by section. The newsroom only sees a request when the press has no copy.</p>
    <p>Subscribers who read on a tablet have an application of their own, <a href="' . h(app('urls', 'reader')) . '/">the Reader</a>, behind the same press.</p>
  </div>
</article>');
}

function robots(): never
{
    header('Content-Type: text/plain; charset=utf-8');
    exit("User-agent: *\nDisallow: /proofs/\nDisallow: /newsroom/\nDisallow: /members/\nDisallow: /account\n");
}
