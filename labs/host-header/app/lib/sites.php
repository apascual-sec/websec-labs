<?php
/**
 * The sites this server answers as. Which one a visitor gets depends on the name in the
 * Host header: the hosting company's own site, its staging copy, its intranet, or the site
 * of one of its customers.
 */
declare(strict_types=1);

// ---- www.gantry.test: the company's own site ------------------------------------------------

function page_home(): never
{
    $sites = rows("SELECT name, title FROM tenants WHERE name IN ('quince', 'cinema', 'parish-council') ORDER BY name");
    page('Small-town hosting', function () use ($sites) { ?>
<section class="hero">
  <p class="eyebrow">Hosting · mail · domains</p>
  <h1>Fifty sites, one rack, two people.</h1>
  <p class="lead">Gantry has hosted the bakery, the cinema and the parish council since 2009. Everything lives on one server, and the server tells the sites apart by the name it is asked for.</p>
</section>
<section class="tiles">
  <?php foreach (PORTALS as $slug => [$title, $blurb]): if ($slug === 'staff') { continue; } ?>
  <a class="tile" href="/<?= $slug ?>"><h2><?= h($title) ?></h2><p><?= h($blurb) ?></p></a>
  <?php endforeach; ?>
  <a class="tile" href="/builder"><h2>Site builder</h2><p>A site of your own in a minute.</p></a>
  <a class="tile" href="/uptime"><h2>Uptime</h2><p>Is this server answering?</p></a>
  <a class="tile" href="/control"><h2>Control room</h2><p>For whoever sits at the console.</p></a>
  <a class="tile" href="/about"><h2>How it is laid out</h2><p>Names, proxies, mail and the edge.</p></a>
</section>
<section class="panel">
  <h2>Sites we host</h2>
  <!-- new sites are previewed on staging before they go live -->
  <ul class="sites">
    <?php foreach ($sites as $site): ?>
    <li><code><?= h($site['name']) ?>.<?= DOMAIN ?></code> <?= h($site['title']) ?></li>
    <?php endforeach; ?>
    <li class="small">and forty-seven more, most of them made with the site builder</li>
  </ul>
  <p class="small">All of them, and this page, are served from the same address. To see one from here, ask this server for it by name: <code>curl -H 'Host: quince.<?= DOMAIN ?>' <?= h(cfg('app_url')) ?>/</code></p>
</section>
<?php });
}

function page_about(): never
{
    page('How this server is laid out', function () { ?>
<section class="panel">
  <p class="eyebrow">For customers who ask</p>
  <h1>How this server is laid out</h1>
  <p class="lead">One machine, one address, many names. A request says which site it wants in its <code>Host</code> header, and the server believes it.</p>
  <table>
    <thead><tr><th>Name</th><th>What answers</th></tr></thead>
    <tbody>
      <tr><td><code>www.<?= DOMAIN ?></code>, and any name the server does not know</td><td>this site and its portals</td></tr>
      <tr><td><code>&lt;customer&gt;.<?= DOMAIN ?></code></td><td>the customer's site, made with the site builder</td></tr>
      <tr><td>a parked domain</td><td>one page that says the domain is parked</td></tr>
      <tr><td>a few names of our own</td><td>things that are not for customers</td></tr>
    </tbody>
  </table>
  <h2>What sits in front</h2>
  <p>Depending on the year a portal was written, it has lived behind a load balancer, a CDN or nothing at all. Proxies tell the application about the original request with headers such as <code>X-Forwarded-Host</code>, <code>X-Forwarded-For</code>, <code>X-Forwarded-Prefix</code> and the standard <code>Forwarded</code>. Each portal trusts the ones its author knew.</p>
  <h2>Parked domains</h2>
  <p>A domain that has no site yet shows one page saying so, for example <code>elderflower.test</code> or <code>millroad-garage.test</code>. Parked names point at the parking balancer, which passes each request on to this server with the name the visitor asked for in <code>X-Forwarded-Host</code>.</p>
  <h2>Mail</h2>
  <p>Messages from the portals land in the mailbox of the account, on this site. On their way out they pass the mail gateway, which opens every link and picture that points outside Gantry to check it for malware.</p>
  <h2>The edge</h2>
  <p>Customers with busy sites put <a href="<?= h(app('urls', 'edge')) ?>">Gantry Edge</a> in front of them. It forwards each request to the origin of the site named in the Host header.</p>
</section>
<?php });
}

