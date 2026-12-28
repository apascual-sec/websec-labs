---
title: Information disclosure — Reference
brand: Information <span>disclosure</span>
tagline: Information disclosure reference · by where the site leaks
sub: Read everything the server sends, and ask for everything it mentions
---
A practical reference for finding what a web application gives away without being attacked:
in its pages, its scripts, its headers, its errors and the files left next to it. Use only on
systems you are authorized to test.

# Workflow

```
1. Read the source of every page, not the page: comments, hidden fields, inline data.
2. Read every script, beautified. Look for addresses, keys and features that are switched off.
3. Ask for the usual places: robots.txt, sitemap.xml, .git/HEAD, .env, backups, source maps.
4. Look at the headers of every kind of answer: pages, API, errors, redirects.
5. Break things on purpose: wrong types, missing fields, long values, other methods.
6. Compare what a page shows with what the API behind it sends.
7. Write down every address, name, key and version. One leak is often the key to another.
```

# The page {#the-page}

```bash
curl -s http://TARGET/ | grep -n -iE '<!--|TODO|FIXME|hidden|token|key|secret|pass|api|debug|staging|internal'
curl -s http://TARGET/ | grep -oE '(href|src|action)="[^"]+"' | sort -u
```

| Where | What turns up |
|---|---|
| HTML comments | notes between developers, old links, credentials "for testing" |
| `<input type="hidden">` | ids, roles, prices, feature switches |
| inline `<script>` (`window.__CONFIG__`, `__NEXT_DATA__`, `__INITIAL_STATE__`) | the whole state of the page, with fields that are never drawn |
| `data-` attributes | ids and addresses for the scripts |
| `<meta name="generator">` | product and version |

# The usual places {#the-usual-places}

```
/robots.txt   /sitemap.xml   /.well-known/security.txt   /humans.txt   /crossdomain.xml
/.git/HEAD    /.svn/entries  /.hg/   /.DS_Store   /.env   /.htpasswd   /.npmrc   /composer.json   /package.json
/backup.zip   /site.tar.gz   /db.sql   /dump.sql   /config.php.bak   /config.php~   /config.old   /.config.php.swp
/phpinfo.php  /info.php   /server-status   /actuator/env   /debug   /_profiler   /swagger.json   /openapi.json   /graphql
```

`robots.txt` is a list of what the owner would rather not have found. A folder with no index
page may list its files. A copy of a source file under another extension is sent as text:

```bash
for e in .bak '~' .old .orig .save .swp .txt .1 .2026; do
  printf '%-8s %s\n' "$e" "$(curl -s -o /dev/null -w '%{http_code}' "http://TARGET/config.php$e")"
done
ffuf -u http://TARGET/FUZZ -w /usr/share/seclists/Discovery/Web-Content/common.txt -mc 200,301,403
```

# The scripts {#the-scripts}

```bash
curl -s http://TARGET/ | grep -oE 'src="[^"]+\.js"' | cut -d'"' -f2          # every script of the page
curl -s http://TARGET/assets/app.min.js | js-beautify - | less
curl -s http://TARGET/assets/app.min.js | grep -oE '"/[a-zA-Z0-9_/.-]+"' | sort -u           # addresses
curl -s http://TARGET/assets/app.min.js | grep -oiE '(api[_-]?key|token|secret|bearer|passw)[^,;]{0,60}'
```

Look for: API keys, addresses that no page links to, features behind a switch, comments,
roles and permissions checked in the browser, internal host names.

Source maps hold the original files, comments included, and often files the bundler left out:

```bash
curl -s http://TARGET/assets/app.min.js | tail -1                 # //# sourceMappingURL=app.min.js.map
curl -s http://TARGET/assets/app.min.js.map | jq -r '.sources[]'
curl -s http://TARGET/assets/app.min.js.map | jq -r '.sourcesContent[]'
```

No pointer in the script? Ask for `<script>.map` anyway.

# Headers {#headers}

```bash
curl -s -i http://TARGET/api/whatever | sed -n '1,/^\r$/p'
```

| Header | Says |
|---|---|
| `Server`, `X-Powered-By`, `X-AspNet-Version`, `X-Generator` | product and version |
| `X-Debug-Token`, `X-Debug-Token-Link` | Symfony's profiler is on: open the link |
| `X-Backend-Server`, `Via`, `X-Served-By`, `X-Cache` | what is behind the proxy |
| `Set-Cookie` names (`PHPSESSID`, `JSESSIONID`, `laravel_session`) | the framework |
| `Location` of a redirect | internal names and ports |
| `Access-Control-Allow-Origin`, `Content-Security-Policy` | other hosts the site trusts |

