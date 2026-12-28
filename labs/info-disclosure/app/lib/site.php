<?php
/** Slipway: the pages people are meant to see. */
declare(strict_types=1);

function berth_rows(): string
{
    $rows = '';
    foreach (BERTHS as [$berth, $place, $length, $boat, $state]) {
        $rows .= '<tr><td><b>' . h($berth) . '</b></td><td>' . h($place) . '</td><td class="num">' . number_format($length, 1) . ' m</td><td>' . ($boat !== '' ? '<i>' . h($boat) . '</i>' : '—') . '</td><td>'
               . '<span class="flag ' . ($state === 'taken' ? 'taken' : 'free') . '">' . h($state) . '</span></td></tr>';
    }
    return $rows;
}

function home(): never
{
    $today = gmdate('Y-m-d');
    page('Porthkerris harbour', '
<section class="hero">
  <p class="kicker">Porthkerris · 50°04′N 5°04′W</p>
  <h1>A berth, a tide table and somebody on channel 12.</h1>
  <p class="lead">Slipway is how the harbour keeps track of who is moored where, what the water is doing and who still owes their dues.</p>
</section>
<!-- TODO(nia): take the winter beta out of the footer before launch, and out of robots.txt.
     Preview for the yacht club committee is at /beta . Their invite code: ' . h(app('keys', 'invite')) . ' -->
<div class="two">
  <section class="sheet">
    <h2>Berths this week</h2>
    <table><tr><th>Berth</th><th>Where</th><th class="num">Length</th><th>Boat</th><th>State</th></tr>' . berth_rows() . '</table>
    <p class="small"><a href="/berths">Ask for a berth</a></p>
  </section>
  <section class="sheet tide">
    <h2>Tides today</h2>
    <ul class="tides" data-tides="' . $today . '"><li>Reading the gauge…</li></ul>
    <p class="small">' . h(gmdate('l j F', strtotime($today))) . ' · heights above chart datum · <a href="/tides">other days</a></p>
  </section>
</div>', 200, '<script src="/assets/app.min.js" defer></script>');
}

function berths(): never
{
    page('Berths', '
<section class="sheet">
  <p class="kicker">Berths</p>
  <h1>Who is moored where</h1>
  <table><tr><th>Berth</th><th>Where</th><th class="num">Length</th><th>Boat</th><th>State</th></tr>' . berth_rows() . '</table>
  <form id="book" class="strip"><label>Boat <input type="text" name="boat" placeholder="Name of the boat"></label><label>Length (m) <input type="text" name="length" placeholder="9.5"></label><button class="button">Ask for a berth</button><output></output></form>
</section>', 200, '<script src="/assets/booking.min.js" defer></script>');
}

function tides_page(): never
{
    $date = is_string($_GET['date'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']) ? $_GET['date'] : gmdate('Y-m-d');
    page('Tides', '
<section class="sheet tide">
  <p class="kicker">Tides</p>
  <h1>High and low water</h1>
  <form class="strip" method="get" action="/tides"><label>Day <input type="text" name="date" value="' . h($date) . '" placeholder="2026-12-28"></label><button class="button">Show</button></form>
  <ul class="tides" data-tides="' . h($date) . '"><li>Reading the gauge…</li></ul>
  <p class="small">From the harbour\'s own tables, by way of <code>/api/v1/tides?date=' . h($date) . '</code></p>
</section>', 200, '<script src="/assets/app.min.js" defer></script>');
}

function crew_page(): never
{
    $cards = '';
    foreach (crew() as $member) {
        $cards .= '<li data-crew="' . h($member['id']) . '"><strong>' . h($member['name']) . '</strong><span>' . h($member['role']) . '</span><em class="duty">…</em></li>';
    }
    page('Crew', '
<section class="sheet">
  <p class="kicker">Crew</p>
  <h1>The people on the quay</h1>
  <p class="lead">Four of us, and a kettle. If nobody answers on channel 12, somebody is out on the launch.</p>
  <ul class="crew">' . $cards . '</ul>
</section>', 200, '<script src="/assets/crew.min.js" defer></script>');
}

function status_page(): never
{
    page('Status', '
<section class="sheet">
  <p class="kicker">Status</p>
  <h1>Is it working?</h1>
  <table>
    <tr><th>Berth list</th><td><span class="flag free">working</span></td></tr>
    <tr><th>Tide tables</th><td><span class="flag free">working</span></td></tr>
    <tr><th>Mail to berth holders</th><td><span class="flag taken">slow</span></td></tr>
  </table>
  <p class="small">For machines: <a href="/healthz"><code>/healthz</code></a></p>
</section>');
}

function beta(): never
{
    $invite = (string) ($_GET['invite'] ?? '');
    if ($invite !== '' && hash_equals(app('keys', 'invite'), $invite)) {
        page('Winter beta', '<section class="sheet"><p class="kicker">Winter beta</p><h1>Winter berths, half price</h1><p class="lead">Thank you for testing. Your demo booking is confirmed.</p><table><tr><th>Berth</th><td>B3, Pontoon B</td></tr><tr><th>From</th><td>1 January to 31 March</td></tr><tr><th>Booking reference</th><td><code>' . h(app('flags', 'comment')) . '</code></td></tr></table></section>');
    }
    page('Winter beta', '<section class="sheet narrow"><p class="kicker">Winter beta</p><h1>By invitation</h1>' . ($invite !== '' ? '<p class="no">That is not an invite code we gave out.</p>' : '')
        . '<form class="strip" method="get" action="/beta"><label>Invite code <input type="text" name="invite" autocomplete="off"></label><button class="button">Come aboard</button></form></section>', $invite !== '' ? 403 : 200);
}

function office(string $method): never
{
    $device = (string) ($_COOKIE['sw_device'] ?? '');
    if ($device !== '') {
        [$staff, $proof] = explode(':', (string) base64_decode($device, true), 2) + [1 => ''];
        foreach (crew() as $member) {
            if ($member['id'] === $staff && hash_equals(sha1($staff . ':' . app('keys', 'device_salt')), $proof)) {
                if ($member['role'] !== 'Harbour master') {
                    page('Harbour office', '<section class="sheet"><p class="kicker">Harbour office</p><h1>Hello, ' . h($member['name']) . '</h1><p class="lead">This device is remembered. There is nothing in the office for a ' . h(strtolower($member['role'])) . ': the ledger is the harbour master\'s.</p></section>');
                }
                page('Harbour office', '<section class="sheet"><p class="kicker">Harbour office · remembered device</p><h1>Good morning, ' . h($member['name']) . '</h1><table><tr><th>Dues collected</th><td>£18,420.50</td></tr><tr><th>Outstanding</th><td>£2,310.00</td></tr><tr><th>Safe combination</th><td><code>' . h(app('flags', 'office')) . '</code></td></tr></table></section>');
            }
        }
    }
    $said = $method === 'POST' ? '<p class="no">Wrong staff number or password.</p>' : ($device !== '' ? '<p class="no">This device is not one we remember.</p>' : '');
    page('Harbour office', '<section class="sheet narrow"><p class="kicker">Harbour office</p><h1>Staff only</h1>' . $said . '
  <form id="office" class="stack" method="post" action="/office"><label>Staff number <input type="text" name="staff" autocomplete="off" placeholder="hm-000"></label><label>Password <input type="password" name="password"></label><button class="button">Sign in</button></form>
  <p class="small">A device that signed in before is remembered for thirty days.</p></section>', $method === 'POST' ? 401 : 200, '<script src="/assets/office.min.js" defer></script>');
}
