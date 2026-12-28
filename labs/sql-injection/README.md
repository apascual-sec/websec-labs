# SQL injection · Thockwell

Thockwell Supply Co. is an online keyboard shop: catalogue, search, accounts, order tracking, a
staff area, a pickup API and an old portal for resellers. Twelve of its features build their SQL by
joining strings, and each one guards a single flag.

| | |
|---|---|
| Shop | http://127.0.0.1:8110 |
| Trade portal | http://127.0.0.1:8111 |
| Stack | PHP 8.3, Apache, MariaDB, PostgreSQL |
| Flags | `FLAG{sqli_xxxxxxxx}`, twelve of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub sql-injection
```

Then open the hub at http://127.0.0.1:8000, pick **SQL injection** and choose how you want to play:
guided (objective and hints for each challenge) or black box (just the two addresses).

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | Staff sign-in | 100 |
| 2 | Easy | Product search | 100 |
| 3 | Easy | Stock badge | 100 |
| 4 | Medium | Username availability | 200 |
| 5 | Medium | Visitor cookie | 200 |
| 6 | Medium | Sort by | 200 |
| 7 | Medium | Sign-up form | 200 |
| 8 | Medium | Order tracker | 200 |
| 9 | Hard | My orders | 300 |
| 10 | Hard | Shop pulse | 300 |
| 11 | Hard | Store pickup | 300 |
| 12 | Final | Trade portal | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One image, two containers. `sql-injection` runs the shop; `sql-injection-trade` runs the reseller
  portal on its own, because that challenge ends with code execution and must not reach the rest.
- Every vulnerable feature has its own database and its own database account, limited to that
  database. A flag is only reachable through the feature that guards it.
- Queries are capped at ten seconds, and MariaDB only listens on a local socket.
- `reference/` is the cheat sheet the hub links to. `scripts/` has three small helpers (UNION,
  error-based and blind) that work against any target, this lab included.
- `tests/solve.py` solves all twelve the intended way. It is the regression test of the lab.

From the repository root, this solves them and submits the flags to the hub:

```bash
python3 tests/run.py sql-injection
```

## Reset

A restart keeps the flags and gives you clean data:

```bash
docker compose restart sql-injection sql-injection-trade
```

To throw everything away, flags and progress included:

```bash
docker compose down -v
```
