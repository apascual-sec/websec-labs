# Prototype pollution · Heirloom

Heirloom is a seed bank run by its members, and its site grew the way the bank did: ten rooms
written by different people, each a small Node program. All of them copy what a visitor sends
into objects of their own, and each does it a little differently: a card, a merge, a setting
with dots in its name, a form with brackets, the address of the page.

| | |
|---|---|
| Heirloom | http://127.0.0.1:8460 |
| Exploit server | http://localhost:8461 |
| Stack | Node.js, worker threads, EJS 3.1.6, Apache, headless Chromium |
| Flags | `FLAG{proto_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub prototype-pollution
```

Then open the hub at http://127.0.0.1:8000 and pick **Prototype pollution**.

## How it is played

- **Read the source.** Every room shows its own, one file, from the link at the bottom of its
  pages. The two pages that run in the browser have their scripts under `/assets/`.
- **A room is a JavaScript world of its own.** What you pollute in one room stays in that
  room. It also stays for everybody who visits it, until the room is restarted.
- **Restart the room** with the button at the bottom of its pages, or from the terminal:

  ```bash
  curl -X POST http://127.0.0.1:8460/curator/restart
  ```

  A room that answers strangely after an experiment is usually a room where every object now
  has a property it should not have. That is the lesson, and the button is the way back.
- **Two members follow links.** Hazel is signed in to the seed finder and Rowan to the potting
  notes. They open the page you send them on the exploit server in a real browser, go where it
  sends them, stay six seconds and leave.
- **Two rooms run other programs.** Germination and Labels have a process and a system user
  each. Their source names a vault file that nothing shows.

## Challenges

| # | Tier | Challenge | Where | Points |
|---|------|-----------|-------|:------:|
| 1 | Easy | The committee decides | `/own/` | 100 |
| 2 | Easy | Everybody is a curator | `/curator/` | 100 |
| 3 | Easy | A key every object has | `/keyring/` | 100 |
| 4 | Medium | Never again | `/constructor/` | 200 |
| 5 | Medium | The sign at the gate | `/signpost/` | 200 |
| 6 | Medium | Friday's collection | `/courier/` | 200 |
| 7 | Medium | Hazel's notes | `/finder/` | 200 |
| 8 | Hard | Rowan's bench | `/potting/` | 300 |
| 9 | Hard | Another program | `/report/` | 300 |
| 10 | Final | Three forbidden words | `/label/` | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## Reset

```bash
docker compose restart prototype-pollution
```

A restart keeps the flags and gives every room a new world.

## How it is built

- `app/rooms/*.js` are the rooms, about fifty lines each. The mistake of a challenge is in the
  file of its room, or in the script of its page (`app/public/assets/finder.js`, `potting.js`).
- `app/server.js` is the front desk. It starts a worker thread for each of eight rooms, and a
  worker thread has its own `Object.prototype`: that is what keeps a polluted room from
  bending the others, and what the restart button replaces.
- `app/exec.js` runs the two rooms that can be made to execute code, each as a process and a
  system user of its own (`hlreport`, `hllabel`). Whatever runs there can read that room's
  vault and nobody else's.
- `app/lib/kit.js` is what the rooms share: sessions, answers, the page frame. Two harmless
  gadgets live there on purpose, the status of an error and the indentation of JSON, so that
  pollution can be detected the way it is detected in the wild.
- Apache serves the static files and passes everything else on to Node. EJS 3.1.6, the last
  release with the gadget of the final, is fetched from the npm registry when the image is
  built and checked against its checksum.
- `tests/solve.py` solves all ten, two of them through the lab's browser, and checks that a
  polluted room, or a room running my code, reaches nothing of the others.
