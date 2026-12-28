#!/bin/bash
# Slipway start-up: deal the flags, write the settings and leave the leftovers where they were found.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags info-disclosure app leak \
    comment listing bundle sourcemap backup errors headers git api office
web_setup info-disclosure Slipway 8300

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

echo "[info-disclosure] Slipway on $APP_URL"
exec apache2-foreground
