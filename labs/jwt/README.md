# JSON Web Tokens · Gatefold

Gatefold is a record club that grew one room at a time: a listening room, a swap shelf, a shop,
a pressing plant, a radio show. Each room hands every member a signed pass (a JWT) and has a
staff door that opens for a pass whose `role` is `staff`. Each room was written by somebody
else, and checks its passes in its own way.

| | |
|---|---|
| App | http://127.0.0.1:8190 |
| Exploit server | http://localhost:8191 |
| Stack | PHP 8.3, Apache, OpenSSL, SQLite |
| Flags | `FLAG{jwt_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub jwt
```

Then open the hub at http://127.0.0.1:8000 and pick **JSON Web Tokens**.

## How it is played

Join the club, open a room and ask for a pass. The room page shows the token and what is inside
it. Make a pass that says `staff` and knock on the staff door with it:

```bash
curl -H "Authorization: Bearer $PASS" http://127.0.0.1:8190/api/ROOM/staff
```

- **The door talks.** A refusal says which check failed: the number of parts, the algorithm,
  the key lookup, the signature. Send broken passes on purpose.
- **`forge.py`.** A small script in this folder that builds tokens with the standard library
  (and `openssl` for RSA). `python3 labs/jwt/forge.py --help`. jwt_tool, Burp's JWT Editor and
  jwt.io work too.
- **The exploit server.** `http://localhost:8191` hosts files for you and logs the requests it
  gets. One room needs it.
- Signing keys are made again on every start, so ask for a new pass after a restart.

## Challenges

| # | Tier | Room | Points |
|---|------|------|:------:|
| 1 | Easy | Listening room | 100 |
| 2 | Easy | Swap shelf | 100 |
| 3 | Medium | Mailing list | 200 |
| 4 | Medium | Shop | 200 |
| 5 | Medium | Archive | 200 |
| 6 | Hard | Pressing plant | 300 |
| 7 | Hard | Box office | 300 |
| 8 | Hard | Radio | 300 |
| 9 | Hard | Tour bus | 300 |
| 10 | Final | Backstage | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- `app/lib/jwt.php` has the primitives (base64url, HMAC, RSA, JWK to PEM). `app/lib/rooms.php`
  has one `case` per room: how it writes a pass and how it checks one. Read it after you finish.
- Every room has its own secret or key pair, made at start-up, so a pass forged for one room
  opens no other. The pressing plant's key table is in a database of its own: its SQL
  injection cannot reach the flags.
- The club key signs backstage passes and fan club badges. That is the point of the final.
- `tests/solve.py` solves all ten with nothing but the Python standard library, RSA signature
  included, and checks that no forged pass opens a second room.
