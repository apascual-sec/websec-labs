<?php
/** Aviary ID front controller: the OAuth 2.0 and OpenID Connect endpoints, the API and a few pages. */
declare(strict_types=1);

require __DIR__ . '/../lib/idp.php';

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path   = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

// Scripts on other sites may call the token endpoint, userinfo and the API.
if ($method === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Authorization, Content-Type');
    http_response_code(204);
    exit;
}

// ---- discovery -----------------------------------------------------------------------------------

function discovery(): never
{
    $at = issuer();
    json_reply([
        'issuer'                                => $at,
        'authorization_endpoint'                => $at . '/authorize',
        'token_endpoint'                        => $at . '/token',
        'userinfo_endpoint'                     => $at . '/userinfo',
        'jwks_uri'                              => $at . '/jwks.json',
        'registration_endpoint'                 => $at . '/register',
        'scopes_supported'                      => ALL_SCOPES,
        'response_types_supported'              => ['code', 'token', 'id_token'],
        'grant_types_supported'                 => ['authorization_code', 'implicit', 'client_credentials', 'refresh_token'],
        'subject_types_supported'               => ['public'],
        'id_token_signing_alg_values_supported' => ['RS256'],
        'token_endpoint_auth_methods_supported' => ['client_secret_post', 'client_secret_basic', 'none'],
        'claims_supported'                      => ['sub', 'name', 'email', 'email_verified'],
    ]);
}

function jwks(): never
{
    $public = openssl_pkey_get_details(openssl_pkey_get_private((string) file_get_contents(IDP_KEY)))['key'];
    json_reply(['keys' => [pem_to_jwk($public, 'aviary-1')]]);
}

// ---- the authorization endpoint ------------------------------------------------------------------

/** Is this redirect_uri one the application registered? Each application says how strictly to compare. */
function redirect_allowed(array $client, string $uri): bool
{
    if (!preg_match('#^https?://#i', $uri)) {
        return false;
    }
    $registered = explode(' ', $client['redirect']);
    return match ($client['compare']) {
        'any'    => true,
        'prefix' => str_starts_with($uri, $registered[0]),
        default  => in_array($uri, $registered, true),
    };
}

/** Sends the browser back to the application with the answer: in the query for a code, after the # for tokens. */
function back(string $redirect, string $type, array $answer): never
{
    $answer = http_build_query(array_filter($answer, fn ($value) => $value !== ''), '', '&', PHP_QUERY_RFC3986);
    if ($type === 'code') {
        go($redirect . (str_contains($redirect, '?') ? '&' : '?') . $answer);
    }
    go($redirect . '#' . $answer);
}

