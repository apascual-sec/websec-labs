#!/bin/bash
set -e

# ---- flags -----------------------------------------------------------------
# Flags are random per container: generated on the first start and kept across
# restarts (docker compose down + up gives you a fresh set). Pin any of them with
# F_<SLUG> in docker-compose.yml. Plain values only go where a lab hands them out;
# the submit form just gets their SHA-256 (/var/lib/websec/hashes.json).
FLAG_PREFIX=cmdi
FLAG_SLUGS="inband blindtime redirect oob bypasswords bypasschars arginject disablefunc capstone commix"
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

for slug in $FLAG_SLUGS; do file_flag "$slug"; done

# SysPanel (disable_functions lab): its flag must NOT be readable by the PHP user.
# Only the setuid helper /usr/local/bin/flagd (root) can read it — so the player is
# forced to run a command, not just file_get_contents() it.
chown root:root /flags/disablefunc.flag
chmod 600 /flags/disablefunc.flag
if [ -f /usr/local/bin/flagd ]; then
    chown root:root /usr/local/bin/flagd
    chmod 4711 /usr/local/bin/flagd      # setuid, execute-only for others
fi

# ---- writable / served areas ------------------------------------------------
# ReportGen writes output here; HookTest's collector logs here; BackupTool drops
# archives + checkpoint output here. All must be writable by www-data and served.
for d in redirect oob arginject; do
    mkdir -p "/var/www/html/u_${d}/store"
done
chown -R www-data:www-data /var/www/html/u_redirect/store \
                           /var/www/html/u_oob/store \
                           /var/www/html/u_arginject/store

exec apache2-foreground
