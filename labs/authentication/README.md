# Authentication and sessions · The Ferryman

The Ferryman is a small hotel whose back office is ten separate systems: the Wi-Fi controller,
the rota, housekeeping, the cellar, the front desk, the safe room, the rowing club's lounge,
bookings, payroll and the manager's office. Each has its own login, and each login has its own
weakness.

| | |
|---|---|
| App | http://127.0.0.1:8220 |
| Exploit server | http://localhost:8221 |
| Stack | PHP 8.3, Apache, SQLite |
| Flags | `FLAG{auth_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub authentication
```

Then open the hub at http://127.0.0.1:8000 and pick **Authentication and sessions**.

## How it is played

Take a key from the rack. The page of each door says what is known about that system: who has
an account, what happens after the password, how passwords are reset. Behind each door one
account matters. Get in as that account.

- **Guessing is in scope**, with one list: [`wordlists/passwords.txt`](wordlists/passwords.txt),
  a hundred very common passwords. Nothing here needs rockyou.
- **User names** come from the hotel's own pages (`/team`, the members' board).
- **The exploit server** on `http://localhost:8221` logs every request it receives. One door
  needs it.
- Each system has its own accounts. A password found at one door opens no other.

## Challenges

| # | Tier | Door | Points |
|---|------|------|:------:|
| 1 | Easy | Wi-Fi controller | 100 |
| 2 | Easy | Staff rota | 100 |
| 3 | Medium | Housekeeping | 200 |
| 4 | Medium | Wine cellar | 200 |
| 5 | Medium | Front desk | 200 |
| 6 | Hard | Safe room | 300 |
| 7 | Medium | Members' lounge | 200 |
| 8 | Hard | Bookings desk | 300 |
| 9 | Hard | Payroll | 300 |
| 10 | Final | Manager's office | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One PHP application (`app/`), one table of accounts with a `door` column, one session cookie
  per door (`fm_<door>`). Everything is rebuilt on every start.
- `app/lib/doors.php` has the whole of the logic, one small piece per door. Read it after you
  finish: each bug is two or three lines.
- Housekeeping hashes with bcrypt cost 10, which is what makes its timing visible. The others
  use a lower cost so that guessing stays quick.
- The "mail gateway" of the payroll door is a function that fetches the link of the reset
  email, as link scanners do.
- `tests/solve.py` solves all ten and checks that no password or session opens a second door.
