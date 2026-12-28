# Clickjacking · Quorum

Quorum is the members' site of the Larkspur Court residents' association: the hall key, the
minutes, claims, bookings. The committee decides everything with one button, and every form
carries a token, so a page of another site cannot send it. It can show it, though, invisible,
over a button of its own. Ten committee members and residents follow links and press what a
page tells them to.

| | |
|---|---|
| Quorum | http://127.0.0.1:8480 |
| Suggestion box | http://127.0.0.1:8482 |
| Exploit server | http://localhost:8481 |
| Stack | PHP 8.3, Apache, SQLite, headless Chromium |
| Flags | `FLAG{clickjack_xxxxxxxx}`, ten of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub clickjacking
```

Then open the hub at http://127.0.0.1:8000 and pick **Clickjacking**.

## How it is played

- **Join as a resident.** Every form of Quorum is yours to look at, so you can see where its
  button is. Pressing it is for the committee member it belongs to: `/committee` lists them
  and `/about` says how the site is put together.
- **Write a page, send somebody to it.** Store a page on the exploit server and pick who
  opens it. They are signed in, they use a real browser (Chromium, a window 1280 wide) and
  they press every button of the page whose label starts with `Click`, top to bottom, a
  second and a half apart. Nothing else: they do not type, drag or read the small print.
- **Two of them are different.** Wren clicks once, anywhere in the window, and only if she is
  still on your page. Ilya also double-clicks the `Click` button of a window your page
  opened. A pop-up is drawn where its `left` and `top` say, with 60 pixels of bar above its
  page, as in a desktop Chrome.
- **Use Chrome or Chromium to build.** Open your page from the exploit server in the browser
  where you are signed in to Quorum, with the frame at `opacity: .4`. Firefox and Safari keep
  cookies out of frames of another site, so there the frame shows the sign-in page.
- **Pixels are pixels.** Quorum is laid out in fixed pixels from the left edge: a button is
  in the same place in a window and in a frame of any size, with any font.

## Challenges

| # | Tier | Challenge | Where | Points |
|---|------|-----------|-------|:------:|
| 1 | Easy | The hall key | `/keys/lend` | 100 |
| 2 | Easy | The closed minutes | `/minutes/share` | 100 |
| 3 | Easy | On the list | `/bulletin/list` | 100 |
| 4 | Medium | The armband | `/committee/roles` | 200 |
| 5 | Medium | Are you sure? | `/claims/approve` | 200 |
| 6 | Medium | The locksmith's number | `/address-book` | 200 |
| 7 | Hard | Wherever she likes | `/bookings/approve` | 300 |
| 8 | Hard | A seat at the table | `/office/observers` | 300 |
| 9 | Hard | A personal touch | the suggestion box | 300 |
| 10 | Final | The association's vote | `/office/delegate` | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## Reset

```bash
docker compose restart clickjacking
```

A restart keeps the flags and puts both sites back as they were: your account, your notices
and everything the committee was made to hand out are gone.

## How it is built

- `app/` is Quorum. `app/lib/pages.php` has every page; most are the same card, drawn by
  `action_card()` in `app/lib/bootstrap.php`: a sentence about a member and one button.
  Anybody signed in may look, `only()` decides who may press, `checked()` wants the form token.
- `app/public/index.php` sets what each part of the site says about frames: nothing, the old
  `ALLOW-FROM`, `DENY` with `frame-ancestors 'none'`, or `SAMEORIGIN`.
- One session, two cookies: `qm_session` is `SameSite=None` and guards the members' site,
  `qm_office` is `Lax` and guards `/office`.
- `services/box/` is the suggestion box, on another port and so another origin: a script that
  runs there cannot read Quorum.
- The people are in `victims.php`. Their hands are in `kit/victim/victim.py`: `press` finds
  the buttons that say Click and clicks the middle of each with a real mouse event, so the
  click goes to whatever is on top; `point` is Wren; `dblpress` is Ilya, with the first press
  on the window in front and the rest on whatever is under the same point of the screen.
- `tests/solve.py` solves all ten through the lab's own browser, then sends each person a
  page that should not work and checks that it did not.
