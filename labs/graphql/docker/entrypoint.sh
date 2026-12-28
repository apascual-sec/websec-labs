#!/bin/bash
# Longwave start-up: deal the flags, rebuild the station's records, start the producer's browser.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags graphql app graphql \
    schema fields episode typed suggest register node door takeover csrf transmitter
client_setup graphql Longwave 8400 8401

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

client_victim_start
echo "[graphql] Longwave on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
