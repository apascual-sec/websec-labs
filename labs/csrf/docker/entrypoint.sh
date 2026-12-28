#!/bin/bash
# Tenner start-up: deal the flags, rebuild the database, start the victim's browser.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags csrf app csrf \
    password contact webhook house-join owner settle statement json login token-leak staff
client_setup csrf Tenner 8130 8131

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
runuser -u www-data -- env LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

client_victim_start
echo "[csrf] Tenner on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