function authorize(): never
{
    $ask    = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
    $client = irow('SELECT * FROM clients WHERE id = ?', [param($ask, 'client_id')]);
    if (!$client) {
        idp_problem('Unknown application', 'There is no application with that client_id.');
    }
    $redirect = param($ask, 'redirect_uri');
    if (!redirect_allowed($client, $redirect)) {
        idp_problem('Invalid redirect_uri', 'That redirect_uri is not registered for ' . $client['name'] . '.');
    }
    $type  = param($ask, 'response_type');
    $state = param($ask, 'state', 500);
    if (!in_array($type, ['code', 'token', 'id_token'], true)) {
        $type = 'code';
        back($redirect, $type, ['error' => 'unsupported_response_type', 'error_description' => 'Use code, token or id_token.', 'state' => $state]);
    }
    if (!in_array($type, explode(' ', $client['types']), true)) {
        back($redirect, $type, ['error' => 'unauthorized_client', 'error_description' => 'This application may not use response_type=' . $type . '.', 'state' => $state]);
    }
    $scopes = array_values(array_intersect(scopes_of(param($ask, 'scope')), explode(' ', $client['scopes'])));
    if (!$scopes) {
        back($redirect, $type, ['error' => 'invalid_scope', 'error_description' => 'None of the scopes asked for is allowed for this application.', 'state' => $state]);
    }

    $user = idp_user();
    if (!$user) {
        if (param($ask, 'prompt') === 'none') {
            back($redirect, $type, ['error' => 'login_required', 'error_description' => 'Nobody is signed in.', 'state' => $state]);
        }
        go('/login?return=' . rawurlencode((string) $_SERVER['REQUEST_URI']));
    }

    // Applications of the network are trusted, and signing in alone (scope openid) shares nothing
    // worth asking about. Anything else is put to the person.
    if (!$client['firstparty'] && $scopes !== ['openid'] && param($ask, 'consent') !== 'allow') {
        if (param($ask, 'consent') === 'deny') {
            back($redirect, $type, ['error' => 'access_denied', 'error_description' => 'The person said no.', 'state' => $state]);
        }
        idp_page('Allow access', function () use ($ask, $client, $scopes, $user) { ?>
<section class="card narrow">
  <p class="tag">An application is asking</p>
  <h1><?= ih($client['name']) ?></h1>
  <p>wants to use your Aviary ID, <strong><?= ih($user['email']) ?></strong>, for:</p>
  <ul class="scopes"><?php foreach ($scopes as $scope): ?><li><code><?= ih($scope) ?></code></li><?php endforeach; ?></ul>
  <form method="post" action="/authorize" class="row">
    <?php foreach (['client_id', 'redirect_uri', 'response_type', 'scope', 'state', 'nonce'] as $name): ?>
    <input type="hidden" name="<?= $name ?>" value="<?= ih(param($ask, $name)) ?>">
    <?php endforeach; ?>
    <button name="consent" value="allow">Allow</button>
    <button name="consent" value="deny" class="plain">Deny</button>
  </form>
</section>
<?php   });
    }

    $scope = implode(' ', $scopes);
    $nonce = param($ask, 'nonce', 200);
    if ($type === 'code') {
        $code = 'avc_' . bin2hex(random_bytes(16));
        iq('INSERT INTO codes (code, client, user, scope, redirect, nonce, created, used) VALUES (?, ?, ?, ?, ?, ?, ?, 0)',
           [$code, $client['id'], $user['id'], $scope, $redirect, $nonce, time()]);
        back($redirect, $type, ['code' => $code, 'state' => $state]);
    }
    if ($type === 'token') {
        back($redirect, $type, ['access_token' => new_token('access', $client['id'], (int) $user['id'], $scope), 'token_type' => 'Bearer', 'expires_in' => '3600', 'scope' => $scope, 'state' => $state]);
    }
    back($redirect, $type, ['id_token' => id_token($user, $client['id'], $scopes, $nonce), 'state' => $state]);
}

// ---- the token endpoint --------------------------------------------------------------------------

