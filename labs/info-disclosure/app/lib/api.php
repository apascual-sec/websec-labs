<?php
/** Slipway: the API behind the pages, the scripts the pages load, and the files that should not be there. */
declare(strict_types=1);

function tides_for(string $date): array
{
    $day   = (int) (strtotime($date . ' 00:00:00 UTC') / 86400);
    $first = ($day * 50) % 745;                       // high water moves on about fifty minutes a day
    $tides = [];
    foreach ([-745 => 'high', -372 => 'low', 0 => 'high', 373 => 'low', 745 => 'high', 1118 => 'low'] as $after => $kind) {
        $minute = $first + $after;
        if ($minute >= 0 && $minute < 1440) {
            $tides[] = ['time' => sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60), 'kind' => $kind . ' water',
                        'height' => $kind === 'high' ? 4.6 + ($day % 7) / 10 : 0.9 + ($day % 5) / 10];
        }
    }
    return $tides;
}

/** What the developers see when something breaks. It was meant for their own machines. */
function debug_page(Throwable $problem): never
{
    $settings = ['app_env' => 'production', 'debug' => true, 'timezone' => 'Europe/London', 'tides_source' => 'tables/porthkerris-2026.csv',
                 'internal_report_url' => '/api/v1/internal/report', 'internal_token' => app('keys', 'internal_token')];
    $body = '<section class="sheet debug"><p class="kicker">Slipway debug · 500</p><h1>' . h(get_class($problem)) . '</h1><p class="lead">' . h($problem->getMessage()) . '</p>'
          . '<h2>Stack</h2><pre>' . h($problem->getTraceAsString()) . '</pre><h2>Request</h2><pre>' . h($_SERVER['REQUEST_METHOD'] . ' ' . $_SERVER['REQUEST_URI']) . '</pre>'
          . '<h2>Application settings</h2><table>';
    foreach ($settings as $name => $value) {
        $body .= '<tr><th>' . h($name) . '</th><td><code>' . h(is_bool($value) ? ($value ? 'true' : 'false') : $value) . '</code></td></tr>';
    }
    page('Error', $body . '</table></section>', 500);
}

function api(string $path, string $method): never
{
    if ($path === '/api/v1/tides') {
        try {
            $date = $_GET['date'] ?? gmdate('Y-m-d');
            if (strtotime($date) === false || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                json_out(['error' => 'date must look like 2026-12-28'], 400);
            }
            json_out(['harbour' => 'Porthkerris', 'date' => $date, 'tides' => tides_for($date)]);
        } catch (Throwable $problem) {
            debug_page($problem);
        }
    }
    if ($path === '/api/v1/internal/report') {
        if (!hash_equals(app('keys', 'internal_token'), (string) ($_GET['token'] ?? ''))) {
            json_out(['error' => 'internal token required'], 403);
        }
        json_out(['report' => 'tide gauge calibration', 'gauge' => 'PK-2', 'drift_mm' => 3, 'reference' => app('flags', 'errors')]);
    }
    if ($path === '/api/v1/export/berths') {
        if (!hash_equals(app('keys', 'api_key'), (string) ($_SERVER['HTTP_X_API_KEY'] ?? ''))) {
            json_out(['error' => 'X-Api-Key required'], 401);
        }
        $csv = "# Slipway berth export · licence " . app('flags', 'bundle') . "\nberth,place,length_m,boat,state\n";
        foreach (BERTHS as $berth) {
            $csv .= implode(',', $berth) . "\n";
        }
        text_out($csv, 'text/csv; charset=utf-8');
    }
    if ($path === '/api/v1/reports/moorings') {
        if (!hash_equals(app('keys', 'report_key'), (string) ($_GET['key'] ?? ''))) {
            json_out(['error' => 'report key required'], 403);
        }
        json_out(['report' => 'moorings inspection', 'inspected' => 14, 'to_replace' => ['C1 riser chain', 'C5 swivel'], 'signed' => app('flags', 'sourcemap')]);
    }
    if ($path === '/api/v1/crew') {
        json_out(['crew' => crew()]);
    }
    if ($path === '/api/v1/office/ledger') {
        $sent = '';
        foreach (getallheaders() as $name => $value) {                 // the web server keeps Authorization out of $_SERVER
            if (strcasecmp($name, 'Authorization') === 0) {
                $sent = (string) $value;
            }
        }
        if (!hash_equals('Bearer ' . app('keys', 'crew_token'), $sent)) {
            json_out(['error' => 'bearer token with the scope office:ledger required'], 401);
        }
        json_out(['ledger' => 'harbour dues, quarter 4', 'collected' => 18420.50, 'outstanding' => 2310.00, 'audit_reference' => app('flags', 'api')]);
    }
    json_out(['error' => 'no such endpoint'], 404);
}

