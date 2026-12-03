# Information Disclosure & JS Leaks — Vulnerable Range

Nine intentionally-leaky sites. Each one is an ordinary web app that gives away something it
shouldn't — in its HTML, its JavaScript, a file it left exposed, or an error it shows too freely.
Find what's leaking, read it, and follow it to the flag.

Backend is **PHP 8.2 + Apache** — enough to serve the exposed `.git` / `.DS_Store` / backup files,
run the leaky diagnostic and error endpoints, and expose environment variables through `phpinfo()`.

> Intentionally vulnerable. Run it on **loopback only** — never expose it to a network.

## Run

```bash
docker compose up --build
# open http://127.0.0.1:8081
```

Submit flags from the landing page; progress is saved in a cookie. Flags look like
`FLAG{leak_xxxxxxxx}` and are neutral — solving a lab never reveals its technique.

## The labs

| # | App | What it is | Difficulty |
|---|-----|-----------|:---:|
| 1 | LaunchPad | Product site · coming soon | ● |
| 2 | TaskFlow | SaaS app · JS bundle | ●● |
| 3 | CryptoWidget | Embeddable widget · obfuscated JS | ●●● |
| 4 | DashKit | Analytics dashboard · SPA | ●● |
| 5 | DevBlog | Personal blog · deployed from git | ●●● |
| 6 | StudioFiles | Design studio · shared assets | ●● |
| 7 | LegacyPortal | Old intranet · PHP | ● |
| 8 | ShopCart | E-commerce · product API | ●● |
| 9 | OpsHub | Server monitoring · ops panel | ●● |

Intended bug and full walkthrough for each one in **`SOLUTIONS.md`** (spoilers). The payload-first
cheat sheet is served at **`/reference/`**.

## Toolkit (player side)

`curl` · `grep` · `js-beautify` / `prettier` · `jq` · `git-dumper` · `gitleaks` / `trufflehog` ·
a `.DS_Store` parser (`ds_store_exp`) · `ffuf` for content discovery.

## Layout

```
info-disclosure/
├── Dockerfile                 php:8.2-apache + git
├── docker-compose.yml         loopback 127.0.0.1:8081
├── docker/
│   ├── app.conf               serves dotfiles (.git / .DS_Store) on purpose
│   ├── php.ini                display_errors on, variables_order EGPCS (phpinfo lab)
│   └── entrypoint.sh          builds the exposed .git, writes the leaked files
├── reference/index.html       the payload cheat sheet (served at /reference/)
└── src/
    ├── index.php              landing (lab grid + progress)
    ├── lib.php  style.css  submit.php
    └── u_<lab>/…              one folder per lab (bespoke design + the leak)
```

## Notes

- The exposed `.git` (DevBlog) is built at startup so the flag lives in commit history, not on disk
  in the working tree. The `.DS_Store` (StudioFiles) and `config.php.bak` (LegacyPortal) are written
  at startup too, so no flag ships in plaintext in the repo.
- Flags are random for every new container and stay the same across restarts; pin one with
  `F_<SLUG>` in `docker-compose.yml`. `entrypoint.sh` writes endpoint flags to a state dir and
  materialises the file/VCS ones; the submit form only sees their SHA-256.
- Apache serves on **8081** inside the container so the player-facing URL matches the hints.
