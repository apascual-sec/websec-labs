#!/bin/bash
# Heirloom start-up: deal the flags, put the web server in front of the rooms, write what
# each room may know, and start the front desk, the two rooms that have a process of their
# own and the browser of the people who follow links.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

ROOMS="own curator keyring constructor signpost courier finder potting report label"
websec_flags prototype-pollution app proto $ROOMS

# The pages are Node. The web server serves the static files and passes the rest on: two
# rooms are processes of their own, the others live behind the front desk.
a2enmod -q proxy proxy_http > /dev/null
WEB_VHOST_EXTRA='    ProxyPass "/assets" "!"
    ProxyPass "/report" "http://127.0.0.1:8467/report" disablereuse=On
    ProxyPass "/label" "http://127.0.0.1:8468/label" disablereuse=On
    ProxyPass "/" "http://127.0.0.1:8469/" disablereuse=On
    ProxyTimeout 30'
client_setup prototype-pollution Heirloom 8460 8461

# Whatever is not a flag is derived from the flags: different in every container, the same
# after a restart.
all=""
for slug in $ROOMS; do
    all+="${FLAG[$slug]}|"
done
secret() { printf '%s|%s' "$1" "$all" | sha256sum | cut -c1-40; }

# What the front desk knows. The file stays root's: the front desk gets it on its standard
# input, through a pipe, and runs as a user who cannot open it.
{
    printf '{"urls":{"front":"http://127.0.0.1:8469","app":"%s","exploit":"%s"},"flags":{' "$APP_URL" "$EXPLOIT_URL"
    sep=""
    for slug in own curator keyring constructor courier finder potting; do
        printf '%s"%s":"%s"' "$sep" "$slug" "${FLAG[$slug]}"
        sep=","
    done
    printf '},"secrets":{'
    sep=""
    for slug in own curator keyring constructor signpost courier finder potting; do
        printf '%s"%s":"%s"' "$sep" "$slug" "$(secret "$slug")"
        sep=","
    done
    printf '}}\n'
} > /etc/websec/heirloom.json
chmod 600 /etc/websec/heirloom.json

# What the exploit server knows: how to open the door for the two members who follow links.
cat > /etc/websec/app.php <<CONFIG
<?php return ['urls' => ['app' => '$APP_URL'], 'secrets' => ['finder' => '$(secret finder)', 'potting' => '$(secret potting)']];
CONFIG
chgrp www-data /etc/websec/app.php
chmod 640 /etc/websec/app.php

# Three rooms keep something in a file. Each file belongs to the user its room runs as.
rm -rf /var/lib/heirloom
install -d -m 0755 /var/lib/heirloom
vault() {   # <room> <user> <file> <text>
    install -d -o "$2" -g "$2" -m 0700 "/var/lib/heirloom/$1"
    printf '%s\n' "$4" > "/var/lib/heirloom/$1/$3"
    chown "$2:$2" "/var/lib/heirloom/$1/$3"
    chmod 0400 "/var/lib/heirloom/$1/$3"
}
vault signpost hlweb almanac.txt "Heirloom almanac, committee copy. Last frost 9 May, first frost 12 October. The seed safe in the shed opens with ${FLAG[signpost]}"
vault report hlreport vault.txt "Germination vault. The cold store is alarmed after six. The code to switch it off is ${FLAG[report]}"
vault label hllabel vault.txt "Print shop vault. The guillotine is locked when nobody is in. Its key is on the hook marked ${FLAG[label]}"

# The rooms start with an empty environment: nothing of this script's reaches them.
NODE="$(command -v node)"
clean=(env -i PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin HOME=/nonexistent)
(
    while true; do
        cat /etc/websec/heirloom.json | runuser -u hlweb -- "${clean[@]}" "$NODE" /srv/app/server.js 8469 >> /var/log/heirloom.log 2>&1 || true
        sleep 1
    done
) &
for room in report:hlreport:8467 label:hllabel:8468; do
    IFS=: read -r slug user port <<< "$room"
    (
        while true; do
            runuser -u "$user" -- "${clean[@]}" "$NODE" /srv/app/exec.js "$slug" "$port" >> "/var/log/heirloom-$slug.log" 2>&1 || true
            sleep 1
        done
    ) &
done

client_victim_start
echo "[prototype-pollution] Heirloom on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
