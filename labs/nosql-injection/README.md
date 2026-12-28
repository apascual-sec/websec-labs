# NoSQL injection · Sawhorse

Sawhorse is the members' site of a neighbourhood tool library: a catalogue, a loans ledger, a
key cabinet, a committee room. It is a PHP site in front of a MongoDB database, and each of
its twelve rooms asks the database for something with what the visitor sends.

| | |
|---|---|
| App | http://127.0.0.1:8380 |
| Stack | PHP 8.3, Apache, MongoDB 8.0 (inside the same container) |
| Flags | `FLAG{nosql_xxxxxxxx}`, twelve of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub nosql-injection
```

Then open the hub at http://127.0.0.1:8000 and pick **NoSQL injection**. The first build
compiles the MongoDB driver for PHP and takes a minute or two longer than the other labs.

## How it is played

- **A query is a document.** `{"member": "bex", "pin": "0000"}` asks for exact values. A value
  can also be a condition, `{"$ne": null}`, and whoever decides the shape of the document
  decides what it asks.
- **Two ways in.** The pages with ordinary forms are read by PHP, where a field written as
  `name[key]=value` arrives as a structure. Everything under `/api/` reads JSON only.
  `/about` lists which room reads what.
- **One database per room.** What you find in one room does not open another.
- **The database is not published.** Every flag is read through the site.
- Three rooms need a script: the treasurer, the newsletter and the committee room.
  `scripts/read.py` is there for the last two once you know what you want to ask.

## Challenges

| # | Tier | Room | Points |
|---|------|------|:------:|
| 1 | Easy | The back room | 100 |
| 2 | Easy | The front desk | 100 |
| 3 | Easy | Who has it? | 100 |
| 4 | Medium | The keyholder's hook | 200 |
| 5 | Medium | No dollar signs | 200 |
| 6 | Medium | Locker 1 | 200 |
| 7 | Medium | A link nobody emailed you | 200 |
| 8 | Hard | Promote yourself | 300 |
| 9 | Hard | The padlock code | 300 |
| 10 | Hard | Next door | 300 |
| 11 | Hard | Nothing to see | 300 |
| 12 | Final | The committee room | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## Reset

```bash
docker compose restart nosql-injection
```

A restart keeps the flags and gives you the records as they were on the first day: the
members who joined are gone, and so is the passphrase you chose for the treasurer.

## How it is built

- One PHP application (`app/`): a router, one file per room in `app/rooms/`, and the shared
  plumbing in `app/lib/bootstrap.php`. Sessions are signed cookies, one per room.
- MongoDB runs inside the lab's container, on its loopback, as its own user. The server binary
  comes from the official `mongo:8.0` image; the PHP driver is built from PECL.
- `docker/seed.php` empties and fills twelve databases on every start. Passwords, PINs and
  the names nobody is meant to guess are derived from the flags: different in every
  container, the same after a restart.
- The reports room refuses `$out` and `$merge`, and `$lookup` and `$unionWith` cannot leave
  the database they run in, so a pipeline never reaches another room.
- `tests/solve.py` solves all twelve and checks that the rooms stay apart.
