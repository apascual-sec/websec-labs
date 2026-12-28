#!/bin/bash
# Saturday Market start-up: deal the flags and set out the stalls.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags business-logic app logic \
    price quantity coupon rounding giftcard workflow callback voucher basket loyalty
web_setup business-logic "Saturday Market" 8230

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
runuser -u www-data -- env LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

echo "[business-logic] Saturday Market on $APP_URL"
exec apache2-foreground
