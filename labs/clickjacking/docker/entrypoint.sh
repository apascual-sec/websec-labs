#!/bin/bash
# Quorum start-up: deal the flags, put the suggestion box next to the members' site, rebuild
# the records of both and start the browser of the people who follow links.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags clickjacking app clickjack \
    overlay header prefill buster confirm routes anywhere sameorigin script double
client_setup clickjacking Quorum 8480 8481

# The suggestion box is a site of its own, on its own port: another origin for the browser.
BOX_URL="${BOX_URL:-http://127.0.0.1:8482}"
printf 'Listen 8482\n' >> /etc/apache2/ports.conf
cat >> /etc/apache2/sites-available/000-default.conf <<VHOSTS

<VirtualHost *:8482>
    DocumentRoot /opt/lab/services/box/public
    <If "%{HTTP_HOST} != '${BOX_URL#http://}'">
        Redirect 307 / $BOX_URL/
    </If>
    <Directory /opt/lab/services/box/public>
        Options -Indexes
        AllowOverride None
        Require all granted
        FallbackResource /index.php
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/box-error.log
    CustomLog \${APACHE_LOG_DIR}/box-access.log combined
</VirtualHost>
VHOSTS

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" APP_URL="$APP_URL" BOX_URL="$BOX_URL" EXPLOIT_URL="$EXPLOIT_URL" php /opt/lab/docker/seed.php

client_victim_start
echo "[clickjacking] Quorum on $APP_URL, suggestion box on $BOX_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
