# File Upload — Vulnerable Range

Eleven intentionally-vulnerable file-upload labs, each dressed as an ordinary web app
(a photo gallery, a CV portal, an invoice tool…). Every one trusts the wrong thing. Work
out what each validates, bypass it, and reach the goal — most want command execution and a
flag file, a couple pay off without RCE.

Backend is **PHP 8.2 + Apache (mod_php)** so uploaded code actually runs, `.htaccess` takes
effect, WebDAV `PUT` works, and the SSRF lab renders real PDFs with `wkhtmltopdf`.

> Intentionally vulnerable. Run it on **loopback only** — never expose it to a network.

## Run

```bash
docker compose up --build
# open http://127.0.0.1:8080
```

Submit flags from the landing page; progress is saved in a cookie. Flags look like
`FLAG{upload_xxxxxxxx}` and are neutral — solving a lab never reveals its technique.

The RCE / file-read labs read their flag from a file under **`/flags/`** (outside the web
root), so you genuinely need code execution or a file-read primitive.

Flags are random for every new container (`docker compose down` + `up` gives you a fresh set)
and stay the same across restarts. To pin one, set `F_<SLUG>` in `docker-compose.yml`.

## The labs

| # | App | What it is | Difficulty |
|---|-----|-----------|:---:|
| 1 | PixelFrame | Photo gallery · avatar uploader | ● |
| 2 | MemeForge | Meme maker · image host | ● |
| 3 | CareerDrop | Jobs portal · CV upload | ●● |
| 4 | SnapID | ID photo booth | ●● |
| 5 | DriveNest | Cloud drive · file manager | ●● |
| 6 | HostBay | Static hosting · asset upload | ●●● |
| 7 | InvoiceForge | Billing · invoice → PDF | ●●● |
| 8 | VectorLab | Brand kit · logo (SVG) upload | ●●● |
| 9 | SafeVault | Document vault · AV-scanned | ●●● |
| 10 | BulkPix | Bulk importer · zip of photos | ●●● |
| 11 | DevShare | Dev file server · WebDAV | ●●● |

The intended bug and a full walkthrough for each one are in **`SOLUTIONS.md`** (spoilers).
There's a payload-first cheat sheet at **`/reference/`** in the app, too.

## Layout

```
file-upload/
├── Dockerfile                 php:8.2-apache + wkhtmltopdf + zip + mod_rewrite
├── docker-compose.yml         loopback 127.0.0.1:8080
├── docker/
│   ├── app.conf               per-lab Apache tweaks (.htaccess, .phtml, PUT)
│   ├── php.ini                relaxed upload config
│   └── entrypoint.sh          generates the flags, creates writable upload dirs
├── reference/index.html       the payload cheat sheet (served at /reference/)
└── src/
    ├── index.php              landing (lab grid + progress)
    ├── lib.php  style.css  submit.php
    └── u_<lab>/…              one folder per lab (bespoke design + vulnerable handler)
```

## Notes

- Apache listens on **8080** inside the container so the player-facing URL and the SSRF
  target are the same address inside and out.
- Uploaded files land in each lab's `store/` (writable by `www-data`). Directory listing
  is off; you reach a file by its exact path.
- The SSRF lab's internal endpoint only answers to `127.0.0.1`, so only the server-side PDF
  renderer can read it — not you, directly.
