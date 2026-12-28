# OAuth and OpenID Connect · Fieldbook

Fieldbook is a family of ten small apps for birdwatchers. Bar one, none of them has passwords
of its own: they send people to Aviary ID, the identity server of a larger network, and trust
what comes back. Each app has its own client at Aviary ID and gets a different step wrong.

| | |
|---|---|
| App | http://127.0.0.1:8420 |
| Identity server | http://127.0.0.1:8422 |
| Exploit server | http://localhost:8421 |
| Stack | PHP 8.3, Apache, SQLite, headless Chromium |
| Flags | `FLAG{oauth_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub oauth
```

Then open the hub at http://127.0.0.1:8000 and pick **OAuth and OpenID Connect**.

## How it is played

- **Two sites and yours.** Fieldbook is the client, Aviary ID is the identity server and the
  API behind it, and the exploit server is a site of your own.
- **Read what the server offers.** `http://127.0.0.1:8422/.well-known/openid-configuration`
  and `/developers` list the endpoints, the scopes and the API. Fieldbook's `/about` lists
  the client of every app and what comes back to it.
- **Make accounts.** Aviary IDs and Connect accounts are free.
- **Five people follow links.** Mirela, Bram, Ilse and Sunniva are signed in to Aviary ID,
  Ragnar to his Connect account. Store a page on the exploit server, send one of them to it,
  and they open it in a real browser. They never type and never press a button, so a
  permission screen stops them.
- What comes back after a `#` reaches no server. A page of yours has to pass it on:
  `<script>if (location.hash) fetch('/caught?' + location.hash.slice(1))</script>`

## Challenges

| # | Tier | Challenge | App | Points |
|---|------|-----------|-----|:------:|
| 1 | Easy | The kiosk's own token | Kiosk | 100 |
| 2 | Easy | A token sent to the wrong address | Lite | 100 |
| 3 | Easy | Whoever you say you are | Pocket | 100 |
| 4 | Medium | Bram's code | Notebook | 200 |
| 5 | Medium | An address nobody checked | Club | 200 |
| 6 | Medium | More than you agreed to | Sync | 200 |
| 7 | Medium | Linked to the wrong person | Connect | 200 |
| 8 | Hard | Only our own site | Gallery | 300 |
| 9 | Hard | A server of your own | Partners | 300 |
| 10 | Final | The wardens' list | Wardens | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## Reset

```bash
docker compose restart oauth
```

A restart keeps the flags and puts both sites back as they were: the accounts you made are
gone, and so are the applications you registered.

## How it is built

- `app/` is Fieldbook: a router, the ten apps in `app/lib/areas.php` and the scripts of the
  ones that run in the browser. `services/idp/` is Aviary ID: the authorization, token,
  userinfo and registration endpoints, the API and a few pages, in one file.
- The three sites are three virtual hosts of the same web server. Fieldbook calls Aviary ID
  from the server as well as sending browsers to it, so Aviary ID has the same address inside
  the container and outside.
- Each client at Aviary ID says how its `redirect_uri` is compared (exactly, as a prefix or
  not at all), which grants and scopes it may use, and whether a code is tied to the address
  it was issued for. The mistakes are in those rows and in Fieldbook's callbacks.
- ID tokens are signed with an RSA key made at start-up. Client secrets and the accounts'
  subjects are derived from the flags: different in every container, the same after a restart.
- `tests/solve.py` solves all ten, five of them through the lab's own browser, and checks
  that the mistake of one app does not open another.
