#!/bin/bash
set -e

# ---- flags -----------------------------------------------------------------
# Flags are random per container: generated on the first start and kept across
# restarts (docker compose down + up gives you a fresh set). Pin any of them with
# F_<SLUG> in docker-compose.yml. Plain values only go where a lab hands them out;
# the submit form just gets their SHA-256 (/var/lib/websec/hashes.json).
FLAG_PREFIX=upload
FLAG_SLUGS="clientside contenttype extension magic traversal htaccess ssrfpdf svgxxe race zipslip putdav"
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

for slug in clientside contenttype extension magic traversal htaccess svgxxe race zipslip putdav; do
    file_flag "$slug"
done
endpoint_flag ssrfpdf       # printed by the internal page the SSRF reaches

# ---- writable upload areas --------------------------------------------------
for d in clientside contenttype extension magic traversal htaccess ssrfpdf svgxxe race zipslip; do
    mkdir -p "/var/www/html/u_${d}/store"
done
mkdir -p /var/www/html/u_zipslip/store/extract
mkdir -p /var/www/html/u_putdav/files
chown -R www-data:www-data /var/www/html/u_*
# the traversal lab's theme file must be overwritable by the web user
chmod 664 /var/www/html/u_traversal/theme/skin.php || true

exec apache2-foreground
