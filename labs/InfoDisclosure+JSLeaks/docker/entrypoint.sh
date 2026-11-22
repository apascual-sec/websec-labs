#!/bin/bash
set -e

# Endpoint-based flags come from the environment (see lib.php / docker-compose.yml).
# The file/VCS-based leaks are materialised here so they're never shipped in plaintext.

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
        "${F_GITEXPOSED:-FLAG{leak_9f0a3d51}}" > config.php
    git add -A
    git commit -q -m "initial blog + db config"
    git rm -q config.php
    printf '<?php\n// DevBlog database config — secrets now from env\n$DB_HOST = "10.0.0.5";\n$DB_USER = "blog";\n$DB_PASS = getenv("DB_PASS");\n' > config.sample.php
    git add -A
    git commit -q -m "remove hardcoded db password, use env + add sample"
    cd /
fi

# --- StudioFiles: the unlinked file the .DS_Store points at ------------------
printf '%s\n' "${F_DSSTORE:-FLAG{leak_5c71e8b4}}" > /var/www/html/u_dsstore/_bk_report_final.txt

# --- LegacyPortal: the leaky config backup served as plain text --------------
cat > /var/www/html/u_backups/config.php.bak <<EOF
<?php
// LegacyPortal configuration (OLD BACKUP — do not deploy)
\$APP = [
    'name'        => 'LegacyPortal',
    'db_host'     => '10.0.0.5',
    'db_name'     => 'intranet',
    'db_user'     => 'portal',
    'db_password' => '${F_BACKUPS:-FLAG{leak_0d3a6f92}}',
];
EOF

chown -R www-data:www-data /var/www/html/u_gitexposed /var/www/html/u_dsstore /var/www/html/u_backups

exec apache2-foreground
