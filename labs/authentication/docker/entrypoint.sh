#!/bin/bash
# The Ferryman start-up: deal the flags, rebuild the accounts, start the exploit server.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags authentication app auth \
    wifi rota housekeeping cellar frontdesk safe lounge bookings payroll office
client_setup authentication "The Ferryman" 8220 8221

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
runuser -u www-data -- env LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

echo "[authentication] The Ferryman on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
