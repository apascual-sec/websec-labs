# websec-labs

Web security labs you run on your own machine. Each lab is **one complete application** with one
class of vulnerability hidden in ordinary features, from a first easy win to a final chain. A hub
keeps your progress, checks your flags and, if you want them, gives hints.

> ⚠️ **Everything here is vulnerable on purpose. It only listens on loopback: keep it that way and
> never expose any of it to a network.**

| | |
|---|---|
| ![The hub: one row per lab, with its port, levels and progress](docs/screenshots/hub.jpg) | ![A lab page in guided mode: objective, hints and flag box for each challenge](docs/screenshots/hub-lab.jpg) |
| ![Thockwell, the keyboard shop of the SQL injection lab](docs/screenshots/sql-injection.jpg) | ![Staplebound, the zine swap board of the XSS lab](docs/screenshots/xss.jpg) |
| ![Tenner, the house kitty of the CSRF lab](docs/screenshots/csrf.jpg) | ![Pigeonpost, the email API of the CORS lab](docs/screenshots/cors.jpg) |
| ![Nightshift, the on-call toolbox of the command injection lab](docs/screenshots/command-injection.jpg) | ![Cairn, the mountain club of the file inclusion lab](docs/screenshots/file-inclusion.jpg) |
| ![Stopbath, the film lab of the file upload lab](docs/screenshots/file-upload.jpg) | ![Slipway, the marina of the information disclosure lab](docs/screenshots/info-disclosure.jpg) |
| ![The Cloakroom, the ticket office of the deserialization lab](docs/screenshots/deserialization.jpg) | ![Close Enough, the quiz machine of the type juggling lab: every round shows its code](docs/screenshots/type-juggling.jpg) |

## Labs

