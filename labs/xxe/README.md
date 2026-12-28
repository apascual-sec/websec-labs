# XML external entities · Paperjam

Paperjam is the back office of a print shop: it checks invoices, previews mail templates, stamps
documents, takes logos and customer lists, gives quotes and archives everything for ten years.
Each of those tools ends in an XML parser, and each keeps a secret on disk.

| | |
|---|---|
| App | http://127.0.0.1:8160 |
| Exploit server | http://localhost:8161 |
| Stack | PHP 8.3, Apache, libxml2 |
| Flags | `FLAG{xxe_xxxxxxxx}`, nine of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub xxe
```

Then open the hub at http://127.0.0.1:8000 and pick **XML external entities**.

## How it is played

Each tool page says what the tool does and where its secret is kept, and shows the `curl`
command that sends the same request. Make the parser read the secret for you.

- **In-band first.** Six tools show part of what they read. Find the field that comes back.
- **Then blind.** The bulk importer always answers the same thing, and the archive answers
  nothing useful and has no network. `/about` describes the system.
- **The exploit server.** `http://localhost:8161` hosts files for you (a DTD, for example, with
  any `Content-Type`) and logs every request it receives.

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | Invoice check | 100 |
| 2 | Easy | Printer status | 100 |
| 3 | Medium | Template preview | 200 |
| 4 | Medium | Stamp a document | 200 |
| 5 | Medium | Upload a logo | 200 |
| 6 | Medium | Get a quote | 200 |
| 7 | Hard | Import contacts | 300 |
| 8 | Hard | Bulk import | 300 |
| 9 | Final | Archive | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- The website (`app/`) only shows pages and forwards requests. It never parses XML.
- Every tool is a small PHP process on a loopback port (`services/router.php`), each under its
  own system account. A service can read its own secret and nobody else's, so a file read in
  the easy tool cannot reach the key of the hard one.
- The print spooler only answers the status service, which it recognises by its `User-Agent`.
- The archive runs with `allow_url_fopen=0`: no outgoing connections.
- `tests/solve.py` solves all nine the intended way and checks the isolation.

From the repository root, this solves them and submits the flags to the hub:

```bash
python3 tests/run.py xxe
```

## Reset

A restart keeps the flags and gives you a clean state:

```bash
docker compose restart xxe
```

To throw everything away, flags and progress included:

```bash
docker compose down -v
```
