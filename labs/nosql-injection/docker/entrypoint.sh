#!/bin/bash
# Sawhorse start-up: deal the flags, start MongoDB for this container only and fill it.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags nosql-injection app nosql \
    shelf desk ledger keys workshop kiosk treasurer card stock reports newsletter committee
web_setup nosql-injection Sawhorse 8380

# The database listens on the loopback of this container and nowhere else. It starts empty
# every time: the seed below puts everything back, so a restart is also a reset.
install -d -o mongodb -g mongodb -m 0750 /var/lib/mongodb /var/log/mongodb
find /var/lib/mongodb -mindepth 1 -delete
: > /var/log/mongodb/mongod.log
(
    # a lab does not need 200 MB of journal set aside in advance
    small=(--setParameter wiredTigerDisableSecureConfigStringHandling=true
           --wiredTigerEngineConfigString 'log=(prealloc=false,file_max=5MB)')
    while true; do
        began=$SECONDS
        runuser -u mongodb -- mongod --quiet --bind_ip 127.0.0.1 --port 27017 \
            --dbpath /var/lib/mongodb --wiredTigerCacheSizeGB 0.25 \
            --setParameter diagnosticDataCollectionEnabled=false "${small[@]}" \
            >> /var/log/mongodb/mongod.log 2>&1 || true
        # a server that stops straight away did not like the journal settings; the defaults always work
        if [ $((SECONDS - began)) -lt 5 ]; then
            small=()
            find /var/lib/mongodb -mindepth 1 -delete
        fi
        sleep 1
    done
) &

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" php /opt/lab/docker/seed.php

echo "[nosql-injection] Sawhorse on $APP_URL"
exec apache2-foreground