/** The scripts the pages load. They are built on the way out, so that each harbour has its own keys in them. */
function asset(string $name): never
{
    $js = 'application/javascript; charset=utf-8';
    if ($name === 'app.min.js') {
        text_out('(()=>{const e=document.querySelector("[data-tides]");e&&fetch("/api/v1/tides?date="+e.dataset.tides).then(t=>t.json()).then(t=>{e.innerHTML=t.tides.map(n=>`<li><b>${n.time}</b> ${n.kind} · ${n.height.toFixed(1)} m</li>`).join("")});'
            . 'const s={exportBerths:!1,winterBeta:!1},a="' . app('keys', 'api_key') . '";window.__slipway={features:s,exportBerths:()=>s.exportBerths?fetch("/api/v1/export/berths",{headers:{"X-Api-Key":a}}).then(t=>t.text()):Promise.reject(new Error("off"))}})();' . "\n", $js);
    }
    if ($name === 'crew.min.js') {
        text_out('(()=>{fetch("/api/v1/crew").then(r=>r.json()).then(d=>{d.crew.forEach(c=>{const e=document.querySelector(`[data-crew="${c.id}"] .duty`);e&&(e.textContent=c.on_duty?"on duty":"ashore",e.classList.toggle("on",c.on_duty))})})})();' . "\n", $js);
    }
    if ($name === 'booking.min.js') {
        text_out('(()=>{const f=document.querySelector("#book");f&&f.addEventListener("submit",e=>{e.preventDefault();f.querySelector("output").textContent="Berth requests for the summer open on 1 March."})})();' . "\n//# sourceMappingURL=booking.min.js.map\n", $js);
    }
    if ($name === 'booking.min.js.map') {
        text_out(json_encode(['version' => 3, 'file' => 'booking.min.js', 'sourceRoot' => '', 'sources' => ['../src/booking.js', '../src/reports.js'], 'names' => [], 'mappings' => 'AAAA',
            'sourcesContent' => [
                "// Berth requests. The form is switched off until the summer list opens.\nconst form = document.querySelector('#book');\nif (form) {\n  form.addEventListener('submit', (event) => {\n    event.preventDefault();\n    form.querySelector('output').textContent = 'Berth requests for the summer open on 1 March.';\n  });\n}\n",
                "// Harbour office reports. Not used by the public site: the bundler drops this file.\nconst MOORINGS_REPORT = '/api/v1/reports/moorings';\nconst REPORT_KEY = '" . app('keys', 'report_key') . "';\n\nexport function mooringsReport() {\n  return fetch(MOORINGS_REPORT + '?key=' + REPORT_KEY).then((answer) => answer.json());\n}\n",
            ]], JSON_UNESCAPED_SLASHES) . "\n", 'application/json; charset=utf-8');
    }
    if ($name === 'office.min.js') {
        text_out('(()=>{const f=document.querySelector("#office");f&&f.addEventListener("submit",()=>{f.querySelector("button").disabled=!0})})();' . "\n//# sourceMappingURL=office.min.js.map\n", $js);
    }
    if ($name === 'office.min.js.map') {
        text_out(json_encode(['version' => 3, 'file' => 'office.min.js', 'sourceRoot' => '', 'sources' => ['../src/office/login.js', '../src/office/device.js'], 'names' => [], 'mappings' => 'AAAA',
            'sourcesContent' => [
                "// Harbour office sign-in.\nconst form = document.querySelector('#office');\nif (form) {\n  form.addEventListener('submit', () => { form.querySelector('button').disabled = true; });\n}\n",
                "// Remember this device. After a good sign-in the server sets the cookie sw_device, and a\n// device that has it is let straight into the office for thirty days.\n//\n//   sw_device = base64( staffId + ':' + sha1( staffId + ':' + DEVICE_SALT ) )\n//\n// DEVICE_SALT used to be in this file. It is now SLIPWAY_DEVICE_SALT in the server's\n// environment, where the browser cannot see it. The server checks the cookie the same way.\nexport function hasDevice() {\n  return document.cookie.split('; ').some((c) => c.startsWith('sw_device='));\n}\n",
            ]], JSON_UNESCAPED_SLASHES) . "\n", 'application/json; charset=utf-8');
    }
    not_found();
}

