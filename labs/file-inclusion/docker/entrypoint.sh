#!/bin/bash
set -e

# ---- flags -----------------------------------------------------------------
# Flags are random per container: generated on the first start and kept across
# restarts (docker compose down + up gives you a fresh set). Pin any of them with
# F_<SLUG> in docker-compose.yml. Plain values only go where a lab hands them out;
# the submit form just gets their SHA-256 (/var/lib/websec/hashes.json).
FLAG_PREFIX=inclusio
FLAG_SLUGS="load download lang docs render audit plugins theme"
STATE=/var/lib/websec
SEED="$STATE/.seed"                       # root-only copy of the plain values
mkdir -p /flags "$STATE/flags" "$SEED"
chmod 755 /flags "$STATE" "$STATE/flags"
chmod 700 "$SEED"
declare -A FLAG
hashes=""
for slug in $FLAG_SLUGS; do
    var="F_${slug^^}"
    val="${!var:-}"
    [ -n "$val" ] || val="$(cat "$SEED/$slug" 2>/dev/null || true)"
    [ -n "$val" ] || val="FLAG{${FLAG_PREFIX}_$(od -An -N4 -tx1 /dev/urandom | tr -d ' \n')}"
    printf '%s' "$val" > "$SEED/$slug"
    chmod 600 "$SEED/$slug"
    FLAG[$slug]="$val"
    hashes+="${hashes:+,}\"$slug\":\"$(printf '%s' "$val" | sha256sum | cut -d' ' -f1)\""
    unset "$var"                          # keep plain flags out of Apache's environment
done
printf '{%s}\n' "$hashes" > "$STATE/hashes.json"
chmod 644 "$STATE/hashes.json"

# A flag the player has to read from disk (code execution / file read).
file_flag ()     { printf '%s\n' "${FLAG[$1]}" > "/flags/$1.flag";       chmod 644 "/flags/$1.flag"; }
# A flag the lab's own endpoint prints once it's reached the right way.
endpoint_flag () { printf '%s\n' "${FLAG[$1]}" > "$STATE/flags/$1.flag"; chmod 644 "$STATE/flags/$1.flag"; }

# Read-only labs: the flag is a file the inclusion has to reach.
for slug in load download lang docs; do file_flag "$slug"; done

# Template Gallery: the flag sits in a PHP config that include() executes, so the player
# has to read its source (php://filter) instead.
cat > /var/www/html/render/config.php <<CFG
<?php
// Internal configuration for the template engine — not meant to be exposed.
// include() executes this file, so the value below never reaches the page.
\$config = [
    'cache_dir' => '/tmp/tpl',
    'db_user'   => 'render',
    'db_pass'   => 'r3nder-pool',
    'flag'      => '${FLAG[render]}',
];
CFG
chown www-data:www-data /var/www/html/render/config.php

# The two RCE labs read their flag from the process environment, so the only way to
# get them is to actually run a command (echo $RCE_FLAG / echo $RFI_FLAG).
export RCE_FLAG="${FLAG[plugins]}" RFI_FLAG="${FLAG[theme]}"

# Debian locks /var/log/apache2 to root:adm (0750); the PHP user (www-data) must be able
# to read the logs for the read-log and log-poisoning labs. Loosen it for the lab only.
mkdir -p /var/log/apache2
chmod 755 /var/log/apache2

# Seed the audit lab's log with a leaked session token.
cat > /var/log/apache2/audit.log <<LOG
10.0.0.9 - - [21/Nov/2026:09:41:02 +0000] "GET /assets/app.js HTTP/1.1" 200 1810 "-" "Mozilla/5.0"
10.0.0.9 - admin [21/Nov/2026:09:41:17 +0000] "GET /login?user=admin&token=${FLAG[audit]} HTTP/1.1" 302 0 "-" "curl/8.4.0"
10.0.0.9 - - [21/Nov/2026:09:41:20 +0000] "GET /dashboard HTTP/1.1" 200 2044 "-" "Mozilla/5.0"
LOG

# php:8.2-apache ships access.log as a symlink to /dev/stdout. That sends logs to
# the container's stdout and makes the file unreadable via LFI, which breaks the
# log-poisoning lab. Replace it with a real file Apache can append to and PHP can read.
rm -f /var/log/apache2/access.log
touch /var/log/apache2/access.log
chmod 644 /var/log/apache2/*.log

exec apache2-foreground
