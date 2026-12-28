#!/bin/bash
# Staplebound start-up: deal the flags, rebuild the database, start the victim's browser.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags xss app xss \
    search letters shelf badge meets website description support board cover widget console
client_setup xss Staplebound 8120 8121

# covers uploaded by members: an empty folder on every start
install -d -o www-data -g www-data -m 0755 /srv/app/public/uploads
find /srv/app/public/uploads -type f -delete

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
runuser -u www-data -- env LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

client_victim_start
echo "[xss] Staplebound on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
