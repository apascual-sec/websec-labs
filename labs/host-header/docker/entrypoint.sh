#!/bin/bash
# Gantry start-up: deal the flags, lay out the server's sites and rebuild its records.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags host-header app host \
    vhost local reset forwarded tenant callback override routing port parked intranet
client_setup host-header Gantry 8500 8501
EDGE_URL="${EDGE_URL:-http://127.0.0.1:8502}"

# This lab is about the Host header, so the web server must not tidy it up: no redirect to
# one true name. Four sites: the web server (every name), the exploit server, the edge, and
# the back office, which listens on loopback only and is published nowhere.
printf 'Listen 8500\nListen 8501\nListen 8502\nListen 127.0.0.1:8509\n' > /etc/apache2/ports.conf
site() {   # <address> <document root> <log name>
    cat <<VHOST

<VirtualHost $1>
    DocumentRoot $2
    <Directory $2>
        Options -Indexes
        AllowOverride None
        Require all granted
        FallbackResource /index.php
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/$3-error.log
    CustomLog \${APACHE_LOG_DIR}/$3-access.log combined
</VirtualHost>
VHOST
}
{
    printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n'
    site '*:8500' /srv/app/public app
    site '*:8501' /srv/exploit/public exploit
    site '*:8502' /opt/lab/services/edge/public edge
    site '127.0.0.1:8509' /opt/lab/services/backoffice/public backoffice
} > /etc/apache2/sites-available/000-default.conf

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" APP_URL="$APP_URL" EDGE_URL="$EDGE_URL" php /opt/lab/docker/seed.php

echo "[host-header] Gantry on $APP_URL, edge on $EDGE_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
