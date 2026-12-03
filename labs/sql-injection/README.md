# SQL Injection — Reference & Range

A local, intentionally vulnerable SQL injection range: a single-page **reference** plus **nine themed
shops**, each hiding one SQL injection in an ordinary feature. The technique and the engine are **not
labelled** — probe the parameter, fingerprint the backend, and dump the flag. Three database engines
are in play: **MySQL, PostgreSQL and SQLite**.

> ⚠️ **Intentionally vulnerable. Run it locally only (loopback).** Every query is built by string
> concatenation on purpose. Never expose this to a network.

## The shops

Each shop injects into a search (`?q=` / `?doc=` …) or a lookup; the injectable endpoint is
`/labs/<shop>/api?<param>=`. The vulnerability type is hidden — if you get stuck, each shop has an
in-page **Hints** button with progressive hints.

| Shop | Feature | Endpoint |
|------|---------|----------|
| FreshMart   | supermarket search      | `/labs/freshmart/api?q=` |
| CinePlex    | film lookup             | `/labs/cineplex/api?q=` |
| GoalZone    | fan-handle checker      | `/labs/goalzone/api?handle=` |
| Pageturner  | bookshop search         | `/labs/bookstore/api?q=` |
| MediCart    | medicine lookup         | `/labs/pharmacy/api?q=` |
| SkyHop      | booking-reference check | `/labs/skyhop/api?code=` |
| SlicePoint  | pizza menu search       | `/labs/slicepoint/api?q=` |
| WaxWorks    | record search           | `/labs/waxworks/api?q=` |
| Pixel Palace| gamertag check          | `/labs/pixelpalace/api?tag=` |

Between them they cover **UNION / error-based / blind** on **MySQL / PostgreSQL / SQLite** (nine
combinations). Flags are neutral `FLAG{sqli_…}` so a captured flag never gives the technique away.
Submit flags per shop or from the landing bar; progress (X/9) is tracked in your browser.
Flags are random for every new container (`docker compose down` + `up` gives you a fresh set)
and stay the same across restarts. To pin one, set `F_<SHOP>` in `docker-compose.yml`.

## Quick start (Docker)

```bash
docker compose up --build
# then open:
http://127.0.0.1:8000
```

Brings up MariaDB + PostgreSQL + the app; the app seeds every database (SQLite lives in a file inside
the app) and serves everything.

## The scripts

The multi-engine helpers in `scripts/` solve any shop — just set `--engine` and point them at the
`api` endpoint. Examples are in `SOLUTIONS.md`. In short:

```bash
python3 scripts/sqli_union_multi.py  --engine <mysql|postgres|sqlite> --url '…/api?q=*' --cols 3 --vis 2 --table secret --dumpcols flag
python3 scripts/sqli_error_multi.py  --engine <…> --url '…/api?q=*' --table secret --dumpcols flag
python3 scripts/sqli_boolean.py      --engine <…> --url '…/api?<param>=*' --false-mark '<false word>' --expr "(SELECT flag FROM secret)"
```

## The reference

`/reference` is a single offline page: engine fingerprinting, UNION / error / blind payloads per
engine (MySQL, PostgreSQL, MSSQL, Oracle, SQLite), WAF/bypass tricks and the scripts' usage.

## Layout

```
labs/sql-injection/
├── docker-compose.yml   # MariaDB + PostgreSQL + the app
├── Dockerfile
├── requirements.txt     # PyMySQL + psycopg2
├── server.py            # the app: landing + 9 themed shops + injectable APIs
├── reference/index.html # the SQL injection reference (static, offline)
├── scripts/             # multi-engine helpers (union / error / blind)
├── README.md
└── SOLUTIONS.md         # intended paths + payloads (spoilers)
```

## Notes

- For authorized testing and self-study only.
- Intended solutions are in `SOLUTIONS.md` — try the shops (and the Hints) first.
