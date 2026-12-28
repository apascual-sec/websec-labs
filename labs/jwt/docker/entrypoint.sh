#!/bin/bash
# Gatefold start-up: deal the flags, make new signing keys, start the exploit server.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags jwt app jwt \
    listening swap mailing shop archive pressing boxoffice radio tourbus backstage
client_setup jwt Gatefold 8190 8191

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
runuser -u www-data -- env LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

echo "[jwt] Gatefold on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
