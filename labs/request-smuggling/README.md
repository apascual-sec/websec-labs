# HTTP request smuggling · Poste Restante

Poste Restante is the website of the sub-post office at Combe Hollow. Customers never talk
to a department: a counter stands in front, reads each request, decides whether it may go
through and passes it on, over one connection per department that everybody's requests
share. Smuggling is what happens when the counter and a department disagree about where a
request ends: what one of them leaves unread is the beginning of the next request for the
other.

There are two counters. The old one was written by hand in 2011, and so were the six
departments behind it, each with its own idea of how to read a request. The new one is a
real nginx with three departments behind it, and it falls to three lines of configuration.

| | |
|---|---|
| Poste Restante (the old counter) | http://127.0.0.1:8540 |
| Exploit server | http://localhost:8541 |
| The new counter (nginx) | http://127.0.0.1:8542 |
| Stack | Python for the old counter and the departments, nginx, hypercorn (HTTP/2), headless Chromium |
| Flags | `FLAG{smuggle_xxxxxxxx}`, eleven of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub request-smuggling
```

Then open the hub at http://127.0.0.1:8000 and pick **HTTP request smuggling**.

## How it is played

- **Send bytes, not requests.** A browser and curl correct the lengths of what they send, so
  most of these requests cannot be written with them. Use Burp Repeater with *Update
  Content-Length* switched off, `nc`, or the sender that comes with the lab. It sends each
  argument on a connection of its own, exactly as written, and says how the exchange ended:

  ```bash
  python3 labs/request-smuggling/scripts/raw.py 127.0.0.1:8540 'GET /about HTTP/1.1\r\nHost: 127.0.0.1:8540\r\n\r\n'
  python3 labs/request-smuggling/scripts/raw.py -c '0\r\n\r\nGET /letters/admin HTTP/1.1\r\nX-Ignore: X'
  ```

  The second line counts the bytes of a text, in decimal and in hexadecimal: what a
  `Content-Length` and a chunk's size are made of. A line break is two bytes.

- **One line per department.** What you leave on a line is taken by the next request to that
  department, yours or somebody else's. So an attack is two requests: the one that leaves
  something behind, and an ordinary one that picks it up.
- **Six seconds.** When a department does not answer for six seconds the counter gives up,
  answers 504 and dials again, which also clears the line. A request that takes six seconds
  is somebody waiting for the rest of it, and that is the way to find out who reads what
  without leaving anything behind.
- **Try everything on yourself first.** A request that is wrong by one byte shows as a 400, a
  405 or a six-second wait on the request that follows.
- **The customers.** Two of them call in when you ask from the exploit server. Store any page
  first: the panel wants one, and they do not open it. Each opens the one page they always
  open, signed in, in a real browser, and stays two seconds.

  | Customer | Opens |
  |---|---|
  | Agnes, who rents box 14 | `/letters/` |
  | Bertrand, who keeps a stamp book | `/stamps/` |

- **The code is in the repository**: [`app/counter.py`](app/counter.py) is the old counter,
  [`app/offices.py`](app/offices.py) the departments, [`app/wire.py`](app/wire.py) how each
  of them decides where a request ends, and [`docker/nginx.conf`](docker/nginx.conf) the new
  counter. `/about` says the same in fewer words. Play without them first.

## Challenges

| # | Tier | Challenge | Where | Points |
|---|------|-----------|-------|:------:|
| 1 | Easy | The telegraph room | `/telegrams/` | 100 |
| 2 | Easy | Who is at the terminal | `/pensions/ledger` | 100 |
| 3 | Easy | The dead-letter cupboard | `/letters/` | 100 |
| 4 | Medium | The cancelling stamp | `/stamps/` | 200 |
| 5 | Medium | The night safe | `/savings/` | 200 |
| 6 | Medium | The strongroom | the new counter, `/archive/` | 200 |
| 7 | Medium | The queue display | the new counter, `/live/` | 200 |
| 8 | Hard | The counter's stamp | `/parcels/` | 300 |
| 9 | Hard | The board in the porch | `/letters/` | 300 |
| 10 | Hard | Bertrand's stamp book | `/stamps/` | 300 |
| 11 | Final | The officer's desk | the new counter, `/customs/` | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## Reset

```bash
docker compose restart request-smuggling
```

A restart keeps the flags, empties the notice board and the customs shelf, and opens every
line again.

## How it is built

- `app/counter.py` is the old counter, the only thing listening on 8540. It reads a request
  by a rule that depends on the department, refuses the back offices, adds its own headers
  at the end and sends the request down the department's line. For telegrams it checks one
  request and then joins the two ends.
- `app/offices.py` starts the departments, each on a loopback port. Letters, stamps, savings,
  parcels, telegrams and customs are served by a loop written by hand. Pensions is a WSGI
  application on `wsgiref`, and the archive is Python's `http.server` with keep-alive.
- `app/wire.py` is where the mistakes of the old counter live: `read_body` and its rules.
  The counter and a department disagree only where a challenge needs them to. Everything
  else, a header with a blank in its name included, is read the same by both.
- `docker/nginx.conf` is the new counter. The three mistakes behind it are three ordinary
  lines: a `keepalive` towards a server that never reads a body, the WebSocket recipe in
  front of a server that speaks HTTP/2 in clear text, and `$uri` in a `proxy_pass`.
- `app/live.py` is the queue display, run by hypercorn.
- `app/pages.py` has the pages. The stamp of challenge 8 is a header whose name is different
  in every container.
- `tests/solve.py` solves all eleven over plain sockets, HTTP/2 included, and checks that
  each department falls to one kind of request and to no other.