function token(): never
{
    $id     = param($_POST, 'client_id');
    $secret = param($_POST, 'client_secret');
    if (preg_match('/^Basic\s+(\S+)$/', (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ''), $found) && str_contains((string) base64_decode($found[1]), ':')) {
        [$id, $secret] = explode(':', (string) base64_decode($found[1]), 2);
    }
    $client = irow('SELECT * FROM clients WHERE id = ?', [$id]);
    if (!$client) {
        oauth_error('invalid_client', 'There is no application with that client_id.', 401);
    }
    $confidential = $client['secret'] !== null;
    if ($confidential && !hash_equals((string) $client['secret'], $secret)) {
        oauth_error('invalid_client', 'This application has a client_secret, and that is not it.', 401);
    }
    $grant = param($_POST, 'grant_type');
    if (!in_array($grant, explode(' ', $client['grants']), true)) {
        oauth_error('unauthorized_client', 'This application may not use grant_type=' . ($grant === '' ? '(none)' : $grant) . '.');
    }

    if ($grant === 'authorization_code') {
        $code = irow('SELECT * FROM codes WHERE code = ? AND used = 0 AND created > ?', [param($_POST, 'code'), time() - 300]);
        if (!$code || $code['client'] !== $client['id']) {
            oauth_error('invalid_grant', 'That code is wrong, used, expired or belongs to another application.');
        }
        if ($client['bind'] && $code['redirect'] !== param($_POST, 'redirect_uri')) {
            oauth_error('invalid_grant', 'redirect_uri is not the one the code was issued for.');
        }
        iq('UPDATE codes SET used = 1 WHERE code = ?', [$code['code']]);
        $user   = irow('SELECT * FROM users WHERE id = ?', [$code['user']]);
        $scopes = scopes_of($code['scope']);
        $answer = ['access_token' => new_token('access', $client['id'], (int) $user['id'], $code['scope']), 'token_type' => 'Bearer', 'expires_in' => 3600, 'scope' => $code['scope']];
        if (in_array('refresh_token', explode(' ', $client['grants']), true)) {
            $answer['refresh_token'] = new_token('refresh', $client['id'], (int) $user['id'], $code['scope']);
        }
        if (in_array('openid', $scopes, true)) {
            $answer['id_token'] = id_token($user, $client['id'], $scopes, (string) $code['nonce']);
        }
        json_reply($answer);
    }

    if ($grant === 'client_credentials') {
        $scopes = array_values(array_intersect(scopes_of(param($_POST, 'scope')), explode(' ', $client['scopes'])));
        if (!$scopes) {
            oauth_error('invalid_scope', 'Ask for a scope this application is allowed: ' . $client['scopes'] . '.');
        }
        $scope = implode(' ', $scopes);
        json_reply(['access_token' => new_token('access', $client['id'], null, $scope), 'token_type' => 'Bearer', 'expires_in' => 3600, 'scope' => $scope]);
    }

    // refresh_token
    $refresh = irow("SELECT * FROM tokens WHERE token = ? AND kind = 'refresh' AND created > ?", [param($_POST, 'refresh_token'), time() - 86400]);
    if (!$refresh || $refresh['client'] !== $client['id']) {
        oauth_error('invalid_grant', 'That refresh token is wrong, expired or belongs to another application.');
    }
    // a refreshed token may ask for a scope. Nobody compares it with what the person agreed to.
    $asked = scopes_of(param($_POST, 'scope'));
    $scope = $asked ? implode(' ', $asked) : $refresh['scope'];
    json_reply(['access_token' => new_token('access', $client['id'], (int) $refresh['user'], $scope), 'token_type' => 'Bearer', 'expires_in' => 3600, 'scope' => $scope,
                'refresh_token' => $refresh['token']]);
}

function userinfo(): never
{
    $token = bearer();
    $user  = $token && $token['user'] !== null ? irow('SELECT * FROM users WHERE id = ?', [$token['user']]) : null;
    if (!$user) {
        header('WWW-Authenticate: Bearer error="invalid_token"');
        oauth_error('invalid_token', 'Send the access token of a person: Authorization: Bearer ...', 401);
    }
    $scopes = scopes_of($token['scope']);
    $claims = ['sub' => $user['sub']];
    if (in_array('profile', $scopes, true)) {
        $claims['name'] = $user['name'];
    }
    if (in_array('email', $scopes, true)) {
        $claims += ['email' => $user['email'], 'email_verified' => (bool) $user['verified']];
    }
    json_reply($claims);
}

/** Dynamic client registration: anybody may register an application. */
function register(): never
{
    $ask  = json_decode((string) file_get_contents('php://input', false, null, 0, 20000), true);
    $uris = is_array($ask) && is_array($ask['redirect_uris'] ?? null) ? array_values(array_filter($ask['redirect_uris'], 'is_string')) : [];
    $uris = array_filter($uris, fn (string $uri): bool => (bool) preg_match('#^https?://[^\s]{3,300}$#', $uri));
    if (!$uris) {
        oauth_error('invalid_redirect_uri', 'Send JSON with at least one redirect_uris entry: {"client_name": "...", "redirect_uris": ["https://..."]}');
    }
    $name   = mb_substr(is_string($ask['client_name'] ?? null) && trim($ask['client_name']) !== '' ? trim($ask['client_name']) : 'Unnamed application', 0, 60);
    $id     = 'app-' . bin2hex(random_bytes(6));
    $secret = bin2hex(random_bytes(16));
    iq("INSERT INTO clients (id, secret, name, redirect, compare, types, grants, scopes, firstparty, bind) VALUES (?, ?, ?, ?, 'exact', 'code token id_token', 'authorization_code', 'openid profile email', 0, 1)",
       [$id, $secret, $name, implode(' ', array_slice($uris, 0, 5))]);
    json_reply(['client_id' => $id, 'client_secret' => $secret, 'client_name' => $name, 'redirect_uris' => array_slice($uris, 0, 5),
                'grant_types' => ['authorization_code', 'implicit'], 'response_types' => ['code', 'token', 'id_token'], 'scope' => 'openid profile email'], 201);
}