/** Files that were never meant to be on the web server. */
function leftovers(string $path): void
{
    if ($path === '/robots.txt') {
        text_out("User-agent: *\nDisallow: /exports/\nDisallow: /office\nDisallow: /beta\n");
    }
    if ($path === '/exports' || $path === '/exports/') {
        $files = ['README.txt' => ['2026-11-30 09:12', '212'], 'berth-holders-2026.csv' => ['2026-12-19 17:40', '1.1K'], 'dues-2026-q4.csv' => ['2026-12-19 17:41', '388']];
        $rows  = '';
        foreach ($files as $name => [$when, $size]) {
            $rows .= '<tr><td><a href="/exports/' . h($name) . '">' . h($name) . '</a></td><td>' . $when . '</td><td class="num">' . $size . '</td></tr>';
        }
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 3.2 Final//EN"><html><head><title>Index of /exports</title></head><body><h1>Index of /exports</h1>'
           . '<table><tr><th>Name</th><th>Last modified</th><th>Size</th></tr><tr><th colspan="3"><hr></th></tr>'
           . '<tr><td><a href="/">Parent Directory</a></td><td>&nbsp;</td><td class="num">-</td></tr>' . $rows . '<tr><th colspan="3"><hr></th></tr></table></body></html>' . "\n";
        exit;
    }
    if ($path === '/exports/README.txt') {
        text_out("Nightly exports for the accountant.\nThese are picked up by the office PC at 06:00. Do not link to this folder from the site.\n");
    }
    if ($path === '/exports/berth-holders-2026.csv') {
        text_out("berth,boat,holder,phone,gate_code,paid_until\nA1,Kittiwake,N. Penhale,01632 960014," . app('flags', 'listing') . ",2027-03-31\nA7,Second Wind,R. Bolitho,01632 960107,4471,2027-03-31\n"
               . "B4,Limpet,E. Trevena,01632 960164,9038,2026-12-31\nC5,Morwenna,S. Nancarrow,01632 960195,2256,2027-03-31\n", 'text/csv; charset=utf-8');
    }
    if ($path === '/exports/dues-2026-q4.csv') {
        text_out("berth,quarter,due,paid\nA1,2026-Q4,612.00,612.00\nA7,2026-Q4,484.50,484.50\nB4,2026-Q4,408.00,0.00\nC5,2026-Q4,357.00,357.00\n", 'text/csv; charset=utf-8');
    }
    if ($path === '/config.php') {
        text_out('', 'text/html; charset=utf-8');                // the real one runs, and prints nothing
    }
    if ($path === '/config.php.bak') {
        text_out("<?php\n// Slipway settings. Copy made before the move to the new database server (J.T., 2 December).\nreturn [\n    'app_env'     => 'production',\n    'db_host'     => 'db.internal.slipway.example',\n"
               . "    'db_name'     => 'slipway',\n    'db_user'     => 'slipway_app',\n    'db_password' => '" . app('flags', 'backup') . "',\n    'timezone'    => 'Europe/London',\n];\n");
    }
    if (preg_match('#^/_profiler/([0-9a-f]{6})$#', $path, $found)) {
        if (!hash_equals(app('keys', 'profiler'), $found[1])) {
            not_found();
        }
        $rows = '';
        foreach (['APP_ENV' => 'production', 'APP_DEBUG' => '1', 'SLIPWAY_TIDES_SOURCE' => 'tables/porthkerris-2026.csv', 'SLIPWAY_SIGNING_KEY' => app('flags', 'headers'), 'TZ' => 'Europe/London'] as $name => $value) {
            $rows .= '<tr><th>' . h($name) . '</th><td><code>' . h($value) . '</code></td></tr>';
        }
        page('Profiler', '<section class="sheet debug"><p class="kicker">Profiler · token ' . h($found[1]) . '</p><h1>Request profile</h1><p class="lead">GET /api/v1/tides · 200 · 4 ms · 1 query</p><h2>Server parameters</h2><table>' . $rows . '</table></section>');
    }
    if ($path === '/healthz') {
        header('Content-Type: application/json; charset=utf-8');
        if (($_GET['full'] ?? '') === '1') {
            echo json_encode(['status' => 'ok', 'checks' => ['database' => 'ok', 'tide_tables' => 'ok', 'mail' => 'degraded'], 'build' => '2026.12.3',
                'env' => ['APP_ENV' => 'production', 'TZ' => 'Europe/London', 'SLIPWAY_DEVICE_SALT' => app('keys', 'device_salt'), 'SLIPWAY_MAIL_FROM' => 'office@slipway.example']], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
        } else {
            echo json_encode(['status' => 'ok', 'details' => '/healthz?full=1'], JSON_UNESCAPED_SLASHES), "\n";
        }
        exit;
    }
}
