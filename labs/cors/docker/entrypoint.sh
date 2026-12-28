#!/bin/bash
# Pigeonpost start-up: deal the flags, rebuild the database, start the victim's browser.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags cors app cors reflect jsonp null prefix internal team export status
client_setup cors Pigeonpost 8140 8141

# Two more services next to the dashboard: the status page, published like the rest, and the
# delivery agent, which only answers on loopback inside the container. Nothing publishes 8149.
printf 'Listen 8142\nListen 127.0.0.1:8149\n' >> /etc/apache2/ports.conf
cat >> /etc/apache2/sites-available/000-default.conf <<'VHOSTS'

<VirtualHost *:8142>
    DocumentRoot /srv/app/status/public
    <Directory /srv/app/status/public>
        Options -Indexes
        AllowOverride None
        Require all granted
        FallbackResource /index.php
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/status-error.log
    CustomLog ${APACHE_LOG_DIR}/status-access.log combined
</VirtualHost>

<VirtualHost 127.0.0.1:8149>
    DocumentRoot /srv/app/internal/public
    <Directory /srv/app/internal/public>
        Options -Indexes
        AllowOverride None
        Require all granted
        FallbackResource /index.php
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/agent-error.log
    CustomLog ${APACHE_LOG_DIR}/agent-access.log combined
</VirtualHost>
VHOSTS

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
runuser -u www-data -- env LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

client_victim_start
echo "[cors] Pigeonpost on $APP_URL, exploit server on $EXPLOIT_URL, status page on port 8142"
exec apache2-foreground
