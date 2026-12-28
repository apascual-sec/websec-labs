# Web cache poisoning and deception · Late Edition

Late Edition is the weekly of Tidewick and Ossendale. The newsroom writes the pages, and
readers never ask the newsroom for one: an nginx stands in front, fetches a page the first
time it is asked for and hands the same copy to everybody after that. What makes two requests
"the same page" is the cache key, and the press sets it section by section.

The cache is a real one. Nothing about it is simulated.

| | |
|---|---|
| Late Edition | http://127.0.0.1:8520 |
| Exploit server | http://localhost:8521 |
| The Reader | http://127.0.0.1:8522 |
| Stack | nginx as the cache, PHP 8.3 and Apache behind it, SQLite, headless Chromium |
| Flags | `FLAG{cache_xxxxxxxx}`, twelve of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub cache-poisoning
```

Then open the hub at http://127.0.0.1:8000 and pick **Web cache poisoning and deception**.

## How it is played

- **Every answer says whether it is a copy.** `X-Cache-Status` is `MISS` (printed for you),
  `HIT` (a copy), `EXPIRED` (printed again because the copy was old), and missing where
  nothing is ever kept. `/colophon` says how long copies last.

  ```bash
  curl -s -o /dev/null -D- 'http://127.0.0.1:8520/?cb=1' | grep -i x-cache
  ```

- **Try things on an address of your own.** Add `?cb=` and a number nobody else uses. Without
  it, what you break is broken for every reader until the copy expires. One section ignores
  the number: find out which before you trust it.
- **Attack first, check second, repeat.** nginx cannot be told to throw a copy away. A page
  is kept for fifteen seconds, and your request only becomes the copy when it is the first
  one after the old copy expired. A check that comes first becomes the copy instead:

  ```bash
  until curl -s -o /dev/null http://127.0.0.1:8520/ -H 'X-Forwarded-Host: zqx.example'; curl -s http://127.0.0.1:8520/ | grep -q zqx; do sleep 2; done
  ```

- **The readers.** They are asked from the exploit server. Seven of them do not open your
  page: each opens the one page they always read, signed in, and stays five seconds.

  | Reader | Opens |
  |---|---|
  | Inés | the front page |
  | Jonás | `/weather` |
  | Olalla | `/section/coast` |
  | Bruno | `/puzzle/` |
  | Pilar | `/letters` |
  | Xoán | `/tides` |
  | Anxo | an old bookmark, `/archive/1998` |
  | Marta, a subscriber | the page you send her |
  | Rosalía, the editor | the page you send her |
  | Carme, with the Reader | the page you send her |

- **Subscribe** to see what a reader has: an account at `/account` and a reader's card at
  `/members/card`.
- **The configuration is in the repository**: [`docker/nginx.conf`](docker/nginx.conf), with
  the reason each rule was added. Play without it first, then with it in hand.

## Challenges

| # | Tier | Challenge | Where | Points |
|---|------|-----------|-------|:------:|
| 1 | Easy | Thursday's front page | `/proofs/today` | 100 |
| 2 | Easy | Where the script comes from | `/` | 100 |
| 3 | Easy | A page that ends like a file | `/account` | 100 |
| 4 | Medium | Your edition | `/weather` | 200 |
| 5 | Medium | From the newsletter | `/section/coast` | 200 |
| 6 | Medium | Is the paper up? | `/classifieds`, `/status` | 200 |
| 7 | Medium | The old site | `/puzzle/` | 200 |
| 8 | Hard | A copy for every browser | `/letters` | 300 |
| 9 | Hard | High water | `/tides`, `/js/tides.js` | 300 |
| 10 | Hard | An old bookmark | `/archive/1998` | 300 |
| 11 | Hard | The editor's desk | `/newsroom/desk` | 300 |
| 12 | Final | A pass in a header | the Reader | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## Reset

```bash
docker compose restart cache-poisoning
```

A restart keeps the flags, empties the cache and puts the paper back as it was.

## How it is built

- `docker/nginx.conf` is the cache: two servers, the paper on 8520 and the Reader on 8522,
  and a rule per section. Every mistake of the lab that belongs to the cache is in that file.
- `app/` is the newsroom, PHP behind Apache on loopback. `lib/pages.php` has the pages and
  `lib/puzzle.php` the crossword, which came over from the old site with its habits. The
  mistakes that belong to the application are there: what a page prints, and from where.
- `services/reader/` is the Reader: a page that is all script and an API that takes a pass
  in a header. It has no cookies at all.
- The newsroom never compresses and never says `Vary: Accept-Encoding`. Otherwise the cache
  would keep one copy for browsers and another for curl, and a copy poisoned with curl would
  never reach a browser. On a real site that is the first thing to check.
- `docker/nightdesk.php` is the night desk, which opens the proofs every three quarters of a
  minute, signed in. `status_page()` in `pages.php` is the monitor of challenge 6.
- `tests/solve.py` solves all twelve, ten of them with the lab's browser, and checks that
  each rule of the cache gives away what it gives away and nothing else.
