# Server-side template injection · Confetti

Confetti is a card studio: invitations, thank-you notes, seating cards, gift labels, a
newsletter. Every tool has one box to write in, and whatever goes in the box is pasted into the
tool's template before it is rendered. The tools were written over the years in Python, PHP,
JavaScript and Ruby, with six different template engines.

| | |
|---|---|
| App | http://127.0.0.1:8200 |
| Exploit server | http://localhost:8201 |
| Engines | Jinja2, Mako, Tornado, Twig, Nunjucks, ERB |
| Flags | `FLAG{ssti_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub ssti
```

The first build downloads a Node image and a few Debian packages, so give it a minute. Then
open the hub at http://127.0.0.1:8000 and pick **Server-side template injection**.

## How it is played

Each tool keeps the key of its printer in a file, and the tool's page says where. Find out
which engine renders the tool, then make it read you the key.

- **Probe first.** `{{7*7}}`, `${7*7}`, `<%= 7*7 %>`, `{{7*'7'}}` and something broken on
  purpose. The answers and the error messages are different for every engine.
- **You are meant to run code.** Each tool is rendered by a separate process under its own
  account, which can read its own key and nobody else's.
- **Scriptable.** `curl -s http://127.0.0.1:8200/api/TOOL --data-urlencode 'text=...'`
- **The exploit server.** `http://localhost:8201` logs every request it receives. One tool
  never shows you its output.

## Challenges

| # | Tier | Tool | Points |
|---|------|------|:------:|
| 1 | Easy | Invitation | 100 |
| 2 | Easy | Thank-you note | 100 |
| 3 | Medium | RSVP card | 200 |
| 4 | Medium | Countdown banner | 200 |
| 5 | Medium | Seating card | 200 |
| 6 | Medium | Party page | 200 |
| 7 | Medium | Gift labels | 200 |
| 8 | Hard | Signature | 300 |
| 9 | Hard | Reminder email | 300 |
| 10 | Final | Newsletter | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- The website (`app/`) only shows pages and forwards what you type. It never renders a template.
- `services/render.py` is the rendering service. Ten copies of it run on loopback ports, one
  per tool, each as its own system user (`cf_<tool>`) with its key in
  `/srv/confetti/<tool>/secret.txt` (mode 600). Twig, Nunjucks and ERB are run by that service
  as short-lived `php`, `node` and `ruby` processes of the same user.
- The engines are the real ones: Jinja2, Mako and Tornado from Debian, Twig 3.14 from its
  repository, Nunjucks from npm, ERB from Ruby's standard library.
- `tests/solve.py` solves all ten and checks that a shell in one tool reads exactly one key.
