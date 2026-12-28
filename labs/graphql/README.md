# GraphQL · Longwave

Longwave 104.2 is a community radio station. Its site, its tape archive and its studio each
have a GraphQL API, and nothing is written into the pages: every page asks an API for what
it shows.

| | |
|---|---|
| App | http://127.0.0.1:8400 |
| Exploit server | http://localhost:8401 |
| Stack | PHP 8.3, Apache, graphql-php 15, SQLite, headless Chromium |
| Flags | `FLAG{graphql_xxxxxxxx}`, eleven of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub graphql
```

Then open the hub at http://127.0.0.1:8000 and pick **GraphQL**.

## How it is played

- **Three APIs.** `/graphql` is the site's and describes itself. `/archive/graphql` refuses
  requests that mention `__schema`. `/studio/graphql` has introspection disabled in the
  engine.
- **Start from the client.** Every query the site sends is written out in `/assets/app.js`.
- **Sending a query.** A POST with `{"query": "..."}` as JSON; `/graphql` also takes
  `?query=...`. `/about` has examples and `/console` sends queries from the browser, with the
  cookies of that browser.
- **Accounts.** Join the listeners' club as often as you like. A signed-in client sends its
  cookie (`lw_session` for listeners, `lw_studio` for staff) or the token it was given as
  `Authorization: Bearer ...`.
- **One challenge needs somebody else's browser.** Dolores opens the pages you store on the
  exploit server, signed in to the club, in a real Chromium.
- Two challenges need one large request instead of thousands of small ones.

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | What the site never asks | 100 |
| 2 | Easy | More than the page shows | 100 |
| 3 | Easy | The hour that has not gone out | 100 |
| 4 | Medium | A closed schema | 200 |
| 5 | Medium | Did you mean | 200 |
| 6 | Medium | A role of your choosing | 200 |
| 7 | Medium | Two doors to the same card | 200 |
| 8 | Hard | Five tries a minute | 300 |
| 9 | Hard | Somebody else's password | 300 |
| 10 | Hard | A link for Dolores | 300 |
| 11 | Final | The transmitter key | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## Reset

```bash
docker compose restart graphql
```

A restart keeps the flags and gives you the station's records as they were on the first day:
the listeners who joined are gone, and every password is the original one again.

## How it is built

- One PHP application (`app/`). `app/lib/api-public.php`, `api-archive.php` and
  `api-studio.php` each hold a schema, written in GraphQL's own language, and the functions
  that resolve its fields. The pages are frames that `assets/app.js` fills in.
- The engine is [webonyx/graphql-php](https://github.com/webonyx/graphql-php) (MIT), fetched
  at build time. It behaves like the reference implementation, suggestions included.
- The records are in SQLite, rebuilt by `docker/seed.php` on every start. The PIN of the
  studio door is derived from the flags: different in every container, the same after a
  restart.
- The door's limit and the reset code's limit both count requests, in the database.
- `tests/solve.py` solves all eleven, with the lab's own browser for the tenth, and checks
  that what is guarded stays shut for a visitor.
