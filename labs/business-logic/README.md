# Business logic and race conditions · Saturday Market

Saturday Market has ten stalls. A market card gives you 10.00 tokens to spend at each one, and
each stall has a special that costs more than that. There is no injection here and nobody to
impersonate: every stall has a rule that does not say what its owner meant.

| | |
|---|---|
| App | http://127.0.0.1:8230 |
| Stack | PHP 8.3, Apache, SQLite |
| Flags | `FLAG{logic_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub business-logic
```

Then open the hub at http://127.0.0.1:8000 and pick **Business logic and race conditions**.

## How it is played

Buy the special of each stall with the tokens you have. The flag is a note from the
stallholder, printed on the receipt of any paid order that includes the special.

- **Watch your tokens**, not the messages. The purse is on every stall's page.
- **One purse per stall.** Tokens earned at the bakery cannot be spent at the florist.
- **Start again** whenever you like: the link on each stall gives you 10.00 back and empties
  the basket there.
- **Two stalls are races.** They need requests that arrive together. `xargs -P`, two `curl`
  commands with one in the background, or Burp's *Send group in parallel* are enough.

## Challenges

| # | Tier | Stall | Points |
|---|------|-------|:------:|
| 1 | Easy | The Bee's Knees | 100 |
| 2 | Easy | Roots & Shoots | 100 |
| 3 | Medium | Curd Nerds | 200 |
| 4 | Medium | Loose Leaf | 200 |
| 5 | Medium | Rise & Shine | 200 |
| 6 | Medium | Net Gains | 200 |
| 7 | Hard | Prime Cuts | 300 |
| 8 | Hard | Second Crack | 300 |
| 9 | Hard | Stem & Petal | 300 |
| 10 | Final | Cork & Barrel | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One PHP application (`app/`) with a SQLite database rebuilt on every start. `app/lib/market.php`
  has every stall's rules: each flaw is a line or two.
- Money is whole cents. Taking payment is one atomic statement, so a purse never goes below
  zero by accident: the two races are deliberate, with a pause where a real shop would be
  calling a bank or a printer.
- A stall's special is only "bought" when it is on a paid or shipped order of that stall, and
  wallets are per stall, so each flag has to be earned where it lives.
- `tests/solve.py` solves all ten, races included, and checks that one stall's trick does not
  work at another.
