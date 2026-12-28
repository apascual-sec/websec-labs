# Insecure direct object references · Pawprint

Pawprint is the client portal of a veterinary clinic. Clients find their invoices, vaccination
certificates, lab results, prescriptions and visit notes there, and every one of those records
is addressed by something: a number, a file name, a hash, a cookie, a random identifier.
Twenty-six clients have records in it. You are the twenty-seventh.

| | |
|---|---|
| App | http://127.0.0.1:8170 |
| Stack | PHP 8.3, Apache, SQLite |
| Flags | `FLAG{idor_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub idor
```

Then open the hub at http://127.0.0.1:8000 and pick **Insecure direct object references**.

## How it is played

Register. Your account comes with one of everything, so that you can see how your own records
are addressed. Then ask for somebody else's.

- **Two accounts.** Register a second one whenever you want to see what a neighbour's record
  looks like from the inside. It is how this class of bug is tested in real work.
- **A refusal is information.** Some pages do check the owner. A 403 for a record that exists
  and a 404 for one that does not tell you which numbers are worth asking for in another way.
- **Loops.** Several challenges need a sweep of a few dozen or a few hundred values. The hints
  in guided mode include a `curl` loop for each; ffuf or Burp Intruder do the same.
- **The API.** Three pages are drawn from `/api/v2/`, described at `/developers`.

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | Somebody else's invoice | 100 |
| 2 | Easy | Travel papers | 100 |
| 3 | Medium | A private reference | 200 |
| 4 | Medium | Today's care plan | 200 |
| 5 | Medium | For the pharmacy | 200 |
| 6 | Medium | The kennel door | 200 |
| 7 | Hard | Past the gateway | 300 |
| 8 | Hard | Visit notes | 300 |
| 9 | Hard | Pet of the month | 300 |
| 10 | Final | Bill to | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One PHP application (`app/`) with a SQLite database that is rebuilt on every start. The
  clinic's records are the same every time; flags and card identifiers are new for every
  container.
- Queries are prepared and output is encoded throughout: there is no injection to find. Each
  challenge is one place where the code forgets to ask whose record it is, and every other way
  to that record does ask.
- Each flag lives in a different kind of record (an invoice note, a care plan, a billing
  profile…), so one bug opens one flag.
- `tests/solve.py` solves all ten the intended way and checks the doors that must stay shut.