/** The control room: for whoever sits at the server's own console, which opens it as http://localhost/. */
function page_control(): never
{
    $asked = strtolower(header_in('Host'));
    if ($asked !== 'localhost' && $asked !== 'localhost:80') {
        refuse(403, 'Console only', 'The control room opens on the server\'s own console, at http://localhost/control. This request asked for ' . header_in('Host') . '.');
    }
    page('Control room', function () { ?>
<section class="panel narrow">
  <p class="eyebrow">Control room</p>
  <h1>All green</h1>
  <table>
    <thead><tr><th>Check</th><th>State</th></tr></thead>
    <tbody>
      <tr><td>Web</td><td>up, 51 sites</td></tr>
      <tr><td>Mail gateway</td><td>up, 3 messages queued</td></tr>
      <tr><td>Backups</td><td>last night, 02:10</td></tr>
    </tbody>
  </table>
  <p class="notes">Pager code for tonight's on-call: <?= h(app('flags', 'local')) ?></p>
</section>
<?php });
}

/** Uptime: the site asks itself whether it is up, at the address it believes it has. */
function page_uptime(): never
{
    $result = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $status = fetch_status('http://' . header_in('Host') . '/internal/ping', ['X-Gantry-Key: ' . app('secrets', 'internal_key')]);
        $result = $status === 200 ? 'up' : 'down';
    }
    page('Uptime', function () use ($result) { ?>
<section class="panel narrow">
  <p class="eyebrow">Uptime</p>
  <h1>Is it up?</h1>
  <p class="lead">Press the button and this site calls its own health check, the way the monitoring does every minute.</p>
  <?php if ($result === 'up'): ?><p class="done">Up. The health check answered.</p><?php endif; ?>
  <?php if ($result === 'down'): ?><p class="problem">Down, or not answering the way it should.</p><?php endif; ?>
  <form method="post" action="/uptime"><button>Check now</button></form>
  <p class="small">The health check is at <code>/internal/ping</code>. It, and the rest of <code>/internal/</code>, only answers requests that carry the server's own key.</p>
</section>
<?php });
}

function page_internal(string $path): never
{
    header('Content-Type: text/plain; charset=utf-8');
    if (!hash_equals(app('secrets', 'internal_key'), header_in('X-Gantry-Key'))) {
        http_response_code(403);
        exit("Internal: send the server's key in X-Gantry-Key.\n");
    }
    if ($path === '/internal/ping') {
        exit("pong\n");
    }
    if ($path === '/internal/keys') {
        exit("backup-encryption: " . app('flags', 'callback') . "\nmail-gateway: mg-" . substr(app('secrets', 'cookie_key'), 0, 12) . "\n");
    }
    http_response_code(404);
    exit("Internal: /internal/ping and /internal/keys.\n");
}

// ---- the site builder, and the sites it makes ------------------------------------------------

function page_builder(): never
{
    $mine    = pass('owner');
    $problem = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = strtolower(param($_POST, 'name', 20));
        if (!preg_match('/^[a-z][a-z0-9-]{2,19}$/', $name) || in_array($name, ['www', 'staging', 'intranet', 'mail', 'edge'], true)) {
            $problem = 'A site name is 3 to 20 small letters, digits or dashes, and starts with a letter.';
        } elseif (row('SELECT name FROM tenants WHERE name = ?', [$name])) {
            $problem = 'That name is taken.';
        } else {
            q('INSERT INTO tenants (name, title, notes) VALUES (?, ?, ?)', [$name, ucfirst($name), 'Your notes are empty. Only the owner of a site sees them.']);
            pass_give('owner', ['site' => $name]);
            go('/builder');
        }
    }
    page('Site builder', function () use ($mine, $problem) { ?>
<section class="panel narrow">
  <p class="eyebrow">Site builder</p>
  <?php if ($mine): ?>
  <h1><?= h($mine['site']) ?>.<?= DOMAIN ?></h1>
  <p class="lead">Your site is live. You are signed in as its owner.</p>
  <p>The owner's page of a site is at <code>/owner</code>, on the site itself:</p>
  <pre>curl -H 'Host: <?= h($mine['site']) ?>.<?= DOMAIN ?>' -b 'gy_owner=<?= h((string) ($_COOKIE['gy_owner'] ?? '')) ?>' <?= h(cfg('app_url')) ?>/owner</pre>
  <p class="small">curl picks cookies from a jar by the name in <code>Host</code>, so the cookie goes in by hand.</p>
  <form method="post" action="/builder/out"><button class="quiet">Sign out</button></form>
  <?php else: ?>
  <h1>A site of your own</h1>
  <p class="lead">Pick a name. Your site answers at <code>name.<?= DOMAIN ?></code> straight away.</p>
  <?php if ($problem): ?><p class="problem"><?= h($problem) ?></p><?php endif; ?>
  <form method="post" action="/builder" class="stack">
    <label>Site name <input name="name" pattern="[a-z][a-z0-9-]{2,19}" autocomplete="off" required></label>
    <button>Build it</button>
  </form>
  <?php endif; ?>
</section>
<?php }, $problem ? 400 : 200);
}

