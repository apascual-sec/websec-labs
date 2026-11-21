# SQL Injection — Reference & Labs

A self-contained, local practice environment for SQL injection: a single-page **reference**
plus three **intentionally vulnerable** MySQL-backed mini-labs. Each lab has a flag; your job
is to dump it.

> ⚠️ **Intentionally vulnerable. Run it locally only (loopback).** The queries are built by
> string concatenation on purpose. Never expose this to a network.

## Labs

| Lab | Technique | Endpoint | Goal |
|-----|-----------|----------|------|
| `/labs/union` | UNION-based | `/labs/union/api?q=` | UNION the flag out of `secret` |
| `/labs/error` | Error-based | `/labs/error/api?q=` | Leak the flag in a SQL error (`extractvalue`) |
| `/labs/blind` | Blind boolean | `/labs/blind/api?q=`  | Extract the flag from true/false responses |

Each lab is a real HTTP endpoint, so you can attack it **by hand in the browser** and **with the
scripts** in `scripts/`. Flags live in a `secret` table inside each lab's database
(`lab_union`, `lab_error`, `lab_blind`).

## Quick start (Docker — nothing to install but Docker)

```bash
docker compose up --build
# then open:
http://127.0.0.1:8000
```

That brings up MariaDB + the app; the app seeds the databases and serves everything.

## Without Docker (you already have MySQL/MariaDB)

```bash
pip install -r requirements.txt
MYSQL_HOST=127.0.0.1 MYSQL_PORT=3306 MYSQL_USER=root MYSQL_PASSWORD=yourpass \
python3 server.py
# open http://127.0.0.1:8000
```

The app creates the lab databases and seeds the flags on startup (the DB user needs
`CREATE DATABASE`).

## Using the scripts against the labs

The injection point is the `q` parameter; point the scripts at `?q=*`.

```bash
# UNION — find columns (3) and the visible one (2) by hand, then dump:
python3 scripts/sqli_union_multi.py --engine mysql \
  --url 'http://127.0.0.1:8000/labs/union/api?q=*' --cols 3 --vis 2 --table secret --dumpcols flag

# ERROR — just the engine:
python3 scripts/sqli_error_multi.py --engine mysql \
  --url 'http://127.0.0.1:8000/labs/error/api?q=*' --table secret --dumpcols flag

# BLIND — oracle is the "No such user" text:
python3 scripts/sqli_boolean.py --engine mysql \
  --url 'http://127.0.0.1:8000/labs/blind/api?q=*' --false-mark 'No such user' \
  --expr "(SELECT flag FROM secret)"
```

Each script also has `-h`.

## Layout

```
.
├── server.py            # the app (serves reference + 3 vulnerable labs)
├── reference/
│   └── index.html       # the SQL injection reference (static)
├── scripts/             # multi-engine helper scripts (union / error / blind)
├── Dockerfile
├── docker-compose.yml
├── requirements.txt
├── README.md
└── SOLUTIONS.md         # flags + payloads (spoilers)
```

## The reference

`/reference` is a single, offline HTML page: engine fingerprinting, UNION / error / blind
payloads per engine (MySQL, PostgreSQL, MSSQL, Oracle, SQLite), bypass/WAF tricks and the
scripts' usage. Filter by engine, toggle light/dark, copy any payload.

## Notes

- For authorized testing and self-study only.
- Flags and intended solutions are in `SOLUTIONS.md` — try the labs first.