# Errors {#errors}

Make the application do something its authors did not plan for, and read the answer.

```
?id[]=1                       an array where a string is expected (PHP, Express, Rails)
?id=                          empty      ?id=abc   the wrong type      ?id=99999999999999999999
{"id": {"a": 1}}  {"id": null}  truncated JSON:  {"id":
a missing parameter, a missing header, another method (PUT, DELETE, OPTIONS), another Content-Type
a path that does not exist:   /api/v1/nothing   /index.php/x   /%
```

A verbose error gives the stack (paths, file names, framework and version), the query that
failed, and sometimes the settings or the environment. Debug pages to recognise: Laravel
Ignition, Symfony profiler, Django's yellow page, Werkzeug's console, Spring's Whitelabel
page with `trace`, Rails' `better_errors`.

# The API {#the-api}

```bash
curl -s http://TARGET/api/v1/crew | jq .
curl -s http://TARGET/api/v1/crew | jq '.. | objects | keys' | sort -u            # every field name
```

The page draws three fields and the API sends thirty. Look for: e-mail addresses, password
hashes, tokens, internal ids, roles, links to other endpoints, fields named `debug`,
`internal`, `notes`. Also ask for the documentation: `/swagger.json`, `/openapi.json`,
`/api-docs`, `/graphql` (introspection).

# Git {#git}

```bash
curl -s http://TARGET/.git/HEAD                    # "ref: refs/heads/main" means it is there
git-dumper http://TARGET/.git ./loot               # walks it for you, listing or no listing
```

By hand, with nothing but curl and git:

```bash
mkdir loot && cd loot && git init -q .
get()  { mkdir -p .git/objects/${1:0:2}; curl -s -f -o .git/objects/${1:0:2}/${1:2} http://TARGET/.git/objects/${1:0:2}/${1:2}; }
walk() { get "$1" || return
         case "$(git cat-file -t "$1")" in
           commit) for h in $(git cat-file -p "$1" | awk '$1=="tree"||$1=="parent"{print $2}'); do walk $h; done ;;
           tree)   for h in $(git cat-file -p "$1" | awk '{print $3}'); do walk $h; done ;;
         esac; }
H=$(curl -s http://TARGET/.git/refs/heads/main); walk $H
```

Then read the history, not the files:

```bash
git log --oneline $H
git log -p $H | grep -n -iE 'secret|passw|token|key'
git log -S 'secret' --all                          # commits that added or removed the word
git show <commit>:config.php
gitleaks detect -s . ;  trufflehog git file://.
```

Also: `.git/config` (remote addresses, sometimes with credentials), `.git/logs/HEAD` (every
commit hash), `stash`, `packed-refs`. Other leftovers of the same kind: `.svn/`, `.hg/`,
`.DS_Store` (the names of the files in a folder), `.env`.

# Chaining {#chaining}

A leak that is useless alone is often one of the three things another door needs.

| You have | Look for |
|---|---|
| how a token is built (a source map, a repository) | the secret it is built with: environment dumps, health checks, `.env`, error pages |
| a secret | where it is used: scripts, API documentation, headers |
| a list of users or ids | a login, a reset, a cookie that only needs the id |
| a version number | its known vulnerabilities |
| an internal host name | SSRF, virtual hosts, other subdomains |

```bash
printf 'ID:%s' "$(printf 'ID:SALT' | openssl sha1 -r | cut -d' ' -f1)" | base64 | tr -d '\n'       # rebuilding a token the way the code does
```

Places where the environment shows up: `phpinfo()`, `/actuator/env`, `/debug/vars`,
`/healthz?full=1` and friends, error pages, `/proc/self/environ` through a file read.

# Reporting and fixing

- Report what was exposed, where, and what it gave access to. Never paste live secrets into a report: show the first characters.
- Everything that was exposed has to be changed, not only hidden: keys in a repository's history stay there.
- Deploy a build, not the working folder. Deny dot-files and backup extensions at the web server.
- No source maps, debug pages, profilers or verbose health checks in production.
- Return from the API only the fields the page needs. Never trust the browser to hide the rest.
