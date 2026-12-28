# Host header attacks · Gantry

Gantry is a small hosting company: the bakery, the cinema and the parish council all live on
one server, behind one address. A request says which site it wants in its `Host` header, and
the server believes it. So do the portals, the health check, the edge in front and the code
that writes links into mail. Each of them trusts a different header.

| | |
|---|---|
| Gantry | http://127.0.0.1:8500 |
| Gantry Edge | http://127.0.0.1:8502 |
| Exploit server | http://localhost:8501 |
| Stack | PHP 8.3, Apache, SQLite, a reverse proxy, a mail gateway that opens links |
| Flags | `FLAG{host_xxxxxxxx}`, eleven of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub host-header
```

Then open the hub at http://127.0.0.1:8000 and pick **Host header attacks**.

## How it is played

- **The name is a header.** A browser will not send a `Host` of your choosing, so most of
  this lab is played with `curl -H 'Host: ...'`, Burp or Caido. Nothing needs `/etc/hosts`.
- **Read `/about`.** It says which names the server answers to, which headers proxies add,
  how mail leaves and what the edge does.
- **Make accounts.** The customer panel, billing, the support desk and webmail let anybody
  in. Every account has a mailbox on the site that shows each message as it was sent, source
  and all: that is how you see what a header did to a link.
- **Nobody clicks.** The mail gateway opens every link and picture in a message that points
  outside Gantry, once, as the message passes. Whatever it opens on the exploit server is in
  the server's log, with its headers.
- **curl and cookies.** curl picks cookies from a jar by the name in `Host`. When you change
  the header, pass the cookie yourself: `-b 'name=value'`.
- **Apache is strict about `Host`.** Letters, digits, dots, hyphens and a numeric port, or it
  answers 400 before the application sees anything. It does not look inside other headers.

## Challenges

| # | Tier | Challenge | Where | Points |
|---|------|-----------|-------|:------:|
| 1 | Easy | A name nobody linked to | the server, under another name | 100 |
| 2 | Easy | The control room | `/control` | 100 |
| 3 | Easy | Marta's link | `/panel` | 100 |
| 4 | Medium | Billing knows its name | `/billing` | 200 |
| 5 | Medium | The bakery's back room | `/builder` and the sites it makes | 200 |
| 6 | Medium | The health check | `/uptime` | 200 |
| 7 | Medium | After the audit | `/desk` | 200 |
| 8 | Hard | What the edge can reach | Gantry Edge | 300 |
| 9 | Hard | Only the port | `/webmail` | 300 |
| 10 | Hard | The parking register | `/`, asked for as a parked domain | 300 |
| 11 | Final | The cage around the rack | the intranet | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## Reset

```bash
docker compose restart host-header
```

A restart keeps the flags and puts the server back as it was: the accounts and sites you made
are gone, and everybody has their old password again.

## How it is built

- One Apache with four sites, told apart by port: the web server (every name, no redirect to
  a canonical one, since the name is the point), the exploit server, the edge and the back
  office, which listens on loopback and is not published.
- `app/public/index.php` picks a site from the name the request asked for and a page from
  the path. `app/lib/sites.php` has the sites, `app/lib/portals.php` the five portals, which
  share everything but `portal_address()`: the function that decides where a portal believes
  it lives when it writes a link.
- `mail_out()` in `app/lib/bootstrap.php` is the mailbox and the gateway: it stores the
  message, parses it as HTML and requests every outside address in an `a` or an `img`.
- `services/edge/` is a forty-line reverse proxy that connects to the name in `Host`;
  `services/backoffice/` is what it should never reach.
- The parking register is a SQLite file of its own, opened read-only, so the injection in it
  reads the register and nothing else.
- Passwords and the server's internal key are derived from the flags: different in every
  container, the same after a restart.
- `tests/solve.py` solves all eleven and checks that each portal believes one header only.
