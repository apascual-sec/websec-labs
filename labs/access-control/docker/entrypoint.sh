#!/bin/bash
# Callsheet start-up: deal the flags and rebuild the company.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags access-control app bac \
    panel cookie clearance redirect verb network rewrite promote oldapi office
web_setup access-control Callsheet 8180

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
runuser -u www-data -- env LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

echo "[access-control] Callsheet on $APP_URL"
exec apache2-foreground
