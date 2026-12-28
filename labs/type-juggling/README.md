# PHP type juggling · Close Enough

Close Enough is a quiz show. Every round asks for an answer you have no way of knowing: a word
in a sealed envelope, a code texted to somebody else, the producer's password. The machine
that marks the answers is written in PHP and shows its code under every question.

| | |
|---|---|
| App | http://127.0.0.1:8340 |
| Stack | PHP 8.3, Apache |
| Flags | `FLAG{juggle_xxxxxxxx}`, nine of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub type-juggling
```

Then open the hub at http://127.0.0.1:8000 and pick **PHP type juggling**.

## How it is played

- **You do not need the right answer.** You need an answer the code takes for the right one.
- **Every round shows its code.** `secret()` is something only the studio knows, `prize()` is
  the flag.
- **It is PHP 8.3.** Some tricks from older write-ups are gone (`0 == "abc"` is false now).
  The rounds only use what still works.
- **Types.** A form field is text, or an array. JSON can also carry numbers, `true`, `false`
  and `null`.
- Answers are POSTed to `/round/<name>`. With `Accept: application/json` the host answers in
  JSON. Only the last round needs a script.

## Challenges

| # | Tier | Round | Points |
|---|------|-------|:------:|
| 1 | Easy | The secret word | 100 |
| 2 | Easy | Phone a friend | 100 |
| 3 | Medium | The lost answer | 200 |
| 4 | Medium | Seats in the studio | 200 |
| 5 | Medium | Stage names | 200 |
| 6 | Medium | A new answer every time | 200 |
| 7 | Hard | The producer's door | 300 |
| 8 | Hard | The tie-break | 300 |
| 9 | Final | The jackpot | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- One PHP application (`app/`). Each round is a file of a dozen lines in `app/rounds/`, with
  one function, `play()`, and that file is what the page shows.
- What only the studio knows (the word, the pepper, the producer's password, the jackpot key)
  is derived from the flags on every start: different in every container, the same after a
  restart.
- The jackpot key is chosen at start so that the first ticket that wins is between 1,500 and
  6,000: far enough to need a loop, near enough to finish in under a minute with curl.
- `tests/solve.py` solves all nine and checks that the usual suspects (arrays, `0`, `true` in
  the wrong round) win nothing.