// ---- the API -------------------------------------------------------------------------------------

/** The token of a request, if it carries the scope. $whose: 'person', 'application' or 'any'. */
function api_token(string $scope, string $whose): array
{
    $token = bearer();
    if (!$token) {
        header('WWW-Authenticate: Bearer');
        oauth_error('invalid_token', 'Send an access token: Authorization: Bearer ...', 401);
    }
    if (!in_array($scope, scopes_of($token['scope']), true)) {
        oauth_error('insufficient_scope', 'This needs the scope ' . $scope . '. The token has: ' . $token['scope'] . '.', 403);
    }
    if ($whose === 'person' && $token['user'] === null) {
        oauth_error('invalid_token', 'This needs the token of a person, not of an application.', 403);
    }
    if ($whose === 'application' && $token['user'] !== null) {
        oauth_error('invalid_token', 'This is for applications: a token from client_credentials, not a person\'s.', 403);
    }
    return $token;
}

function api(string $path): never
{
    if ($path === '/api/bird-of-the-day') {
        api_token('bird:today', 'any');
        $birds = [['Wren', 'Heard before it is seen, in every hedge on the lane.'], ['Curlew', 'Back on the estuary at low water.'], ['Goldfinch', 'A charm of thirty on the teasels by the car park.'],
                  ['Kestrel', 'Hovering over the verge of the bypass.'], ['Treecreeper', 'Up the old oak, one spiral at a time.'], ['Lapwing', 'Tumbling over the water meadow.'], ['Dunnock', 'Under the feeder, minding its own business.']];
        [$species, $note] = $birds[(int) date('z') % count($birds)];
        json_reply(['species' => $species, 'note' => $note, 'day' => date('Y-m-d')]);
    }
    if ($path === '/api/sightings') {
        $token = api_token('sightings:read', 'person');
        json_reply(['sightings' => irows('SELECT species, place, day, private, note FROM sightings WHERE user = ? ORDER BY day DESC', [$token['user']])]);
    }
    if ($path === '/api/albums') {
        $token = api_token('albums:read', 'person');
        json_reply(['albums' => irows('SELECT title, photos, private, caption FROM albums WHERE user = ? ORDER BY id', [$token['user']])]);
    }
    if ($path === '/api/records') {
        api_token('records:read', 'application');
        json_reply(['records' => irows('SELECT species, county, year, status, location FROM records ORDER BY year DESC')]);
    }
    if ($path === '/api/wardens/log') {
        api_token('wardens:read', 'person');
        json_reply(['log' => irows('SELECT day, reserve, entry FROM wardens ORDER BY day DESC')]);
    }
    oauth_error('not_found', 'No such endpoint.', 404);
}

// ---- pages ---------------------------------------------------------------------------------------

function safe_return(string $to): string
{
    return preg_match('#^/(?![/\\\\])#', $to) ? $to : '/account';
}

function page_login(string $problem = ''): never
{
    $return = safe_return(param($_REQUEST, 'return'));
    idp_page('Sign in', function () use ($problem, $return) { ?>
<section class="card narrow">
  <p class="tag">Aviary ID</p>
  <h1>Sign in</h1>
  <?php if ($problem): ?><p class="problem"><?= ih($problem) ?></p><?php endif; ?>
  <form method="post" action="/login" class="stack">
    <input type="hidden" name="return" value="<?= ih($return) ?>">
    <label>Email <input name="email" type="email" autocomplete="username" required></label>
    <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
    <button>Sign in</button>
  </form>
  <p class="small">No account yet? <a href="/signup?return=<?= ih(rawurlencode($return)) ?>">Create one</a>. It takes a minute.</p>
</section>
<?php }, $problem ? 401 : 200);
}

function post_login(): never
{
    $user = irow('SELECT * FROM users WHERE email = ?', [strtolower(param($_POST, 'email', 120))]);
    if (!$user || !password_verify(param($_POST, 'password', 200), $user['password'])) {
        page_login('That email and password do not match.');
    }
    idp_sign_in((int) $user['id']);
    go(safe_return(param($_POST, 'return')));
}