| Lab | The application | Challenges | Address |
|-----|-----------------|:----------:|---------|
| [SQL injection](labs/sql-injection) | **Thockwell**, an online keyboard shop. Login bypass, UNION, error-based, blind, `ORDER BY`, `INSERT`, filter bypass, second-order, headers, PostgreSQL and a shell at the end. | 12 | http://127.0.0.1:8110 |
| [Cross-site scripting](labs/xss) | **Staplebound**, a swap board for zines. Reflected, stored and DOM XSS, every HTML context, filters, uploads, blind XSS, postMessage and two Content-Security-Policy bypasses. | 12 | http://127.0.0.1:8120 |
| [Cross-site request forgery](labs/csrf) | **Tenner**, a kitty for shared houses. Missing and broken tokens, Referer checks, JSON, login CSRF, a leaked token and the three SameSite modes. | 11 | http://127.0.0.1:8130 |
| [CORS misconfiguration](labs/cors) | **Pigeonpost**, a transactional email API. Reflected and `null` origins, bad matching, wildcards on internal services, JSONP, preflights and a trusted origin with a bug. | 8 | http://127.0.0.1:8140 |
| [Server-side request forgery](labs/ssrf) | **Dogear**, a shelf for links to read later. Every feature fetches an address: previews, imports, feeds, webhooks. Filters to get round, redirects, `gopher://`, a Redis and the cloud metadata service. | 9 | http://127.0.0.1:8150 |
| [XML external entities](labs/xxe) | **Paperjam**, the back office of a print shop. In-band, `php://filter`, XInclude, SVG, XLSX, XML where JSON was expected, blind with an external DTD and blind with no network. | 9 | http://127.0.0.1:8160 |
| [Insecure direct object references](labs/idor) | **Pawprint**, the client portal of a veterinary clinic. Numbers, file names, hashes, a cookie, a print view, a write, parameter pollution, a random identifier that leaks and a second-order reference. | 10 | http://127.0.0.1:8170 |
| [Access control](labs/access-control) | **Callsheet**, the crew portal of a theatre, behind a gateway. Unlinked pages, a role in a cookie, mass assignment, verbs, `X-Forwarded-For`, `X-Original-URL`, a multi-step process and a header only the proxy may set. | 10 | http://127.0.0.1:8180 |
| [JSON Web Tokens](labs/jwt) | **Gatefold**, a record club with ten rooms. Unverified signatures, `alg: none`, a weak secret, `kid` as a path and as a query, RS256 checked as HS256, `jwk`, `jku` and a token that is valid in the wrong place. | 10 | http://127.0.0.1:8190 |
| [Server-side template injection](labs/ssti) | **Confetti**, a card studio. Six real engines in four languages (Jinja2, Mako, Tornado, Twig, Nunjucks, ERB), a block list, a blind renderer and a sandbox. | 10 | http://127.0.0.1:8200 |
| [Authentication and sessions](labs/authentication) | **The Ferryman**, the back office of a hotel. Default credentials, user enumeration by message and by time, a lock-out, two second factors, a forgeable cookie and three broken password resets. | 10 | http://127.0.0.1:8220 |
| [Business logic and race conditions](labs/business-logic) | **Saturday Market**, ten stalls with ten tokens at each. A price in a hidden field, negative quantities, coupon stacking, rounding, gift cards, a skipped step, a forged payment notice, two races and a stamp card. | 10 | http://127.0.0.1:8230 |
| [Command injection](labs/command-injection) | **Nightshift**, an on-call toolbox. In-band, inside quotes, past a validation, blind by exit status, by a file and out of band, two filters, argument injection with no shell, a hidden parameter and a 32-character label printer. | 11 | http://127.0.0.1:8240 |
| [File inclusion and path traversal](labs/file-inclusion) | **Cairn**, a mountain club's website. Traversal, four filters, PHP source through `php://filter`, and six ways from a file to a shell: the access log, the session, an uploaded picture, `data:` and `php://input`, a remote include and an archive read with `phar://`. | 12 | http://127.0.0.1:8260 |
| [File upload](labs/file-upload) | **Stopbath**, a film lab's drop-off site. Checks in the browser, by Content-Type, by banned extensions, by a pattern that is not anchored, by the first bytes and by a filter that runs once; then a path in the name, a race with the scanner, zip slip, XXE in an SVG and a file name that ends up in a command. | 11 | http://127.0.0.1:8280 |
| [Information disclosure](labs/info-disclosure) | **Slipway**, a small marina's website. A comment in the HTML, a folder that lists itself, a key in a script, a source map, a backup of the configuration, a debug page, a debug header, a deployed `.git`, an API that sends too much, and a door that opens with three leaks put together. | 10 | http://127.0.0.1:8300 |
| [Insecure deserialization](labs/deserialization) | **The Cloakroom**, a theatre cloakroom that runs on tickets. Changing the data and its type, a reference, `__toString`, `__destruct` and `__wakeup`, a chain across two classes, a signature with the sample key, and a filter that runs after `serialize()`: first to flip a flag, then to smuggle an object. | 10 | http://127.0.0.1:8320 |
| [PHP type juggling](labs/type-juggling) | **Close Enough**, a quiz machine that marks generously. A boolean in JSON, a code that was never sent, magic hashes, a number spelled another way, a regular expression and a newline, `extract()`, bcrypt's 72 bytes, a real MD5 collision and a signature compared with `==`. | 9 | http://127.0.0.1:8340 |
| [Open redirect](labs/open-redirect) | **Usher**, one sign-in for the sites of a small theatre. Eight doors that hand a signed-in visitor on with a ticket: no check, a slash, a backslash, a mention of the site, its address as a prefix, a tab, two URL parsers that disagree, and a chain of two redirects. | 8 | http://127.0.0.1:8360 |
| [NoSQL injection](labs/nosql-injection) | **Sawhorse**, the members' site of a tool library, on MongoDB. Operators in the address, in a form and in JSON, a guard that only reads text, a query glued together as JSON, a reset token read with `$regex`, update operators, errors that quote data, a pipeline that reads the collection next door, `$where` with and without anything to see, and a final that needs a field nobody mentioned. | 12 | http://127.0.0.1:8380 |
| [GraphQL](labs/graphql) | **Longwave**, a community radio station whose site, archive and studio each have a GraphQL API. Introspection, fields no page asks for, an unpublished episode, a schema closed by a text filter and one closed properly, a role in an input object, two doors to the same object, aliases against a rate limit, another listener's password, a mutation that arrives in a link, and a chain to the transmitter key. | 11 | http://127.0.0.1:8400 |
| [OAuth and OpenID Connect](labs/oauth) | **Fieldbook**, ten small apps that sign in with the same identity server, Aviary ID. A client secret in a script, a token sent to any address, an email taken on trust, a `redirect_uri` compared as a prefix, an address nobody verified, a scope that grows on refresh, a link without `state`, an open redirect on the client, an identity server chosen by the visitor, and an ID token made for somebody else. | 10 | http://127.0.0.1:8420 |
| [Host header attacks](labs/host-header) | **Gantry**, a small hosting company's server: fifty sites behind one address and a proxy or three in front. A hidden virtual host, a control room that trusts `Host`, reset links written with `Host`, `X-Forwarded-Host` and `Forwarded`, a tenant chosen by `Host`, a health check that calls whatever name it is given, an edge that connects to it, a port that carries markup, a name that ends up in a query, and an intranet behind three small trusts. | 11 | http://127.0.0.1:8500 |
| [Clickjacking](labs/clickjacking) | **Quorum**, the members' site of a residents' association, and committee members who press what a page tells them to. An invisible frame, a header browsers ignore, a field filled from the address, a page that empties itself when framed, a confirmation in another place, a mobile version without headers, a visitor who clicks anywhere, an office only its own site may frame, a click that ends in script, and a double click with no frame at all. | 10 | http://127.0.0.1:8480 |
| [WebSockets](labs/websockets) | **Paddle**, live bidding for a small auction house: the saleroom is one open line of JSON messages. A message type no page sends, a room behind a sign-in the line never asks for, an invoice by its number, a role the client announces, a search that never met the web filter, a question the clerk's page writes as HTML, cross-site WebSocket hijacking, an Origin check that lets `null` in, a PIN lock tied to a header, and a till behind a cookie, an origin and a ticket. | 10 | http://127.0.0.1:8440 |
| [Prototype pollution](labs/prototype-pollution) | **Heirloom**, a seed bank in ten rooms, each a small Node program with a JavaScript world of its own. A `__proto__` field on one card, a merge that walks into the prototype, a key every object answers to, a fix that forgot `constructor`, a dotted setting that names a file, a booking that sends the depot's token away, two pages polluted from their own address, `NODE_OPTIONS` inherited by a child process, and a word filter in front of EJS 3.1.6. | 10 | http://127.0.0.1:8460 |
| [Web cache poisoning and deception](labs/cache-poisoning) | **Late Edition**, a small-town weekly behind a real nginx cache. A staff page kept for whoever asks, `X-Forwarded-Host` moving a script, a cookie written into a script, tracking parameters left out of the key, a kept error, a kept redirect, `Vary: User-Agent`, a callback sent twice, a 404 keyed by its tidy path, cache deception by ending, by an encoded traversal into a cached folder, and against an API that takes its token in a header. | 12 | http://127.0.0.1:8520 |
| [HTTP request smuggling](labs/request-smuggling) | **Poste Restante**, a village post office's website: a hand-written counter in front of six departments and a real nginx in front of three more. A connection checked only once, a header spelled with underscores, CL.TE, TE.CL, a `Transfer-Encoding` only one side understands, a body the archive never reads (CL.0), an upgrade to HTTP/2 that nginx waves through (h2c), a header the counter adds under a name nobody knows, another customer's request pinned on a notice board, a script delivered in a header, and a second request written inside an address. | 11 | http://127.0.0.1:8540 |

