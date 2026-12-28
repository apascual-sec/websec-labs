# Access control · Callsheet

Callsheet is the crew portal of the Lantern Theatre. It has five roles (volunteer, crew, stage
manager, finance, director), clearance levels, and a gateway at the front door that blocks some
paths and signs the directors in. You join as a volunteer.

| | |
|---|---|
| App | http://127.0.0.1:8180 |
| Stack | PHP 8.3, Apache, SQLite |
| Flags | `FLAG{bac_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub access-control
```

Then open the hub at http://127.0.0.1:8000 and pick **Access control**.

## How it is played

Ten rooms are closed to a volunteer. Get into each one without becoming anybody else: there are
no passwords to guess and nobody to trick.

- **Read the refusals.** Each one says something: the status code, the headers, whether the
  page looks like the portal or like a bare proxy error, and the sentence it gives you.
- **Read what the browser was sent.** `/robots.txt`, `/assets/app.js` and the handbook describe
  rooms and steps that are not on your menu.
- **Leave the browser.** Headers, verbs and bodies are easier to change in `curl` or in a proxy.

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | The page nobody links to | 100 |
| 2 | Easy | The rota desk | 100 |
| 3 | Medium | The props store | 200 |
| 4 | Medium | Payroll | 200 |
| 5 | Medium | The lighting desk | 200 |
| 6 | Medium | The till | 200 |
| 7 | Hard | The vault | 300 |
| 8 | Hard | The green room | 300 |
| 9 | Hard | The company list | 300 |
| 10 | Final | The directors' office | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One PHP application (`app/`) with a SQLite database rebuilt on every start.
- `app/public/index.php` plays two parts, one after the other: the gateway (a path rule and a
  header it strips) and the portal behind it. In a real deployment they would be two programs,
  and the bugs of challenges 7 and 10 live in the gap between them.
- Each room is guarded by a different attribute (a cookie, the clearance, the role, the address,
  a header), so one bug opens one room. Promotion can only grant `crew`, the profile API cannot
  write the role, and the forged cookie is only read by the rota desk.
- `tests/solve.py` solves all ten the intended way and checks that a volunteer with every forged
  header and cookie at once still cannot open the rooms that are properly locked.
