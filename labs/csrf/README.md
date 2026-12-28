# Cross-site request forgery · Tenner

Tenner keeps the kitty for shared houses: bills, statements, trusted contacts, payments between
housemates and an operator console. It grew in three stages and each stage has its own idea of
what stops a forged request. Eleven housemates follow your link while they are signed in.

| | |
|---|---|
| App | http://127.0.0.1:8130 |
| Exploit server | http://localhost:8131 |
| Stack | PHP 8.3, Apache, SQLite, headless Chromium |
| Flags | `FLAG{csrf_xxxxxxxx}`, eleven of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub csrf
```

Then open the hub at http://127.0.0.1:8000 and pick **Cross-site request forgery**.

## How it is played

Sign up: you are a member like any other. For each challenge, write a page that makes a browser
send the request you want, store it on the exploit server and choose who to send. That person
opens your page in a real browser (Chromium), signed in to Tenner, and leaves a few seconds later.
You never see the answer to the forged request: look at what changed from your own account.

- **Three cookies.** Signing in sets `tn_session` (`SameSite=None`), `tn_pay` (`Lax`) for Tenner
  Pay and `tn_admin` (`Strict`) for the operator console. Which one guards a page decides which
  attacks can reach it.
- **Two host names on purpose.** The app is `127.0.0.1` and your server is `localhost`: for a
  browser those are different sites, so the SameSite rules apply exactly as they would between
  two domains. Use the addresses as written.
- **Your own browser.** To try a page on yourself, use Chrome, Edge, Brave or Firefox. Browsers
  that block third-party cookies (Safari, Firefox in strict mode) will stop some attacks that the
  victims' browser allows.

## Challenges

| # | Tier | Challenge | Points |
|---|------|-----------|:------:|
| 1 | Easy | The old settings page | 100 |
| 2 | Easy | Trusted contacts | 100 |
| 3 | Medium | Webhook | 200 |
| 4 | Medium | Ask to join | 200 |
| 5 | Medium | A second keeper | 200 |
| 6 | Medium | Tenner Pay | 200 |
| 7 | Hard | Send a statement | 300 |
| 8 | Hard | The API | 300 |
| 9 | Hard | Sign in | 300 |
| 10 | Hard | The new password form | 300 |
| 11 | Final | The operator console | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One container: the app, the exploit server and the victims' browser, on the same ports inside
  and outside.
- A victim signs in with a one-time ticket that runs the normal login code, so their cookies are
  exactly the ones you get.
- Every victim can only be reached through the feature their challenge is about (`door()` in
  `app/lib/bootstrap.php`). The easy forms cannot be used against the people of the hard ones.
- Forms that are not part of a challenge carry a correct token, so you can compare.
- `tests/solve.py` solves all eleven through the exploit server, and can be run again and again.

From the repository root, this solves them and submits the flags to the hub:

```bash
python3 tests/run.py csrf
```

## Reset

A restart keeps the flags and gives you a clean app and an empty exploit server:

```bash
docker compose restart csrf
```

To throw everything away, flags and progress included:

```bash
docker compose down -v
```
