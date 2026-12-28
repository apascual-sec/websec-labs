# WebSockets · Paddle

Fenwick & Daughters sell the contents of country houses on Thursdays, and Paddle is their
saleroom on a screen. A sale happens in real time, so most of Paddle is not pages: the
saleroom opens a WebSocket and the browser and the room send each other small JSON messages.
Bids, searches, questions to the desk, invoices and the cashier's till all travel that way.

| | |
|---|---|
| Paddle | http://127.0.0.1:8440 |
| Its lines | `ws://127.0.0.1:8440/ws`, `/ws/phone`, `/ws/till` |
| Exploit server | http://localhost:8441 |
| Stack | PHP 8.3, Apache, a WebSocket server written by hand, SQLite, headless Chromium |
| Flags | `FLAG{ws_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub websockets
```

Then open the hub at http://127.0.0.1:8000 and pick **WebSockets**.

## How it is played

- **Register to bid.** You get a paddle, an invoice and a message from the house.
- **Read the scripts.** `/about` says how Paddle is put together. The scripts of its pages,
  under `/assets/`, show where each line is opened and what is said on it. They are public
  even where the page is not.
- **Talk to the line yourself.** The console of the browser is enough:
  `w = new WebSocket('ws://127.0.0.1:8440/ws'); w.onmessage = e => console.log(e.data)` and
  then `w.send('{"type":"hello"}')`. Burp and Caido show and replay the messages. From the
  terminal, the repository has a client that needs nothing installed:

  ```bash
  python3 labs/websockets/scripts/ws.py ws://127.0.0.1:8440/ws '{"type":"hello"}'
  python3 labs/websockets/scripts/ws.py ws://127.0.0.1:8440/ws -H 'Cookie: pd_session=...' '{"type":"inbox"}'
  ```

- **Two bidders follow links.** Ottoline and Leopold are signed in to Paddle. They open the
  page you send them on the exploit server in a real browser, leave it open for five seconds
  and go.
- **The clerk reads the desk.** Nell does not follow links. A few seconds after a bidder asks
  the desk something she opens her page, reads the new questions and leaves.

## Challenges

| # | Tier | Challenge | Where | Points |
|---|------|-----------|-------|:------:|
| 1 | Easy | Not on the page | `/ws` | 100 |
| 2 | Easy | The porters' board | `/porters` and `/ws` | 100 |
| 3 | Easy | Somebody's invoice | `/account` and `/ws` | 100 |
| 4 | Medium | The reserves | `/ws` | 200 |
| 5 | Medium | As you type | the saleroom's search | 200 |
| 6 | Medium | Ask the desk | the saleroom and `/desk` | 200 |
| 7 | Hard | Ottoline's locker | `/ws`, from another site | 300 |
| 8 | Hard | The telephone line | `/ws/phone` | 300 |
| 9 | Hard | Four digits | `/ws` | 300 |
| 10 | Final | The strong room | `/ws/till` | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## Reset

```bash
docker compose restart websockets
```

A restart keeps the flags and puts the saleroom back as it was: your paddle, your bids and
your questions are gone.

## How it is built

- `app/public/index.php` has the pages. They do little: everything that moves goes through
  `app/bin/socketd.php`, one PHP process that serves the three lines. Apache passes `/ws` on
  to it, so the lines share the address, and the cookies, of the pages.
- `app/lib/wire.php` is the WebSocket protocol by hand: the handshake, frames in, frames out,
  about two hundred lines. No library, so that everything the socket does is in the lab.
- `saleroom()`, `telephone()` and `till()` in `socketd.php` are what each line does with a
  message, and `$gate` decides who gets a line at all. Every mistake of the lab is in those
  four places, or in the clerk's `desk.js`.
- One session, two cookies: `pd_session` is `SameSite=None` and names a bidder, `pd_staff` is
  `Lax` and is only given to staff.
- The catalogue is a SQLite file of its own, opened read-only, so the injection in the search
  reads the catalogue and nothing else.
- `scripts/ws.py` is the client the solver uses, and yours to use.
- `tests/solve.py` solves all ten (two through the lab's browser, two through the clerk's)
  and checks that each line keeps what the others give away.
