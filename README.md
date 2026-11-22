# websec-labs

A growing set of self-contained, local web-security practice modules — a visual **reference** plus
**intentionally vulnerable** mini-labs for each class of bug. Clone it, run a module with Docker,
and dump the flags by hand or with the helper scripts.

> ⚠️ **Everything here is intentionally vulnerable. Run it locally only (loopback).**
> Never expose any of it to a network.

## Modules

| Module | What it covers | Run |
|--------|----------------|-----|
| [`labs/SQLinjection`](labs/SQLinjection) | SQL injection — UNION / error / blind, multi-engine reference, helper scripts | `docker compose up --build` → http://127.0.0.1:8000 |
| [`labs/Lfi+PathTraversal+RCE`](labs/Lfi+PathTraversal+RCE) | File inclusion — path traversal, LFI/RFI, wrappers, log poisoning → RCE (8 labs) | `docker compose up --build` → http://127.0.0.1:8001 |
| [`labs/FileUpload`](labs/FileUpload) | Insecure file upload — validation bypasses, polyglots, `.htaccess`, SSRF→PDF, SVG XXE, race, zip-slip, PUT/WebDAV (11 labs) | `docker compose up --build` → http://127.0.0.1:8080 |
| [`labs/InfoDisclosure+JSLeaks`](labs/InfoDisclosure+JSLeaks) | Information disclosure & JS leaks — secrets in HTML/JS, source maps, exposed `.git`/`.DS_Store`/backups, verbose errors, `phpinfo` (9 labs) | `docker compose up --build` → http://127.0.0.1:8080 |
| [`labs/CommandInjection`](labs/CommandInjection) | OS command injection — in-band, blind (time / redirect / OOB), filter bypass, argument injection, `disable_functions` bypass, commix (10 labs) | `docker compose up --build` → http://127.0.0.1:8080 |

Each module is independent: its own `docker-compose.yml`, reference page and `SOLUTIONS.md`. SQLi and
LFI use ports 8000 and 8001; the File Upload, Info Disclosure and Command Injection modules each bind
**8080**, so run those **one at a time**.

## Layout

```
websec-labs/
├── README.md
└── labs/
    ├── SQLinjection/           # SQL injection
    ├── Lfi+PathTraversal+RCE/  # File inclusion → RCE
    ├── FileUpload/             # Insecure file upload
    ├── InfoDisclosure+JSLeaks/ # Information disclosure & JS leaks
    └── CommandInjection/       # OS command injection
```

Every module shares the same shape — a payload-first reference page, a landing page with a progress
ring, and one intentionally-vulnerable app per technique, each with its own themed design and a flag.

## Roadmap

One module per common web vulnerability, same shape each time (reference + interactive labs with
flags). More to come.

## Notes

For authorized testing and self-study only. Each module ships a `SOLUTIONS.md` with the flags and
intended payloads — try the labs first.
