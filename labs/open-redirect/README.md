# Open redirect · Usher

Usher signs people in for every site of the Playhouse. A site that needs to know who you are
sends you to a door of Usher with the address to come back to, and Usher sends you there with
a ticket added to it. Whoever receives the ticket is you, as far as that site is concerned.

| | |
|---|---|
| App | http://127.0.0.1:8360 |
| Exploit server | http://localhost:8361 |
| Stack | PHP 8.3, Apache, headless Chromium |
| Flags | `FLAG{redirect_xxxxxxxx}`, eight of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub open-redirect
```

Then open the hub at http://127.0.0.1:8000 and pick **Open redirect**.

## How it is played

Each door has its own check on where it will send people, and a regular who uses it. A flag
is the ticket of a regular.

1. **Try the door yourself.** Sign in as a guest and look at where `/go/<door>?next=…` sends
   you (`curl -si` with your cookie, or the form on the door's page). A guest's ticket starts
   with `tk_` and is worth nothing.
2. **Write the link** that gets past the door's check and still takes a browser to your
   exploit server.
3. **Send the regular.** Store a page on the exploit server that takes its visitor to that
   link, and send the door's regular to it. They open it in a real browser (Chromium), signed
   in to Usher.
4. **Read the log** of the exploit server: the request that arrives carries their ticket.

The bypasses depend on how a browser reads an address, so what curl shows you is the door's
answer, not the end of the journey.

## Challenges

| # | Tier | Door | Regular | Points |
|---|------|------|---------|:------:|
| 1 | Easy | The foyer | Ada | 100 |
| 2 | Easy | The stalls | Bram | 100 |
| 3 | Medium | The circle | Cleo | 200 |
| 4 | Medium | The bar | Dov | 200 |
| 5 | Medium | The box office | Esme | 200 |
| 6 | Hard | The gallery | Finn | 300 |
| 7 | Hard | The stage door | Gwen | 300 |
| 8 | Final | The royal box | Hana | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One PHP application (`app/`). What each door lets through is one line, in `app/doors/`, and
  that file is what the door's page shows.
- The regulars are the shared victim browser from `kit/`: a headless Chromium that signs in
  with a one-visit pass only the lab can make, opens your page and leaves.
- A ticket is a flag only for the regular of the door it was made at. Anybody else, at any
  door, gets a `tk_…` ticket.
- `tests/solve.py` sends every regular through their door with the intended link, in the real
  browser, and checks that guests and forged cookies get nothing.
