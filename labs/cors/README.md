# CORS misconfiguration · Pigeonpost

Pigeonpost is a transactional email API with a dashboard: keys, usage, billing, sending domains,
teams and exports. The dashboard gets everything from an API that uses the session cookie, and
every part of that API has its own answer to the question "which other sites may read this?".

| | |
|---|---|
| Dashboard and API | http://127.0.0.1:8140 |
| Exploit server | http://localhost:8141 |
| Status page | http://127.0.0.1:8142 |
| Stack | PHP 8.3, Apache, SQLite, headless Chromium |
| Flags | `FLAG{cors_xxxxxxxx}`, eight of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub cors
```

Then open the hub at http://127.0.0.1:8000 and pick **CORS misconfiguration**.

## How it is played

Create an account and read the API reference at `/docs`. Start every endpoint the same way:

```bash
curl -s -i http://127.0.0.1:8140/api/v1/account -H 'Origin: https://example.com' | grep -i '^access-control'
```

Once you know the rule, write a page that uses it, store it on the exploit server and send the
customer of that challenge to it. Their browser (Chromium, signed in to Pigeonpost, third-party
cookies allowed as in Chrome) opens your page and leaves a few seconds later. Have the page post
what it reads back to the exploit server, for example to `http://localhost:8141/x`, and look at
the log.

- **Origins you control.** The exploit server answers on `localhost` and on any name ending in
  `.localhost`, on port 8141. It never answers on `127.0.0.1`, which is the target's host.
- **A service you cannot reach.** The delivery agent of one challenge listens on port 8149 inside
  the lab and is not published. That is the point of that challenge.
- **Your own browser.** To try a page on yourself use Chrome, Edge or Brave. Browsers that block
  third-party cookies will show you the login page where the customers' browser shows data.

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | Account API | 100 |
| 2 | Easy | Usage counter | 100 |
| 3 | Medium | Billing | 200 |
| 4 | Medium | Domains (API v2) | 200 |
| 5 | Medium | Delivery agent | 200 |
| 6 | Hard | Team members | 300 |
| 7 | Hard | Subscriber export | 300 |
| 8 | Final | Admin API | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One container: dashboard and API, exploit server, status page, delivery agent and the
  customers' browser. The published ports are the same inside and outside.
- Each customer can only be reached through the endpoint their challenge is about
  (`api_member()` in `app/lib/bootstrap.php`): an easy endpoint cannot be used to read a hard key.
- The CORS policies are five small functions in `app/lib/bootstrap.php`, one per mistake.
- `tests/solve.py` solves all eight through the exploit server and checks the isolation.

From the repository root, this solves them and submits the flags to the hub:

```bash
python3 tests/run.py cors
```

## Reset

A restart keeps the flags and gives you a clean app and an empty exploit server:

```bash
docker compose restart cors
```

To throw everything away, flags and progress included:

```bash
docker compose down -v
```
