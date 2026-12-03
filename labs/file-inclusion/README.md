# inclusio — File Inclusion range

A self-contained, local practice app for file inclusion. It looks like an ordinary web product with
eight features — each one hides a different file-inclusion flaw, and **none of them tells you which**.
Probe the parameter, work out the filter, bypass it in the URL, pull the flag and submit it.

> ⚠️ **Intentionally vulnerable. Run it locally only (loopback).** Every feature passes user input
> straight into `readfile`/`include` on purpose. Never expose this to a network.

## The challenges

Each feature has its own design and its own parameter. The vulnerability is **not labelled** — that's
the point. If you get stuck, every challenge has an in-page **Hints** button with progressive hints
(they nudge, they don't hand you the flag).

| # | Feature | Endpoint | Difficulty |
|---|---------|----------|-----------|
| 1 | Page Loader      | `/load/?page=`       | ★☆☆ |
| 2 | File Download    | `/download/?file=`   | ★☆☆ |
| 3 | Localization     | `/lang/?locale=`     | ★★☆ |
| 4 | Document Viewer  | `/docs/?doc=`        | ★★☆ |
| 5 | Template Gallery | `/render/?template=` | ★★☆ |
| 6 | Audit Log        | `/audit/?view=`      | ★★☆ |
| 7 | Plugin Loader    | `/plugins/?module=`  | ★★★ |
| 8 | Theme Proxy      | `/theme/?src=`       | ★★★ |

Flags look like `FLAG{inclusio_…}` and are deliberately neutral so a solved flag never gives the
technique away. Submit them per challenge or from the bar on the landing page; progress (X/8) is
tracked in a cookie.

Flags are random for every new container (`docker compose down` + `up` gives you a fresh set)
and stay the same across restarts. To pin one, set `F_<SLUG>` in `docker-compose.yml`.

## Quick start (Docker — nothing to install but Docker)

```bash
docker compose up --build
# then open:
http://127.0.0.1:8001
```

Builds a PHP 8.2 + Apache container, seeds the flags and logs, and serves everything.

## Why PHP + Apache

Log poisoning, `php://filter`, `data://` and RFI are PHP-specific — they rely on PHP *including* and
executing the file. A simulated version would be fake exactly where it matters, so the range runs on
the real stack (`php:8.2-apache`) with `allow_url_include` on and the access log written to a
readable file.

## Layout

```
labs/file-inclusion/
├── docker-compose.yml        # builds the container, maps 127.0.0.1:8001
├── Dockerfile                # php:8.2-apache
├── docker/                   # php.ini, apache conf, entrypoint (generates flags, seeds logs)
├── src/                      # the web root (/var/www/html)
│   ├── index.php             # landing: grid of challenges + flag bar + progress
│   ├── lib.php               # flags, progress, shared helpers (hints, submit)
│   ├── submit.php            # flag check + cookie progress
│   ├── pages/                # the "legitimate" content the features load
│   └── <feature>/index.php   # one bespoke, vulnerable feature per challenge
├── reference/
│   └── index.html            # the File Inclusion reference (static, offline)
├── README.md
└── SOLUTIONS.md              # intended paths + payloads (spoilers)
```

## The reference

`/reference` is a single offline page covering the whole topic: the three vectors, detection, sink
fingerprinting, path traversal, interesting files, filter bypass, PHP wrappers, RFI, and the full
"from reading to RCE" set. Filter by vector, search, copy any payload.

## Notes

- For authorized testing and self-study only.
- Intended solutions are in `SOLUTIONS.md` — try the challenges (and the Hints) first.
