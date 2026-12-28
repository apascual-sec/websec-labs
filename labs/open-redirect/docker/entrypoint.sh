#!/bin/bash
# Usher start-up: deal the flags, write the site's keys, start the regulars' browser.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags open-redirect app redirect \
    anywhere relative backslash contains prefix tab parser chain
client_setup open-redirect Usher 8360 8361

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

client_victim_start
echo "[open-redirect] Usher on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
