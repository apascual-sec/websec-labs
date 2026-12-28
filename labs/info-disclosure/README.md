# Information disclosure · Slipway

Slipway is the website of a small harbour: who is moored where, the tide tables, the crew. It
was built in a hurry and deployed with a copy command, and it shows. Nothing here needs an
attack: the site gives everything away to anybody who reads what it sends.

| | |
|---|---|
| App | http://127.0.0.1:8300 |
| Stack | PHP 8.3, Apache |
| Flags | `FLAG{leak_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub info-disclosure
```

Then open the hub at http://127.0.0.1:8000 and pick **Information disclosure**.

## How it is played

- **Read sources, not pages.** `view-source:`, the scripts (beautified), the response headers
  (`curl -i`) and what the API really sends.
- **Ask for what is mentioned.** Every address and every key you need is written somewhere on
  the site. There is nothing to brute-force.
- **Keep notes.** The last challenge needs three things that leak in three different places.
- Optional tools: `jq`, `js-beautify`, `git`.

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | A note between developers | 100 |
| 2 | Easy | Not for search engines | 100 |
| 3 | Medium | The script every page loads | 200 |
| 4 | Medium | What the bundler left out | 200 |
| 5 | Medium | A copy, just in case | 200 |
| 6 | Medium | The page for developers | 200 |
| 7 | Medium | Between the lines | 200 |
| 8 | Hard | Deployed with everything | 300 |
| 9 | Hard | More than the page shows | 300 |
| 10 | Final | The harbour office | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One PHP application (`app/`): `lib/site.php` has the pages people are meant to see,
  `lib/api.php` the API, the scripts and the files that should not be there.
- The keys that lead to each flag (the invite code, the API key, the tokens, the salt) are
  derived from the flags on every start: different in every container, the same after a
  restart.
- `/.git/` is a real repository, written object by object by `docker/seed.php` on every start,
  so that the secret in its history is this container's flag. `git fsck` is happy with it.
- The scripts and their source maps are built on the way out, with the container's keys in
  them. The directory listing is the application's own page, in the web server's clothes.
- `tests/solve.py` solves all ten and checks that no flag shows anywhere but at the end of its
  own leak.

This lab replaces the information disclosure module of the first version of the project.
