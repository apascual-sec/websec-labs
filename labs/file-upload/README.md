# File upload · Stopbath

Stopbath is a film lab. You drop off prints, negatives, scans and frames at eleven trays, and
each tray has its own idea of what a picture is. What a tray accepts is kept on the server and
can be asked for again.

| | |
|---|---|
| App | http://127.0.0.1:8280 |
| Stack | PHP 8.3, Apache, one PHP program per tray |
| Flags | `FLAG{upload_xxxxxxxx}`, eleven of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub file-upload
```

Then open the hub at http://127.0.0.1:8000 and pick **File upload**.

## How it is played

- **What is kept** by a tray is under `files/` in its folder and served at
  `/<tray>/files/<name>`. Each tray's page lists what it has on the line.
- **What runs.** A kept file whose name ends in `.php`, `.phtml` or `.phar` is run as PHP when
  you ask for it. Everything else is sent as it is. Three folders never run anything:
  `files/inbox/`, `files/sheets/` and `files/prints/`.
- **The keys.** Ten trays keep theirs in `key-….txt`, a file with a different name in every
  container, in the tray's folder. A file that runs is run in that folder, so `ls` and
  `cat key-*.txt` are enough. Frames keeps its key in `secret.txt`.
- **A shell with no quotes** travels best: `<?php system($_GET[0]); ?>`, then `?0=ls`.
- `docker compose restart file-upload` empties every tray. Flags and progress are kept.

## Challenges

| # | Tier | Tray | Points |
|---|------|------|:------:|
| 1 | Easy | Front counter | 100 |
| 2 | Easy | Proof sheets | 100 |
| 3 | Medium | Print orders | 200 |
| 4 | Medium | Negatives | 200 |
| 5 | Medium | Flatbed scans | 200 |
| 6 | Medium | Retouching | 200 |
| 7 | Hard | Album inbox | 300 |
| 8 | Hard | Drying line | 300 |
| 9 | Hard | Contact sheets | 300 |
| 10 | Hard | Frames | 300 |
| 11 | Final | Labels | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- Apache serves the front page and passes each tray's address to the program of that tray:
  eleven copies of `services/site.php`, each one a separate PHP process with its own system
  user (`sb_counter`, `sb_proofs`, ...), its own folder under `/srv/stopbath/` and its own
  key. A shell in one tray cannot read the key of another.
- What a tray does with an upload is in `services/features/<tray>.php`: a few lines that
  decide whether the file is welcome and where it is kept. Each flaw is a line or two.
- `services/site.php` is also the web server of the tray's files. It applies the rule a stock
  Debian Apache applies (`.php`, `.phtml` and `.phar` are run, the rest is sent), with the
  three still folders as the exception. Running a file means exactly that: PHP executes it,
  as the tray's user, in the tray's folder.
- `tests/solve.py` solves all eleven, the race included, checks that a picture is never run
  and that a tray does not give away another tray's key, and leaves the trays empty.

This lab replaces the file upload module of the first version of the project.
