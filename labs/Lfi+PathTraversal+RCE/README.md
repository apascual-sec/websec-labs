# File Inclusion — Reference & Labs

A self-contained, local practice environment for file inclusion: a single-page **reference**
plus eight **intentionally vulnerable** PHP endpoints. Each lab isolates one technique and hides
a flag — your job is to dump all eight.

> ⚠️ **Intentionally vulnerable. Run it locally only (loopback).** Every sink passes user input
> straight into `readfile`/`include` on purpose. Never expose this to a network.

## Labs

| Lab | Technique | Endpoint | Goal |
|-----|-----------|----------|------|
| `/nullbyte`  | Path traversal · null byte      | `?file=` | Drop the appended `.php` with `%00` (legacy, emulated) |
| `/absolute`  | Path traversal · absolute path  | `?file=` | `..` is banned — go straight to an absolute path |
| `/double`    | Path traversal · double encode  | `?file=` | Beat a filter that decodes twice |
| `/nested`    | Path traversal · `....//`       | `?file=` | Survive a non-recursive `../` strip |
| `/wrapper`   | `php://filter` source disclosure| `?page=` | Read `config.php` source as base64 |
| `/readlog`   | LFI · read the access log       | `?file=` | Find a token leaked into the Apache log |
| `/logpoison` | LFI → RCE · log poisoning       | `?page=` | Poison the access log, include it, run a command |
| `/rfi`       | RFI / wrapper → RCE             | `?page=` | `allow_url_include` is On — feed PHP inline |

Flags are `FLAG{...}`. The four read-only labs keep their flag in a file outside the web root; the
two RCE labs keep it in the **process environment**, so you only get those by actually executing a
command.

## Quick start (Docker — nothing to install but Docker)

```bash
docker compose up --build
# then open:
http://127.0.0.1:8001
```

That builds a PHP 8.2 + Apache container, seeds the flags and logs, and serves everything.

## Why PHP + Apache

Log poisoning, `php://filter`, `data://` and RFI are PHP-specific — they rely on PHP *including*
and executing the file. A simulated version in another language would be fake exactly where it
matters, so the labs run on the real stack (`php:8.2-apache`), with `allow_url_include` on and the
access log written to a readable file.

## Layout

```
labs/Lfi+PathTraversal+RCE/
├── docker-compose.yml        # builds the container, maps 127.0.0.1:8001
├── Dockerfile                # php:8.2-apache + flags
├── docker/
│   ├── php.ini               # allow_url_include = On, display_errors = On
│   ├── app.conf              # DirectoryIndex + combined access log
│   └── entrypoint.sh         # seed logs/flags, fix perms, start Apache
├── src/                      # the web root (/var/www/html)
│   ├── index.php             # landing (links the 8 labs + reference)
│   ├── lib.php               # shared header/footer
│   ├── pages/                # the "legitimate" pages the labs include
│   └── <lab>/index.php       # one vulnerable endpoint per lab
├── reference/
│   └── index.html            # the File Inclusion reference (static, offline)
├── README.md
└── SOLUTIONS.md              # flags + payloads (spoilers)
```

## The reference

`/reference` is a single offline HTML page: the three vectors, detection, sink fingerprinting,
path traversal, interesting files (Linux/Windows), filter bypass, PHP wrappers, RFI, and the full
"from reading to RCE" set (log poisoning, sessions, upload, `/proc`). Filter by vector, search,
copy any payload, toggle light/dark.

## Notes

- For authorized testing and self-study only.
- Flags and intended solutions are in `SOLUTIONS.md` — try the labs first.
