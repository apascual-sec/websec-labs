#!/bin/bash
# Pawprint start-up: deal the flags and rebuild the clinic's records.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags idor app idor \
    invoice certificate labresult careplan print sitter statement visit card billing
web_setup idor Pawprint 8170

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
runuser -u www-data -- env LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

echo "[idor] Pawprint on $APP_URL"
exec apache2-foreground