The hub is at **http://127.0.0.1:8000**.

## Quick start

You need Docker with Compose v2.

```bash
git clone https://github.com/apascual-sec/websec-labs.git
cd websec-labs
docker compose up -d --build
```

That builds and starts the hub and every lab. The first build downloads the base images and
builds one image per lab: give it a few minutes. After that everything starts in seconds.

Open http://127.0.0.1:8000 and pick a lab. To start only one:

```bash
docker compose up -d --build hub xss
```

Stop everything with `docker compose down`. Add `-v` to also forget your progress.

## How a lab works

- **One application, many levels.** A lab is a product that could exist: a shop, a community
  site, a bills app, an API. Its challenges are spread over normal features and grouped in three
  tiers (easy, medium, hard) plus a final one that chains several ideas.
- **Two ways to play.** *Guided* shows, for each challenge, the objective, where to look and
  three hints that nudge without giving the answer. *Black box* shows only the addresses and how
  many flags there are. Switch at any time from the lab's page in the hub.
- **Flags.** `FLAG{<lab>_<8 hex digits>}`, different in every container, so they cannot be copied
  from anywhere. Paste a flag into the hub: it knows which challenge it belongs to. The technique
  behind a challenge is shown once you have solved it.
- **Isolation.** Every challenge guards its own flag. Solving an easy one never hands you a hard
  one: separate database accounts in the SQL injection lab, separate victims in the client-side
  labs, separate system users where you get to run code, separate keys in the JWT lab.
- **Other people.** The XSS, CSRF, CORS and open redirect labs need somebody else's browser. They have one: a
  headless Chromium inside the lab that opens what you send it, signed in as the victim of that
  challenge. They also come with an **exploit server**, a web server of your own on another site,
  where you host pages and read a log of every request that arrives. Several server-side labs
  use the exploit server too, for anything blind or out of band.
- **Reference.** Each lab has a payload-first cheat sheet, linked from the hub, and a
  `SOLUTIONS.md` with the intended path. Spoilers, so try first. The commands in the solutions
  paste as they are into bash and zsh. The cheat sheets put a `# note` after some commands, and
  an interactive zsh only treats that as a comment after `setopt interactivecomments`.