function page_signup(string $problem = ''): never
{
    $return = safe_return(param($_REQUEST, 'return'));
    idp_page('Create an account', function () use ($problem, $return) { ?>
<section class="card narrow">
  <p class="tag">Aviary ID</p>
  <h1>Create an account</h1>
  <p>One account for every site of the network: the forums, the county lists and the applications that sign in with Aviary ID.</p>
  <?php if ($problem): ?><p class="problem"><?= ih($problem) ?></p><?php endif; ?>
  <form method="post" action="/signup" class="stack">
    <input type="hidden" name="return" value="<?= ih($return) ?>">
    <label>Your name <input name="name" maxlength="60" required></label>
    <label>Email <input name="email" type="email" maxlength="120" required></label>
    <label>Password <input name="password" type="password" minlength="8" required></label>
    <button>Create my account</button>
  </form>
</section>
<?php }, $problem ? 400 : 200);
}

function post_signup(): never
{
    $name     = param($_POST, 'name', 60);
    $email    = strtolower(param($_POST, 'email', 120));
    $password = param($_POST, 'password', 200);
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        page_signup('A name, an email address and a password of at least 8 characters, please.');
    }
    if (irow('SELECT id FROM users WHERE email = ?', [$email])) {
        page_signup('There is already an account with that email address.');
    }
    // the address is taken at its word: nothing is sent to it, and nothing is marked as verified
    iq('INSERT INTO users (email, name, password, verified, sub) VALUES (?, ?, ?, 0, ?)', [$email, $name, password_hash($password, PASSWORD_BCRYPT, ['cost' => 6]), 'av-' . bin2hex(random_bytes(8))]);
    idp_sign_in((int) idb()->lastInsertId());
    go(safe_return(param($_POST, 'return')));
}

function page_account(): never
{
    $me = idp_user() ?? go('/login?return=/account');
    idp_page('Your account', function () use ($me) { ?>
<section class="card narrow">
  <p class="tag">Your Aviary ID</p>
  <h1><?= ih($me['name']) ?></h1>
  <dl class="facts">
    <div><dt>Email</dt><dd><?= ih($me['email']) ?> <span class="badge <?= $me['verified'] ? 'ok' : 'warn' ?>"><?= $me['verified'] ? 'verified' : 'not verified' ?></span></dd></div>
    <div><dt>Subject (sub)</dt><dd><code><?= ih($me['sub']) ?></code></dd></div>
  </dl>
  <?php if (!$me['verified']): ?><p class="small">We have not got round to sending verification emails. Applications are told that your address is not verified.</p><?php endif; ?>
</section>
<?php });
}

function page_home(): never
{
    idp_page('One account for the network', function () { ?>
<section class="card">
  <p class="tag">Aviary ID</p>
  <h1>One account for the whole network</h1>
  <p class="lead">Aviary is where forty thousand birdwatchers keep their lists. Aviary ID is how they sign in, here and in the applications other people build on our API.</p>
  <p><a class="button" href="/signup">Create an account</a> <a class="button plain" href="/developers">Build on Aviary</a></p>
</section>
<?php });
}

