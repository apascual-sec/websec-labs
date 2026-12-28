<?php
/**
 * The pages. Each one is a frame: what goes in it is fetched by assets/app.js from the
 * GraphQL APIs, with the queries written out in that file.
 */
declare(strict_types=1);

function page_home(): never
{
    page('On air', 'home', function () { ?>
<section class="hero">
  <p class="eyebrow"><span class="live"></span> On air now</p>
  <h1 id="onair-title">Tuning in…</h1>
  <p class="lead" id="onair-meta"></p>
</section>
<section>
  <h2>The shows</h2>
  <div class="grid" id="shows"></div>
</section>
<?php });
}

function page_show(): never
{
    page('Show', 'show', function () { ?>
<section class="panel">
  <p class="eyebrow" id="show-slot">Show</p>
  <h1 id="show-title">…</h1>
  <p class="lead" id="show-blurb"></p>
  <p id="show-presenter"></p>
  <h2>Episodes</h2>
  <ul class="list" id="show-episodes"></ul>
</section>
<?php });
}

function page_episode(): never
{
    page('Episode', 'episode', function () { ?>
<section class="panel narrow">
  <p class="eyebrow" id="episode-number">Episode</p>
  <h1 id="episode-title">…</h1>
  <p class="lead" id="episode-aired"></p>
  <p id="episode-notes"></p>
  <p id="episode-show"></p>
</section>
<?php });
}

function page_presenters(): never
{
    page('Presenters', 'presenters', function () { ?>
<section>
  <p class="eyebrow">Behind the microphone</p>
  <h1>Presenters</h1>
  <div class="grid" id="presenters"></div>
</section>
<?php });
}

function page_club(): never
{
    page('Listeners\' club', 'club', function () { ?>
<section class="panel" id="club-guest" hidden>
  <p class="eyebrow">Listeners' club</p>
  <h1>Join the club</h1>
  <p class="lead">Members send dedications, get the newsletter and hear about outside broadcasts first.</p>
  <div class="two">
    <form id="register" class="stack">
      <h2>New here</h2>
      <label>Username <input name="username" autocomplete="off" required pattern="[a-z0-9_]{3,20}"></label>
      <label>Password <input name="password" type="password" minlength="8" required></label>
      <button>Join</button>
    </form>
    <form id="login" class="stack">
      <h2>Already a member</h2>
      <label>Username <input name="username" autocomplete="off" required></label>
      <label>Password <input name="password" type="password" required></label>
      <button>Sign in</button>
    </form>
  </div>
  <p class="problem" id="club-problem" hidden></p>
</section>
<section class="panel" id="club-member" hidden>
  <p class="eyebrow">Listeners' club</p>
  <h1 id="card-name">…</h1>
  <dl class="card" id="card"></dl>
  <div class="two">
    <div>
      <h2>Inbox</h2>
      <ul class="list" id="inbox"></ul>
    </div>
    <div>
      <h2>Your account</h2>
      <form id="email" class="stack">
        <label>Email address <input name="email" type="email" required></label>
        <button>Change email</button>
      </form>
      <form id="password" class="stack">
        <label>New password <input name="password" type="password" minlength="8" required></label>
        <button>Change password</button>
      </form>
      <p id="producer" hidden><button type="button" id="running-order">Tomorrow's running order</button></p>
      <p><button type="button" class="quiet" id="logout">Sign out</button></p>
      <p class="problem" id="member-problem" hidden></p>
      <p class="done" id="member-done" hidden></p>
    </div>
  </div>
</section>
<section>
  <h2>The dedications wall</h2>
  <form id="dedicate" class="row" hidden>
    <label>Show <select name="show"></select></label>
    <label class="wide">Your dedication <input name="message" maxlength="240" required></label>
    <button>Send</button>
  </form>
  <ul class="wall" id="wall"></ul>
</section>
<?php });
}

/** Signs one of the lab's own visitors in, from a link nobody else can write. */
function page_club_visit(): never
{
    $who  = is_string($_GET['who'] ?? null) ? $_GET['who'] : '';
    $pass = is_string($_GET['pass'] ?? null) ? $_GET['pass'] : '';
    $listener = row('SELECT id FROM listeners WHERE username = ?', [$who]);
    if (!$listener || !hash_equals(hash_hmac('sha256', $who, app('secrets', 'visit_key')), $pass)) {
        not_found();
    }
    session_open('listener', (int) $listener['id']);
    redirect('/club');
}

function page_archive(): never
{
    page('Archive', 'archive', function () { ?>
<section class="panel">
  <p class="eyebrow">The tape archive</p>
  <h1>Twenty-five years on reels</h1>
  <p class="lead">Outside broadcasts, harbour concerts and every election night since 1998. Pick a year.</p>
  <p class="chips" id="years"></p>
  <table>
    <thead><tr><th>Reel</th><th>Recording</th><th>Minutes</th></tr></thead>
    <tbody id="recordings"></tbody>
  </table>
  <p class="small">The archive has an API of its own, <code>/archive/graphql</code>. Its schema is not published.</p>
</section>
<?php });
}

