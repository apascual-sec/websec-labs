#!/bin/bash
# Dogear start-up: deal the flags, start the internal services, rebuild the shelf.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags ssrf app ssrf preview file reader avatar feeds hooks imageproxy legacy partners
client_setup ssrf Dogear 8150 8151

# The one secret the web application itself can read.
install -d -m 0755 /etc/dogear
printf '%s\n' "${FLAG[file]}" > /etc/dogear/import.key
chmod 0644 /etc/dogear/import.key

# Everything else belongs to the internal services, which run as another user: the web
# application can talk to them, it cannot read their files.
install -d -o intra -g intra -m 0700 /etc/dogear-intra /var/lib/dogear-intra
printf '{"preview":"%s","reader":"%s","avatar":"%s","feeds":"%s","hooks":"%s","imageproxy":"%s","partners":"%s"}\n' \
    "${FLAG[preview]}" "${FLAG[reader]}" "${FLAG[avatar]}" "${FLAG[feeds]}" "${FLAG[hooks]}" "${FLAG[imageproxy]}" "${FLAG[partners]}" \
    > /etc/dogear-intra/flags.json
chown intra:intra /etc/dogear-intra/flags.json
chmod 0600 /etc/dogear-intra/flags.json

# service <role> <address:port> <user>: one small PHP server per internal service, restarted if it dies
service() {
    local role="$1" listen="$2" user="$3"
    (
        while true; do
            runuser -u "$user" -- env INTRA_ROLE="$role" php -S "$listen" /opt/lab/intra/router.php \
                >> "/var/log/intra-$role.log" 2>&1 || true
            sleep 1
        done
    ) &
}
service hooks      127.0.0.1:8154 intra
service wiki       127.0.0.1:8155 intra
service render     127.0.0.1:8156 intra
service pictures   127.0.0.1:8157 intra
service feedworker 127.0.0.1:8158 intra
service deploy     127.0.0.1:8159 intra

# The cloud metadata service lives at a link-local address. Giving the loopback interface that
# address needs the NET_ADMIN capability (the compose file grants it).
ip addr add 169.254.169.254/32 dev lo 2>/dev/null || true
if ip -4 addr show dev lo | grep -q '169\.254\.169\.254'; then
    service metadata 169.254.169.254:80 root
else
    echo "[ssrf] WARNING: could not add 169.254.169.254 (missing NET_ADMIN?). The metadata challenge will not work." >&2
fi

# Redis: the cache, on loopback, with no password "because nothing outside can reach it".
# The commands that would let a visitor wreck the lab are switched off.
install -d -o redis -g redis -m 0750 /var/lib/redis-lab
(
    while true; do
        runuser -u redis -- redis-server --bind 127.0.0.1 --port 6379 --save '' --appendonly no \
            --dir /var/lib/redis-lab --daemonize no --logfile '' \
            --rename-command FLUSHALL '' --rename-command FLUSHDB '' --rename-command CONFIG '' \
            --rename-command SHUTDOWN '' --rename-command DEBUG '' --rename-command MODULE '' \
            --rename-command SAVE '' --rename-command BGSAVE '' --rename-command DEL '' \
            --rename-command REPLICAOF '' --rename-command SLAVEOF '' \
            >> /var/log/redis-lab.log 2>&1 &
        server=$!
        for _ in $(seq 1 40); do
            redis-cli -h 127.0.0.1 ping >/dev/null 2>&1 && break
            sleep 0.25
        done
        redis-cli -h 127.0.0.1 MSET dogear:queue:depth 14 dogear:feature:reader on \
            dogear:mailer:password "${FLAG[legacy]}" >/dev/null 2>&1 || true
        wait "$server" || true
        sleep 1
    done
) &

runuser -u www-data -- php /opt/lab/docker/seed.php
echo "[ssrf] Dogear on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
