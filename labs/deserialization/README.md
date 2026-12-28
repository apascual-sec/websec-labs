# Insecure deserialization · The Cloakroom

The Cloakroom gives you a ticket for your coat. The attendant remembers nothing: everything
she knows is written on the ticket, as a PHP object passed through `serialize()` and base64.
When you hand a ticket in, the hook calls `unserialize()` and gets back exactly what the
ticket describes.

| | |
|---|---|
| App | http://127.0.0.1:8320 |
| Stack | PHP 8.3, Apache, one PHP program per hook |
| Flags | `FLAG{deser_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub deserialization
```

Then open the hub at http://127.0.0.1:8000 and pick **Insecure deserialization**.

## How it is played

- **Every hook shows its code**, whole, under its form: the classes it knows and what it does
  with a ticket. A hook knows its own classes and no others.
- **Read a ticket** with `echo TICKET | base64 -d`, **write one** with
  `printf '%s' 'O:6:"Ticket":…' | base64 | tr -d '\n'`, and hand it in at `/<hook>?ticket=…`.
  The page tells you what the attendant said and what your ticket said.
- **Lengths are bytes**, and they have to be exact.
- **The keys.** Five hooks hand theirs over or keep it in `secret.txt`. The other five keep
  it in `key-….txt`, a file with a different name in every container: `ls`, then
  `cat key-*.txt`, once you can run a command.

## Challenges

| # | Tier | Hook | Points |
|---|------|------|:------:|
| 1 | Easy | The VIP rail | 100 |
| 2 | Easy | The deposit box | 100 |
| 3 | Medium | Two halves | 200 |
| 4 | Medium | The label printer | 200 |
| 5 | Medium | The receipt book | 200 |
| 6 | Medium | The bell | 200 |
| 7 | Hard | Hangers and brushes | 300 |
| 8 | Hard | Signed tickets | 300 |
| 9 | Hard | No fur | 300 |
| 10 | Final | The night porter | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- Apache serves the front page and passes each hook's address to the program of that hook:
  ten copies of `services/site.php`, each one a separate PHP process with its own system user
  (`ck_tamper`, `ck_types`, ...), its own folder under `/srv/cloakroom/` and its own key. A
  shell in one hook cannot read the key of another.
- A hook's classes and what it does with a ticket are in `services/features/<hook>.php`, and
  that file is what the page shows. Each process loads its own file only, so a class of one
  hook cannot be used against another.
- Everything is stock PHP 8.3: no trick here depends on an old version.
- `tests/solve.py` solves all ten and checks that a hook does not know another hook's classes
  or give away another hook's key.
