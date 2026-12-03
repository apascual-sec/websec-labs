# Command Injection — shellbox

A CTF-style range of **10 intentionally vulnerable** apps, each built around one
command-injection technique. Find the sink, pick the channel that gets the output back,
beat the filter, and read the lab's flag.

> Intentionally vulnerable. Run it **on loopback only** — never expose it to a network.

## Run

```bash
docker compose up --build
# open http://127.0.0.1:8082
```

Backend: PHP 8.2 + Apache (mod_php). Flags live in `/flags/<lab>.flag` (outside the web
root) — you need command execution to read them. Flags are random for every new container (`docker compose down` + `up` gives you a fresh set)
and stay the same across restarts. To pin one, set `F_<SLUG>` in `docker-compose.yml`.

## Labs

| # | App | Slug | Technique | Diff |
|---|-----|------|-----------|------|
| 1 | NetPing | `inband` | In-band OS command injection, output reflected | ● |
| 2 | DomainCheck | `blindtime` | Blind — time-based (conditional `sleep`) | ●● |
| 3 | ReportGen | `redirect` | Blind — redirect output to a web-served file | ●● |
| 4 | HookTest | `oob` | Blind — out-of-band exfil to a built-in collector | ●●● |
| 5 | WordCount | `bypasswords` | Filter bypass — spaces + blacklisted words | ●● |
| 6 | StatusBot | `bypasschars` | Filter bypass — `;` `\|` `&` blocked, newline passes | ●● |
| 7 | BackupTool | `arginject` | Argument injection (no shell) via `tar` | ●●● |
| 8 | SysPanel | `disablefunc` | PHP code exec + `disable_functions` bypass | ●●● |
| 9 | OpsConsole | `capstone` | Find the hidden param, bypass its filter (chained) | ●●● |
| 10 | ServerTools | `commix` | Textbook injection point — solve with commix | ●● |

Submit a flag on any page (or on the landing page) to mark it solved; progress is kept in
a cookie.

## Structure

```
src/
  lib.php          shared chrome + state (FLAGS, LABS, helpers)
  style.css        shared design system (per-lab accent via doc_open)
  index.php        landing + progress ring
  submit.php       flag → cookie
  u_<slug>/        one folder per lab (+ store/, log.php where needed)
docker/
  Dockerfile-side config: php.ini, app.conf, entrypoint.sh
reference/         the Command Injection notes (payload-first)
```

`php.ini` disables the OS-command functions **range-wide** (`system`, `exec`, `shell_exec`,
`passthru`, `popen`, …) — read at engine startup, so it's actually enforced. `proc_open` is
deliberately left enabled: every lab shells out through it (`run_sh()` in `lib.php`), so the
injections still work, while SysPanel forces you to notice that the obvious functions are gone.
`entrypoint.sh` seeds the flags and sets up the setuid `flagd` helper so the disable_functions
lab can't be shortcut with `file_get_contents()`. See `SOLUTIONS.md` for the intended path.
