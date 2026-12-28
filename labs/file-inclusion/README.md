# File inclusion and path traversal · Cairn

Cairn is the website of a mountain club: trails, huts, maps, a newsletter, photographs. Every
section shows you a file, and the address says which one. Each of the twelve sections chooses
the file a little differently.

| | |
|---|---|
| App | http://127.0.0.1:8260 |
| Exploit server | http://localhost:8261 |
| Stack | PHP 8.3, Apache, one PHP program per section |
| Flags | `FLAG{lfi_xxxxxxxx}`, twelve of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub file-inclusion
```

Then open the hub at http://127.0.0.1:8000 and pick **File inclusion and path traversal**.

## How it is played

Every section keeps a key, and its page says where.

- **Sections 1 to 5** keep it in `secret.txt`, in their own folder: reading a file is enough.
- **The newsletter** keeps it in its `config.php`, which PHP runs instead of showing.
- **Sections 7 to 12** keep it in `key-….txt`, a file whose name is different in every
  container. To find it you have to list the folder, so you have to run a command.
- **Read the warnings.** The sections show PHP's errors: the function that opened the file
  and the exact path it tried are in them.
- **If you break the log** of the web server with PHP that does not parse,
  `docker compose restart file-inclusion` gives you an empty one. Flags and progress are kept.

## Challenges

| # | Tier | Section | Points |
|---|------|---------|:------:|
| 1 | Easy | Trail guide | 100 |
| 2 | Easy | Map sheets | 100 |
| 3 | Medium | Welcome | 200 |
| 4 | Medium | Mountain huts | 200 |
| 5 | Medium | Gear lists | 200 |
| 6 | Medium | Newsletter | 200 |
| 7 | Hard | Visitor statistics | 300 |
| 8 | Hard | Badges | 300 |
| 9 | Hard | Summit photos | 300 |
| 10 | Hard | Seasons | 300 |
| 11 | Hard | Partner noticeboards | 300 |
| 12 | Final | Postcards | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- Apache serves the front page and passes each section's address to the program of that
  section: twelve copies of `services/site.php`, each one a separate PHP process with its own
  system user (`ca_guide`, `ca_maps`, ...), its own folder under `/srv/cairn/` and its own key.
  A shell in one section cannot read the key of another.
- The code of every section is in `services/features/<section>.php`: a few lines that choose
  a file and show it. Each flaw is a line or two.
- PHP settings are per section. Remote includes (`allow_url_include`) are on for Seasons and
  Partner noticeboards only, and the sections where you run code are confined with
  `open_basedir` to the folders their own technique needs. That is what keeps one way in from
  opening every door.
- The web server's log is a real combined access log, `/var/log/cairn/access.log`, readable
  by the statistics section only.
- `tests/solve.py` solves all twelve and checks that a section does not give away another
  section's key.

This lab replaces the file inclusion module of the first version of the project.