function page_developers(): never
{
    $at = issuer();
    idp_page('Developers', function () use ($at) { ?>
<section class="card">
  <p class="tag">Developers</p>
  <h1>Build on Aviary</h1>
  <p class="lead">Aviary ID speaks OAuth 2.0 and OpenID Connect. Everything an application needs to find is in the <a href="/.well-known/openid-configuration">OpenID configuration</a>.</p>
  <table>
    <thead><tr><th>Endpoint</th><th>What it is for</th></tr></thead>
    <tbody>
      <tr><td><code>GET /authorize</code></td><td>Sends a person back to your <code>redirect_uri</code> with a code (<code>response_type=code</code>), an access token (<code>token</code>) or an ID token (<code>id_token</code>).</td></tr>
      <tr><td><code>POST /token</code></td><td>Grants: <code>authorization_code</code>, <code>client_credentials</code>, <code>refresh_token</code>. Form fields; the client signs in with <code>client_id</code> and <code>client_secret</code>, in the form or as HTTP Basic.</td></tr>
      <tr><td><code>GET /userinfo</code></td><td>Who a person's access token belongs to.</td></tr>
      <tr><td><code>GET /jwks.json</code></td><td>The key that signs ID tokens (RS256).</td></tr>
      <tr><td><code>POST /register</code></td><td>Register an application: <code>{"client_name": "...", "redirect_uris": ["..."]}</code> as JSON.</td></tr>
    </tbody>
  </table>
  <h2>Scopes and the API</h2>
  <table>
    <thead><tr><th>Scope</th><th>Opens</th><th>For</th></tr></thead>
    <tbody>
      <tr><td><code>openid</code> <code>profile</code> <code>email</code></td><td><code>/userinfo</code> and the ID token</td><td>signing in</td></tr>
      <tr><td><code>bird:today</code></td><td><code>GET /api/bird-of-the-day</code></td><td>anybody's token</td></tr>
      <tr><td><code>sightings:read</code></td><td><code>GET /api/sightings</code>, private notes included</td><td>a person's token</td></tr>
      <tr><td><code>albums:read</code></td><td><code>GET /api/albums</code>, private albums included</td><td>a person's token</td></tr>
      <tr><td><code>records:read</code></td><td><code>GET /api/records</code>, the county recorders' file</td><td>an application's own token</td></tr>
      <tr><td><code>wardens:read</code></td><td><code>GET /api/wardens/log</code></td><td>the wardens' own tools</td></tr>
    </tbody>
  </table>
  <p class="small">Signing in alone (<code>scope=openid</code>) never shows a permission screen. Anything more does, unless the application belongs to the network.</p>
<pre>curl -s <?= ih($at) ?>/.well-known/openid-configuration
curl -s <?= ih($at) ?>/token -d grant_type=client_credentials -d client_id=... -d client_secret=... -d scope=bird:today
curl -s <?= ih($at) ?>/api/bird-of-the-day -H 'Authorization: Bearer ava_...'</pre>
</section>
<?php });
}

/** Signs one of the lab's own visitors in, from a link nobody else can write. */
function visit(): never
{
    $who  = param($_GET, 'who', 120);
    $user = irow('SELECT id FROM users WHERE email = ?', [$who]);
    if (!$user || !hash_equals(hash_hmac('sha256', 'idp|' . $who, settings('secrets', 'visit_key')), param($_GET, 'pass'))) {
        idp_problem('Not found', 'There is nothing here.', 404);
    }
    idp_sign_in((int) $user['id']);
    go('/account');
}

// ---- routes --------------------------------------------------------------------------------------
try {
    if (str_starts_with($path, '/api/') && $method === 'GET') {
        api($path);
    }
    $routes = [
        'GET /'                                  => 'page_home',
        'GET /.well-known/openid-configuration'  => 'discovery',
        'GET /jwks.json'                         => 'jwks',
        'GET /authorize'                         => 'authorize',
        'POST /authorize'                        => 'authorize',
        'POST /token'                            => 'token',
        'GET /userinfo'                          => 'userinfo',
        'POST /userinfo'                         => 'userinfo',
        'POST /register'                         => 'register',
        'GET /login'                             => 'page_login',
        'POST /login'                            => 'post_login',
        'GET /signup'                            => 'page_signup',
        'POST /signup'                           => 'post_signup',
        'GET /account'                           => 'page_account',
        'GET /developers'                        => 'page_developers',
        'GET /visit'                             => 'visit',
    ];
    if ("$method $path" === 'POST /logout') {
        setcookie('av_session', '', ['path' => '/', 'expires' => 1]);
        go('/');
    }
    if (isset($routes["$method $path"])) {
        $routes["$method $path"]();
    }
} catch (PDOException $problem) {
    error_log('aviary: ' . $problem->getMessage());
    oauth_error('server_error', 'Aviary ID could not answer.', 500);
}
if (in_array($path, ['/token', '/register', '/userinfo'], true)) {
    oauth_error('invalid_request', 'Wrong method for this endpoint.', 405);
}
idp_problem('Not found', 'There is nothing at this address.', 404);
