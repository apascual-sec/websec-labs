# Command injection · Nightshift

Nightshift is the toolbox of a platform team's on-call engineer: eleven small tools that check
a site, search a log, look up an address or back up a folder. Each one does its job by running
one command on the server, with what you typed somewhere in that command.

| | |
|---|---|
| App | http://127.0.0.1:8240 |
| Exploit server | http://localhost:8241 |
| Stack | PHP 8.3, Apache, `/bin/sh` (dash), curl, tar, grep |
| Flags | `FLAG{cmdi_xxxxxxxx}`, eleven of them |

## Start it

From the repository root:

```bash
docker compose up -d --build hub command-injection
```

Then open the hub at http://127.0.0.1:8000 and pick **Command injection**.

## How it is played

Every tool runs in its own folder, under its own account, with a key in `secret.txt`. Make each
tool run a command of yours and read its key.

- **A relative path is enough.** The key is in the folder the tool runs in: `cat secret.txt`.
- **It is dash, not bash.** `/bin/sh` here has no brace expansion, no `$'...'` and no `<<<`.
- **Some tools show nothing.** Four of them never print what your command says: the answer has
  to come out through a yes or no, a file, or a request to the exploit server.
- **Everything is scriptable.** `curl -s http://127.0.0.1:8240/api/TOOL --data-urlencode 'field=value'`
  answers in JSON. The page of each tool shows its own command.

## Challenges

| # | Tier | Tool | Points |
|---|------|------|:------:|
| 1 | Easy | Is it up? | 100 |
| 2 | Easy | Search the access log | 100 |
| 3 | Medium | Reverse lookup | 200 |
| 4 | Medium | Does it resolve? | 200 |
| 5 | Medium | Weekly report | 200 |
| 6 | Hard | Test a webhook | 300 |
| 7 | Medium | Word count | 200 |
| 8 | Medium | Disk usage | 200 |
| 9 | Hard | Back up folders | 300 |
| 10 | Hard | Restart a service | 300 |
| 11 | Final | Label printer | 500 |

The technique behind each one is in the hub once you solve it, and in [`SOLUTIONS.md`](SOLUTIONS.md)
if you get stuck.

## How it is built

- The website (`app/`) never runs a command. It passes what you typed to the service of the
  tool: eleven copies of `services/tool.php`, each one a separate process with its own system
  user (`ns_check`, `ns_quoted`, ...), its own folder under `/srv/nightshift/` and its own key,
  readable by that user only. A shell in one tool cannot read the key of another.
- `services/tool.php` has every tool's command line: each flaw is a line or two. Ten tools go
  through `/bin/sh`; the backup tool starts `tar` directly, with no shell at all.
- A tool that stops answering is started again by the entrypoint within a second.
- The exploit server is the shared one from `kit/`: it logs every request it receives, which
  is all the webhook challenge needs.
- `tests/solve.py` solves all eleven and checks that a command run by one tool reads its own
  key and no other.

This lab replaces the command injection module of the first version of the project.
