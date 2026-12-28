#!/bin/bash
# Entry point for both Thockwell containers. It runs as root, sets the lab up from scratch
# on every start (so `docker compose restart` undoes anything a player broke) and then hands
# over to Apache.
#
#   LAB_ROLE=shop    storefront  — MariaDB (one database and one account per feature) + PostgreSQL
#   LAB_ROLE=trade   reseller portal — its own MariaDB, whose account also holds the FILE privilege
set -euo pipefail

ROLE="${LAB_ROLE:-shop}"
SOCK=/run/mysqld/mysqld.sock
. /opt/websec/lab-init.sh

declare -A PW
log()  { echo "[thockwell:$ROLE] $*"; }
rand() { od -An -N12 -tx1 /dev/urandom | tr -d ' \n'; }
sql()  { mariadb --protocol=socket --socket="$SOCK"; }

# Fill a seed file's @@FLAG:<slug>@@ and @@PW:<account>@@ placeholders.
render() {
    local out k
    out="$(cat "$1")"
    for k in "${!FLAG[@]}"; do out="${out//@@FLAG:$k@@/${FLAG[$k]}}"; done
    for k in "${!PW[@]}";   do out="${out//@@PW:$k@@/${PW[$k]}}"; done
    printf '%s\n' "$out"
}

start_mariadb() {
    mkdir -p /run/mysqld
    chown mysql:mysql /run/mysqld
    if [ ! -d /var/lib/mysql/mysql ]; then
        mariadb-install-db --user=mysql --datadir=/var/lib/mysql >/dev/null
    fi
    rm -f "$SOCK"
    # Socket only: nothing outside this container can reach the database.
    mariadbd --user=mysql --datadir=/var/lib/mysql --socket="$SOCK" --skip-networking &
    local i
    for i in $(seq 1 120); do
        if mariadb-admin --protocol=socket --socket="$SOCK" ping --silent >/dev/null 2>&1; then return 0; fi
        sleep 0.5
    done
    log "MariaDB did not start"
    exit 1
}

start_postgres() {
    local ver i
    ver="$(ls /usr/lib/postgresql | sort -n | tail -n 1)"
    if ! pg_lsclusters -h | grep -q .; then
        pg_createcluster "$ver" main >/dev/null
    fi
    pg_ctlcluster "$ver" main start
    for i in $(seq 1 120); do
        if su postgres -c "pg_isready -q"; then return 0; fi
        sleep 0.5
    done
    log "PostgreSQL did not start"
    exit 1
}

write_vhost() {   # <server name> <document root>
    sed -e "s|@@SERVER_NAME@@|$1|g" -e "s|@@DOCROOT@@|$2|g" /opt/lab/docker/vhost.conf \
        > /etc/apache2/sites-available/000-default.conf
}

write_config() {
    local k
    mkdir -p /etc/thockwell
    {
        echo "<?php"
        echo "// Written at container start. One database account per feature of the site."
        echo "return ["
        for k in "${!PW[@]}"; do echo "    '$k' => '${PW[$k]}',"; done
        echo "    'shop_url'  => '${SHOP_URL:-http://127.0.0.1:8110}',"
        echo "    'trade_url' => '${TRADE_URL:-http://127.0.0.1:8111}',"
        echo "];"
    } > /etc/thockwell/config.php
    chown root:www-data /etc/thockwell/config.php
    chmod 640 /etc/thockwell/config.php
}

case "$ROLE" in
shop)
    websec_flags sql-injection shop sqli \
        staff-signin search stock-badge handle-check visitor-cookie sort signup order-tracker \
        my-orders shop-pulse pickup-api
    rm -rf /srv/thockwell/trade
    for account in tw_core tw_staff tw_search tw_stock tw_members tw_members_w tw_analytics tw_catalog \
                   tw_accounts tw_insider tw_shipping tw_orders tw_traffic tw_traffic_gc wh_api; do
        PW[$account]="$(rand)"
    done
    start_mariadb
    for seed in /opt/lab/db/shop/*.sql; do
        render "$seed" | sql
    done
    start_postgres
    render /opt/lab/db/warehouse.sql | su postgres -c "psql -q -v ON_ERROR_STOP=1 -d postgres" >/dev/null
    write_vhost thockwell.test /srv/thockwell/shop/public
    ;;
trade)
    websec_flags sql-injection trade sqli trade-portal
    rm -rf /srv/thockwell/shop
    PW[trade_app]="$(rand)"
    start_mariadb
    render /opt/lab/db/trade.sql | sql
    # The price-list export is written by the database server itself, so it owns this folder.
    install -d -o mysql -g www-data -m 2775 /srv/thockwell/trade/public/exports
    find /srv/thockwell/trade/public/exports -mindepth 1 -delete
    # Readable by the web user only: the database server cannot hand it out.
    printf '%s\n' "${FLAG[trade-portal]}" > /flag.txt
    chown www-data:www-data /flag.txt
    chmod 400 /flag.txt
    write_vhost trade.thockwell.test /srv/thockwell/trade/public
    ;;
*)
    log "unknown LAB_ROLE '$ROLE'"
    exit 1
    ;;
esac

write_config
log "ready"
exec apache2-foreground