![The exploit server: stored pages, who to send, and the log of requests received](docs/screenshots/exploit-server.jpg)

## Ports

Everything is published on `127.0.0.1` only.

| Port | What |
|------|------|
| 8000 | Hub |
| 8110, 8111 | SQL injection: shop and trade portal |
| 8120, 8121 | XSS: site and exploit server |
| 8130, 8131 | CSRF: app and exploit server |
| 8140, 8141, 8142 | CORS: dashboard and API, exploit server, status page |
| 8150, 8151 | SSRF: app and exploit server |
| 8160, 8161 | XXE: app and exploit server |
| 8170 | IDOR |
| 8180 | Access control |
| 8190, 8191 | JWT: app and exploit server |
| 8200, 8201 | SSTI: app and exploit server |
| 8220, 8221 | Authentication: app and exploit server |
| 8230 | Business logic |
| 8240, 8241 | Command injection: app and exploit server |
| 8260, 8261 | File inclusion: app and exploit server |
| 8280 | File upload |
| 8300 | Information disclosure |
| 8320 | Insecure deserialization |
| 8340 | PHP type juggling |
| 8360, 8361 | Open redirect: app and exploit server |
| 8380 | NoSQL injection |
| 8400, 8401 | GraphQL: app and exploit server |
| 8420, 8421, 8422 | OAuth: app, exploit server and identity server |
| 8440, 8441 | WebSockets: app (pages and sockets) and exploit server |
| 8460, 8461 | Prototype pollution: app and exploit server |
| 8480, 8481, 8482 | Clickjacking: app, exploit server and suggestion box |
| 8500, 8501, 8502 | Host header: web server, exploit server and edge |
| 8520, 8521, 8522 | Web cache: the paper behind its cache, exploit server and the Reader |
| 8540, 8541, 8542 | Request smuggling: the old counter, exploit server and the new counter (nginx) |

In the client-side labs the application is `127.0.0.1` and the exploit server is `localhost`.
That is deliberate: for a browser they are two different sites, exactly like two domains. Use the
addresses as written.

## Checking that everything works

Every lab has a solver that plays it the intended way over HTTP. The runner solves the labs
and submits the flags to the hub. All of them take under five minutes:

```bash
python3 tests/run.py
```

Or only the ones you name:

```bash
python3 tests/run.py xss csrf
```

It needs Python 3 and nothing else. It marks the challenges as solved in the hub, so run
`docker compose down -v && docker compose up -d` afterwards if you want a clean slate.

## Pinning a flag

For a demo or a shared session, set `F_<CHALLENGE>` on the lab's service in `docker-compose.yml`
(challenge id in capitals, dashes as underscores), for example `F_STAFF_SIGNIN: "FLAG{sqli_00000000}"`.

## Layout

```
websec-labs/
├── docker-compose.yml        the hub and every lab
├── hub/                      the portal: progress, modes, flag checking
├── kit/                      shared by the labs
│   ├── lab-init.sh             flags and the registry the hub reads
│   ├── client-init.sh          web server set-up: the app, the exploit server, the victim
│   ├── victim/                 the victim's browser (headless Chromium, driven over DevTools)
│   └── exploit-server/         the attacker's web server
├── labs/
│   ├── sql-injection/        lab.json, Dockerfile, app/, db/, reference/, tests/solve.py
│   ├── xss/  csrf/  cors/  open-redirect/  graphql/  oauth/  clickjacking/  websockets/  prototype-pollution/  cache-poisoning/  request-smuggling/    with a victim's browser
│   ├── ssrf/  xxe/  ssti/  nosql-injection/  host-header/    server-side: with services of their own inside the lab
│   ├── command-injection/  file-inclusion/  file-upload/  deserialization/    one program and one system user per challenge
│   └── idor/  access-control/  jwt/  authentication/  business-logic/  info-disclosure/  type-juggling/
├── tests/                    run.py and the small HTTP client the solvers share
└── tools/build-reference.py  builds a lab's reference page from Markdown
```

A lab describes itself in `lab.json` (title, addresses, challenges, hints). The hub reads those
files and needs nothing else to list a new lab.

## Roadmap

One lab per common web vulnerability, same format every time. Every lab on the list is built: twenty-eight labs and 289 challenges.

## Authors

Aleix Pascual and Álvaro Berná.

## License and disclaimer

Released under the [MIT License](LICENSE). Fonts bundled with the labs are under the SIL Open Font
License; each lab keeps the licence text next to the font files.

For self-study and authorised testing only. The code is deliberately insecure: do not reuse it in
anything real, and do not point these techniques at systems you do not have permission to test.
