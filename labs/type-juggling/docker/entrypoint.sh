#!/bin/bash
# Close Enough start-up: deal the flags and write down what only the studio knows.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags type-juggling app juggle \
    truth nothing magic numbers regex extract bcrypt collision jackpot
web_setup type-juggling "Close Enough" 8340

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

echo "[type-juggling] Close Enough on $APP_URL"
exec apache2-foreground
