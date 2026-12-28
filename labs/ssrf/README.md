# Server-side request forgery · Dogear

Dogear is a shelf for the links you mean to read. Nearly every feature starts by fetching an
address you type: previews, imports, reader view, pictures, feeds, webhooks. The request leaves
from Dogear's server, which can reach a staff wiki, a deploy API, a Redis and the cloud's
metadata service. From your machine all of those are closed.

| | |
|---|---|
| App | http://127.0.0.1:8150 |
| Exploit server | http://localhost:8151 |
| Stack | PHP 8.3, Apache, curl, Redis, SQLite |
| Flags | `FLAG{ssrf_xxxxxxxx}`, nine of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub ssrf
```

Then open the hub at http://127.0.0.1:8000 and pick **Server-side request forgery**.

## How it is played

Each challenge is one feature and one secret that only that feature can reach. Work out what the
feature refuses, then ask for the same thing in a way it does not refuse.

- **The map.** `/health` (linked in the footer) lists every service Dogear depends on, with its
  address. No port scanning is needed.
- **The exploit server.** `http://localhost:8151` is a web server of yours inside the lab. It can
  answer with any status and headers (a `302` with a `Location`, for example) and it logs every
  request it receives, headers included. For Dogear's filters it counts as a site on the internet.
- **Your own listener.** From inside the lab your machine is `host.docker.internal` (Docker
  Desktop and OrbStack), if you prefer `nc` or your own server.

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | Save a link | 100 |
| 2 | Easy | Import bookmarks | 100 |
| 3 | Medium | Reader view | 200 |
| 4 | Medium | Shelf picture | 200 |
| 5 | Medium | Follow a feed | 200 |
| 6 | Medium | Webhook | 200 |
| 7 | Hard | Image proxy | 300 |
| 8 | Hard | Old sources | 300 |
| 9 | Final | Partner logo | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One container. The web application runs under Apache; the internal services are small
  separate processes on loopback ports, run by another user, so the web application can talk to
  them and cannot read their files.
- Every Dogear component announces itself (`X-Dogear-Component`) and each internal service only
  answers the component it was built for. A secret is reachable through one feature only.
- The metadata service really is at `169.254.169.254`: the container adds that address to its
  loopback interface, which is why the compose file grants it `NET_ADMIN`.
- Redis runs without a password and with its destructive commands switched off.
- `tests/solve.py` solves all nine the intended way and checks the isolation.

From the repository root, this solves them and submits the flags to the hub:

```bash
python3 tests/run.py ssrf
```

## Reset

A restart keeps the flags and gives you a clean shelf:

```bash
docker compose restart ssrf
```

To throw everything away, flags and progress included:

```bash
docker compose down -v
```
