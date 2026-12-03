# websec-labs

Self-contained web security practice modules, one per class of bug. Each module is a small range of
**intentionally vulnerable** apps that look like ordinary products, plus a payload-first reference
page. Run a module with Docker, find the bug in each app, pull the flag and submit it.

> ⚠️ **Everything here is intentionally vulnerable. Run it locally only (loopback) and never expose
> any of it to a network.**

| | |
|---|---|
| ![Command Injection landing page with the flag counter and one card per lab](docs/screenshots/command-injection-landing.jpg) | ![NetPing, a command injection lab](docs/screenshots/command-injection-lab.jpg) |
| ![DevBlog, an information disclosure lab with an exposed .git](docs/screenshots/info-disclosure-lab.jpg) | ![File Inclusion landing page](docs/screenshots/file-inclusion-landing.jpg) |

## Modules

| Module | What it covers | Labs | URL |
|--------|----------------|:----:|-----|
| [`sql-injection`](labs/sql-injection) | UNION, error-based and blind SQLi on MySQL, PostgreSQL and SQLite, plus helper scripts | 9 | http://127.0.0.1:8000 |
| [`file-inclusion`](labs/file-inclusion) | Path traversal, LFI/RFI, PHP wrappers, log poisoning → RCE | 8 | http://127.0.0.1:8001 |
| [`file-upload`](labs/file-upload) | Validation bypasses, polyglots, `.htaccess`, SSRF → PDF, SVG XXE, race condition, zip slip, PUT/WebDAV | 11 | http://127.0.0.1:8080 |
| [`info-disclosure`](labs/info-disclosure) | Secrets in HTML/JS, source maps, exposed `.git` / `.DS_Store` / backups, verbose errors, `phpinfo()` | 9 | http://127.0.0.1:8081 |
| [`command-injection`](labs/command-injection) | In-band and blind (time / file / out-of-band) injection, filter bypass, argument injection, `disable_functions` bypass, commix | 10 | http://127.0.0.1:8082 |

Every module uses its own loopback port, so you can run any of them, or all of them, at once.

## Quick start

You need Docker with Compose v2.

```bash
git clone https://github.com/apascual-sec/websec-labs.git
cd websec-labs/labs/command-injection     # or any other module
docker compose up --build
# open the URL from the table above
```

Stop it with `Ctrl+C`. `docker compose down` removes the container, and the next `up` starts from
a clean state with a new set of flags.

## How a module works

- **Landing page**: one card per lab, a flag bar and a progress ring. Progress is kept in your
  browser, so nothing needs an account.
- **Labs**: each one is a themed app (a ping tool, a CV portal, a dev blog…) with one bug in an
  ordinary feature. It never says which technique it needs. Every lab has an in-page **Hints**
  button that nudges you step by step without giving the flag away.
- **Reference**: a payload-first cheat sheet for the bug class, linked from the landing page.
- **`SOLUTIONS.md`**: the intended path for every lab. Spoilers, so try the labs first.

## Flags

Flags look like `FLAG{cmdi_xxxxxxxx}` and are neutral on purpose: solving a lab never tells you the
technique. They are **random for every new container** and stay the same across restarts, so the
repository doesn't contain them and a solution can't be copied from somewhere else.

To pin a flag (for a demo or a shared session), set `F_<SLUG>` in the module's `docker-compose.yml`,
for example `F_INBAND: "FLAG{cmdi_00000000}"`. Each compose file has a commented example.

## Layout

```
websec-labs/
├── README.md
├── LICENSE
├── docs/screenshots/
└── labs/
    ├── sql-injection/       # Python + MySQL / PostgreSQL / SQLite
    ├── file-inclusion/      # PHP 8.2 + Apache
    ├── file-upload/         # PHP 8.2 + Apache
    ├── info-disclosure/     # PHP 8.2 + Apache
    └── command-injection/   # PHP 8.2 + Apache
```

Each module has the same shape: `docker-compose.yml`, `Dockerfile`, `docker/` (Apache and PHP
config plus the entrypoint that generates the flags), `src/` (the apps), `reference/`, a `README.md`
with the list of labs and a `SOLUTIONS.md`.

## Roadmap

One module per common web vulnerability, same format every time, working towards the OWASP Top 10.
More modules are on the way.

## References

The reference pages and payload lists draw on these public resources. They're worth reading in full:

- [PortSwigger Web Security Academy](https://portswigger.net/web-security)
- [HackTricks](https://book.hacktricks.xyz)
- [PayloadsAllTheThings](https://github.com/swisskyrepo/PayloadsAllTheThings) (MIT)
- [commix](https://github.com/commixproject/commix), used in one of the command injection labs

## License and disclaimer

Released under the [MIT License](LICENSE).

For self-study and authorised testing only. The code is deliberately insecure: don't reuse it in
anything real, and don't point these techniques at systems you don't have permission to test.
