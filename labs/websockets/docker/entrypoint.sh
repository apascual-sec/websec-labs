#!/bin/bash
# Paddle start-up: deal the flags, put the saleroom's line behind the web server, rebuild the
# records and start the browser of the people who follow links (and of the clerk).
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags websockets app ws \
    backstage doorman ledger gavel catalogue desk hijack origin pin strongroom

# The line is a server of its own on loopback. Browsers reach it through the web server, at
# /ws on the same address as the pages, so it gets the same cookies.
a2enmod -q proxy proxy_http proxy_wstunnel > /dev/null
WEB_VHOST_EXTRA='    ProxyPass "/ws" "ws://127.0.0.1:8449/ws"
    ProxyTimeout 900'
client_setup websockets Paddle 8440 8441

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" APP_URL="$APP_URL" EXPLOIT_URL="$EXPLOIT_URL" php /opt/lab/docker/seed.php

client_victim_start
(
    while true; do
        runuser -u www-data -- php /srv/app/bin/socketd.php 127.0.0.1:8449 >> /var/log/socketd.log 2>&1 || true
        sleep 1
    done
) &
echo "[websockets] Paddle on $APP_URL (its line at /ws), exploit server on $EXPLOIT_URL"
exec apache2-foreground