function page_studio(): never
{
    page('Studio', 'studio', function () { ?>
<section class="panel">
  <p class="eyebrow">Staff only · <span id="station">Longwave</span></p>
  <h1>The studio</h1>
  <p class="lead" id="studio-onair"></p>
  <div class="two">
    <div>
      <h2>This week's rota</h2>
      <table>
        <thead><tr><th>Day</th><th>Time</th><th>Show</th><th>Desk</th></tr></thead>
        <tbody id="rota"></tbody>
      </table>
      <p class="small">Station manager: Ines Calder (<code>ines</code>). Engineer: Tomas Reyes (<code>tomas</code>).</p>
    </div>
    <div>
      <div id="studio-guest" hidden>
        <h2>Staff sign-in</h2>
        <form id="studio-login" class="stack">
          <label>Username <input name="username" autocomplete="off" required></label>
          <label>Password <input name="password" type="password" required></label>
          <button>Sign in</button>
        </form>
      </div>
      <div id="studio-member" hidden>
        <h2 id="studio-name">…</h2>
        <p><button type="button" id="transmitter">Transmitter key</button> <button type="button" class="quiet" id="studio-logout">Sign out</button></p>
      </div>
      <h2>Studio door</h2>
      <form id="door" class="row">
        <label>PIN <input name="pin" inputmode="numeric" pattern="\d{4}" maxlength="4" autocomplete="off" required></label>
        <button>Open</button>
      </form>
      <p class="small">Four digits. The keypad allows five tries a minute.</p>
      <p class="problem" id="studio-problem" hidden></p>
      <p class="done" id="studio-done" hidden></p>
    </div>
  </div>
  <p class="small">The studio talks to <code>/studio/graphql</code>. Introspection is disabled there.</p>
</section>
<?php });
}

function page_console(): never
{
    page('API console', 'console', function () { ?>
<section class="panel">
  <p class="eyebrow">For the curious</p>
  <h1>API console</h1>
  <p class="lead">Type a query, pick an API and run it. The console sends what any other client would send, with the cookies of this browser.</p>
  <form id="console" class="stack">
    <label>API
      <select name="api">
        <option value="/graphql">/graphql · the site</option>
        <option value="/archive/graphql">/archive/graphql · the archive</option>
        <option value="/studio/graphql">/studio/graphql · the studio</option>
      </select>
    </label>
    <label>Query <textarea name="query" rows="7" spellcheck="false">{ shows { id title slot presenter { name } } }</textarea></label>
    <label>Variables (JSON, optional) <textarea name="variables" rows="2" spellcheck="false"></textarea></label>
    <button>Run</button>
  </form>
  <pre class="out" id="console-out" hidden></pre>
</section>
<?php });
}

function page_about(): never
{
    page('About the API', 'none', function () { ?>
<section class="panel">
  <p class="eyebrow">For the curious</p>
  <h1>About the API</h1>
  <p class="lead">Nothing on this site is written into its pages. Every page fetches what it shows from a GraphQL API, and the queries it sends are in <a href="/assets/app.js"><code>/assets/app.js</code></a>.</p>
  <table>
    <thead><tr><th>API</th><th>For</th><th>Its schema</th></tr></thead>
    <tbody>
      <tr><td><code>/graphql</code></td><td>the site and the listeners' club</td><td>open: introspection answers</td></tr>
      <tr><td><code>/archive/graphql</code></td><td>the tape archive</td><td>requests that mention <code>__schema</code> are refused</td></tr>
      <tr><td><code>/studio/graphql</code></td><td>staff</td><td>introspection is disabled in the engine</td></tr>
    </tbody>
  </table>
  <h2>Sending a query</h2>
  <p>A request is a POST with a JSON body: <code>{"query": "...", "variables": {...}}</code>. A list of such objects is answered with a list. <code>/graphql</code> also takes a query in the address, <code>?query=...</code>. A signed-in client sends its cookie, or the token it was given as <code>Authorization: Bearer ...</code>.</p>
<pre class="out">curl -s http://127.0.0.1:8400/graphql -H 'Content-Type: application/json' -d '{"query": "{ shows { id title } }"}'
curl -s -G http://127.0.0.1:8400/graphql --data-urlencode 'query={ onAir { title } }'
curl -s http://127.0.0.1:8400/studio/graphql -H 'Content-Type: application/json' -d '{"query": "{ station { name frequency } }"}'</pre>
  <p>The <a href="/console">console</a> does the same from the browser.</p>
</section>
<?php });
}
