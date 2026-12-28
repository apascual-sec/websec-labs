# Cross-site scripting · Staplebound

Staplebound is a swap board for zines: a shelf, letters to the makers, a notice board, member
profiles, a support desk, a back room for staff and a console for the admin. Other people use it
while you do. They are real browsers running inside the lab, and they open what you send them.

| | |
|---|---|
| Site | http://127.0.0.1:8120 |
| Exploit server | http://localhost:8121 |
| Stack | PHP 8.3, Apache, SQLite, headless Chromium |
| Flags | `FLAG{xss_xxxxxxxx}`, twelve of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub xss
```

Then open the hub at http://127.0.0.1:8000 and pick **Cross-site scripting**.

## How it is played

Every member has a **collection code** on the account page that nobody else should see. Each
challenge is one person and one page: get a script of yours to run in their browser and come back
with what only they can read. An alert box in your own browser solves nothing.

- **The victims.** Volunteers open the pages you report (footer, *Report this page*), makers read
  their letters, staff read the support inbox, the admin reviews requests. Each visit is a fresh
  headless Chromium, signed in as that person. Visits take a few seconds and run one at a time.
- **The exploit server.** `http://localhost:8121` is your own web server. Store pages on it, send
  one particular victim to them and read the log of every request it receives. Any address on it
  answers `200` and is logged, so `http://localhost:8121/x?c=...` works as a drop box at once.
- **Two host names on purpose.** The site is `127.0.0.1` and your server is `localhost`: for a
  browser they are different sites, so cookies set by one never reach the other. Use the addresses
  exactly as written.

You can also catch requests with your own listener. From inside the lab your machine is
`host.docker.internal` (Docker Desktop and OrbStack), for example `http://host.docker.internal:9000/`.

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | Search | 100 |
| 2 | Easy | Letters to the maker | 100 |
| 3 | Easy | Shelf filter | 100 |
| 4 | Medium | Fair badge maker | 200 |
| 5 | Medium | Swap meets | 200 |
| 6 | Medium | Website link | 200 |
| 7 | Medium | Zine description | 200 |
| 8 | Hard | The board | 300 |
| 9 | Hard | Zine cover | 300 |
| 10 | Hard | Support inbox | 300 |
| 11 | Hard | Shelf widget | 300 |
| 12 | Final | The console | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One container: the site, the exploit server and the victim's browser. The container listens on
  the same ports it publishes, so an address means the same thing in your browser and in theirs.
- Every challenge has its own victim, and a victim only ever holds their own secret. A script
  that runs in one person's browser cannot reach another challenge's flag.
- Members' sessions are in a cookie that scripts can read. The back room and the console use
  HttpOnly cookies, and two pages carry a Content-Security-Policy. That is part of the lab.
- `kit/victim/` (the browser) and `kit/exploit-server/` are shared with the other client-side labs.
- `reference/reference.md` is the source of the cheat sheet; `tools/build-reference.py xss` builds it.
- `tests/solve.py` solves all twelve the intended way through the exploit server.

From the repository root, this solves them and submits the flags to the hub:

```bash
python3 tests/run.py xss
```

## Reset

A restart keeps the flags and gives you a clean site and an empty exploit server:

```bash
docker compose restart xss
```

To throw everything away, flags and progress included:

```bash
docker compose down -v
```
