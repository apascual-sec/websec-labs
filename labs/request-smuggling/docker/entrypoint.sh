#!/bin/bash
# Poste Restante start-up: deal the flags, write what the counters and the departments need to
# know, and start them: the departments, the old counter in front of six of them, the new
# counter (nginx) in front of the other three, and the browser of the customers who call in.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

SLUGS="tunnel underscore clte tecl tete cl0 h2c rewrite capture deliver split"
websec_flags request-smuggling app smuggle $SLUGS
client_setup request-smuggling "Poste Restante" 8540 8541
NEW_URL="${NEW_URL:-http://127.0.0.1:8542}"

# Apache only serves the exploit server here. The counters are programs of their own.
printf 'Listen 8541\n' > /etc/apache2/ports.conf
cat > /etc/apache2/sites-available/000-default.conf <<VHOSTS
ServerName localhost
ServerTokens Prod
ServerSignature Off

<VirtualHost *:8541>
    DocumentRoot /srv/exploit/public
    <Directory /srv/exploit/public>
        Options -Indexes
        AllowOverride None
        Require all granted
        FallbackResource /index.php
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/exploit-error.log
    CustomLog \${APACHE_LOG_DIR}/exploit-access.log combined
</VirtualHost>
VHOSTS

# Whatever is not a flag is derived from the flags: different in every container, the same
# after a restart.
all=""
for slug in $SLUGS; do
    all+="${FLAG[$slug]}|"
done
secret() { printf '%s|%s' "$1" "$all" | sha256sum | cut -c1-32; }

{
    printf '{"urls":{"app":"%s","new":"%s","exploit":"%s"},' "$APP_URL" "$NEW_URL" "$EXPLOIT_URL"
    printf '"ports":{"counter":8540,"telegrams":8551,"pensions":8552,"letters":8553,"stamps":8554,"savings":8555,"parcels":8556,"archive":8561,"live":8562,"customs":8563},'
    printf '"stamp":"X-Hatch-%s",' "$(secret 'the stamp at the hatch' | cut -c1-6)"
    printf '"sessions":{"agnes":"%s","bertrand":"%s"},' "$(secret 'agnes calls for her mail')" "$(secret 'bertrand and his stamps')"
    printf '"flags":{'
    sep=""
    for slug in $SLUGS; do
        printf '%s"%s":"%s"' "$sep" "$slug" "${FLAG[$slug]}"
        sep=","
    done
    printf '}}\n'
} > /etc/websec/poste.json
chown postal:postal /etc/websec/poste.json
chmod 400 /etc/websec/poste.json

# What the exploit server knows: the two customers it can ask to call in, already signed in.
cat > /etc/websec/app.php <<CONFIG
<?php return ['urls' => ['app' => '$APP_URL'], 'sessions' => ['agnes' => '$(secret 'agnes calls for her mail')', 'bertrand' => '$(secret 'bertrand and his stamps')']];
CONFIG
chgrp www-data /etc/websec/app.php
chmod 640 /etc/websec/app.php

keep() {   # <log name> <user> <command...>: run it, and start it again if it ever stops
    local log="$1" user="$2"
    shift 2
    (
        while true; do
            (cd /srv/app && runuser -u "$user" -- "$@") >> "/var/log/poste-$log.log" 2>&1 || true
            sleep 1
        done
    ) &
}
keep offices postal python3 /srv/app/offices.py /etc/websec/poste.json
keep live postal python3 -m hypercorn --bind 127.0.0.1:8562 --workers 1 live:app
keep counter postal python3 /srv/app/counter.py /etc/websec/poste.json

rm -rf /var/cache/poste
install -d -o www-data -g www-data -m 0750 /var/cache/poste
install -d /var/lib/nginx /var/log/nginx
(
    while true; do
        nginx -c /opt/lab/docker/nginx.conf -g 'daemon off;' >> /var/log/poste-nginx.log 2>&1 || true
        sleep 1
    done
) &

client_victim_start
echo "[request-smuggling] Poste Restante on $APP_URL, the new counter on $NEW_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
