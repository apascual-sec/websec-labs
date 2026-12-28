#!/bin/bash
# Late Edition start-up: deal the flags, put the newsroom and the Reader on loopback, the
# press in front of both, rebuild the records and start the night desk and the browser of
# the people who read the paper.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags cache-poisoning app cache \
    proofs host account cookie campaign outage redirect vary cloak notfound static reader
client_setup cache-poisoning "Late Edition" 8520 8521
READER_URL="${READER_URL:-http://127.0.0.1:8522}"

# Apache is the newsroom and the Reader's back end, on loopback, and the exploit server. The
# doors readers use, 8520 and 8522, belong to the press. The newsroom takes an address as it
# is written, encoded slashes included, and never compresses: answers go out plain, with no
# "Vary: Accept-Encoding" on them, so the press keeps one copy for browsers and curl alike.
printf 'Listen 127.0.0.1:8529\nListen 127.0.0.1:8528\nListen 8521\n' > /etc/apache2/ports.conf
site() {   # <address> <document root> <log name> [<extra directive>]
    cat <<VHOST

<VirtualHost $1>
    DocumentRoot $2
    ${4:-}
    <Directory $2>
        Options -Indexes
        AllowOverride None
        Require all granted
        FallbackResource /index.php
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/$3-error.log
    CustomLog \${APACHE_LOG_DIR}/$3-access.log combined
</VirtualHost>
VHOST
}
{
    printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n'
    site '127.0.0.1:8529' /srv/app/public newsroom $'AllowEncodedSlashes NoDecode\n    SetEnv no-gzip 1'
    site '127.0.0.1:8528' /opt/lab/services/reader/public reader 'SetEnv no-gzip 1'
    site '*:8521' /srv/exploit/public exploit
} > /etc/apache2/sites-available/000-default.conf

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" APP_URL="$APP_URL" READER_URL="$READER_URL" EXPLOIT_URL="$EXPLOIT_URL" php /opt/lab/docker/seed.php

# The press starts with no copies of anything.
rm -rf /var/cache/late-edition
install -d -o www-data -g www-data -m 0750 /var/cache/late-edition /var/cache/late-edition/tmp
install -d /var/lib/nginx /var/log/nginx
(
    while true; do
        nginx -c /opt/lab/docker/nginx.conf -g 'daemon off;' >> /var/log/late-edition-nginx.log 2>&1 || true
        sleep 1
    done
) &
(
    while true; do
        runuser -u www-data -- php /opt/lab/docker/nightdesk.php >> /var/log/nightdesk.log 2>&1 || true
        sleep 2
    done
) &

client_victim_start
echo "[cache-poisoning] Late Edition on $APP_URL, the Reader on $READER_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