/** A customer's site: a front page for everybody, and /owner for the owner. */
function tenant_site(array $site, string $path): never
{
    $nav = ['/' => $site['title'], '/owner' => 'Owner'];
    if ($path === '/owner') {
        // an owner is signed in. Which site they own is not asked: the page shows the site it is being served as
        if (!pass('owner')) {
            page('Owners only', function () { ?>
<section class="panel narrow">
  <p class="eyebrow">403</p>
  <h1>Owners only</h1>
  <p>Sign in with the site builder on www.<?= DOMAIN ?> first.</p>
</section>
<?php       }, 403, $site['title'], $nav);
        }
        page('Owner', function () use ($site) { ?>
<section class="panel narrow">
  <p class="eyebrow">Owner's page · <?= h($site['name']) ?>.<?= DOMAIN ?></p>
  <h1><?= h($site['title']) ?></h1>
  <p class="notes"><?= h($site['notes']) ?></p>
</section>
<?php   }, 200, $site['title'], $nav);
    }
    page($site['title'], function () use ($site) { ?>
<section class="hero">
  <p class="eyebrow"><?= h($site['name']) ?>.<?= DOMAIN ?></p>
  <h1><?= h($site['title']) ?></h1>
  <p class="lead">This site is hosted by Gantry. Its owner has not put anything here yet.</p>
</section>
<?php }, $path === '/' ? 200 : 404, $site['title'], $nav);
}

// ---- staging.gantry.test ---------------------------------------------------------------------

function staging_site(): never
{
    page('Staging', function () { ?>
<section class="panel">
  <p class="eyebrow">Staging · not for customers</p>
  <h1>staging.<?= DOMAIN ?></h1>
  <p class="lead">A copy of the live site, where changes are tried first. It was never meant to be reachable from outside; it is, because every name on this server is.</p>
  <table>
    <thead><tr><th>Setting</th><th>Value</th></tr></thead>
    <tbody>
      <tr><td>Database</td><td>gantry_staging</td></tr>
      <tr><td>Mail</td><td>written to a file, not sent</td></tr>
      <tr><td>Deploy key</td><td><?= h(app('flags', 'vhost')) ?></td></tr>
    </tbody>
  </table>
</section>
<?php }, 200, 'Gantry staging', ['/' => 'Staging']);
}

// ---- parked domains ------------------------------------------------------------------------

/**
 * A parked domain has one page. Parked names are pointed at the parking balancer, which hands
 * the request to this server; the register says what to show. Returns when the name is not parked.
 */
function parked_site(string $name): void
{
    try {
        $register = new PDO('sqlite:' . PARKING_DB, null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $found    = $register->query("SELECT domain, notice FROM parked WHERE domain = '$name' LIMIT 1")->fetch(PDO::FETCH_NUM);
    } catch (PDOException) {
        refuse(500, 'Parking register', 'The parking register could not be read.');
    }
    if (!$found) {
        return;
    }
    page((string) $found[0], function () use ($found) { ?>
<section class="hero">
  <p class="eyebrow">Parked with Gantry</p>
  <h1><?= h((string) $found[0]) ?></h1>
  <p class="lead"><?= h((string) $found[1]) ?></p>
</section>
<?php }, 200, 'Gantry parking', []);
}

// ---- intranet.gantry.test ------------------------------------------------------------------------

function intranet_site(string $method, string $path): never
{
    $address = header_in('X-Forwarded-For') !== '' ? trim(explode(',', header_in('X-Forwarded-For'))[0]) : (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (!preg_match('/^10\.20\.0\.\d{1,3}$/', $address)) {
        page('Office network only', function () use ($address) { ?>
<section class="panel narrow">
  <p class="eyebrow">403</p>
  <h1>Office network only</h1>
  <p>The intranet is for the office network, 10.20.0.0/24. This request comes from <?= h($address) ?>.</p>
</section>
<?php   }, 403, 'Gantry intranet', ['/' => 'Intranet']);
    }
    portal_route('staff', $method, $path);
    if ($path !== '/') {
        page('Not found', function () { ?>
<section class="panel narrow"><p class="eyebrow">404</p><h1>Not on the intranet</h1></section>
<?php   }, 404, 'Gantry intranet', ['/' => 'Intranet', '/staff' => 'Staff']);
    }
    page('Intranet', function () { ?>
<section class="panel">
  <p class="eyebrow">Intranet</p>
  <h1>The rack, and the two of us</h1>
  <table>
    <thead><tr><th>Who</th><th>Username</th><th>Does</th></tr></thead>
    <tbody>
      <tr><td>Ottilie Brandt</td><td><code>ops</code></td><td>Everything with a power cable</td></tr>
      <tr><td>Kasper Lund</td><td><code>kasper</code></td><td>Everything with a customer</td></tr>
    </tbody>
  </table>
  <p>The staff portal is at <a href="/staff">/staff</a>. Since the move, the intranet sits behind the office proxy, under a folder of its own on some days and at the top on others.</p>
</section>
<?php }, 200, 'Gantry intranet', ['/' => 'Intranet', '/staff' => 'Staff']);
}
