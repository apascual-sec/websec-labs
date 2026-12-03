#!/bin/bash
set -e

# ---- flags -----------------------------------------------------------------
# Flags are random per container: generated on the first start and kept across
# restarts (docker compose down + up gives you a fresh set). Pin any of them with
# F_<SLUG> in docker-compose.yml. Plain values only go where a lab hands them out;
# the submit form just gets their SHA-256 (/var/lib/websec/hashes.json).
FLAG_PREFIX=leak
FLAG_SLUGS="htmlsecret jsbundle obfuscated sourcemap gitexposed dsstore backups verbose phpinfo"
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

# Endpoint-based leaks print their flag from the state dir; the file/VCS-based ones
# are materialised below so they are never shipped in the image.
for slug in htmlsecret jsbundle obfuscated sourcemap verbose phpinfo; do endpoint_flag "$slug"; done

# --- DevBlog: build an exposed .git whose history holds the flag -------------
GX=/var/www/html/u_gitexposed
if [ ! -d "$GX/.git" ]; then
    cd "$GX"
    # The dir is owned by www-data but this runs as root; git 2.47+ (Debian trixie)
    # refuses to operate on it ("detected dubious ownership") unless it's marked safe.
    git config --global --add safe.directory "$GX"
    git init -q
    git config user.email "dev@devblog.local"
    git config user.name  "DevBlog"
    git config commit.gpgsign false
    printf '<?php\n// DevBlog database config\n$DB_HOST = "10.0.0.5";\n$DB_USER = "blog";\n$DB_PASS = "%s";\n' \
        "${FLAG[gitexposed]}" > config.php
    git add -A
    git commit -q -m "initial blog + db config"
    git rm -q config.php
    printf '<?php\n// DevBlog database config — secrets now from env\n$DB_HOST = "10.0.0.5";\n$DB_USER = "blog";\n$DB_PASS = getenv("DB_PASS");\n' > config.sample.php
    git add -A
    git commit -q -m "remove hardcoded db password, use env + add sample"
    cd /
fi

# --- StudioFiles: the unlinked file the .DS_Store points at ------------------
printf '%s\n' "${FLAG[dsstore]}" > /var/www/html/u_dsstore/_bk_report_final.txt

# --- LegacyPortal: the leaky config backup served as plain text --------------
cat > /var/www/html/u_backups/config.php.bak <<EOF
<?php
// LegacyPortal configuration (OLD BACKUP — do not deploy)
\$APP = [
    'name'        => 'LegacyPortal',
    'db_host'     => '10.0.0.5',
    'db_name'     => 'intranet',
    'db_user'     => 'portal',
    'db_password' => '${FLAG[backups]}',
];
EOF

chown -R www-data:www-data /var/www/html/u_gitexposed /var/www/html/u_dsstore /var/www/html/u_backups

exec apache2-foreground
