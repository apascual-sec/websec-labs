#!/bin/bash
# Stopbath start-up: deal the flags, give every tray its folder, its account and its key, put
# the web server in front of the eleven tray programs and start everything.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

TRAYS=(counter proofs prints negatives scans retouch albums drying contact frames labels)
websec_flags file-upload app upload "${TRAYS[@]}"

# The web server passes each tray's address to the program of that tray.
proxy=""
port=8282
for tray in "${TRAYS[@]}"; do
    proxy+="    ProxyPass /$tray http://127.0.0.1:$port/$tray"$'\n'
    port=$((port + 1))
done
WEB_VHOST_EXTRA="    ProxyPreserveHost On
    ProxyTimeout 40
${proxy%$'\n'}"
a2enmod -q proxy proxy_http
web_setup file-upload Stopbath 8280

# One folder, one account, one key and one program per tray: a tray that is talked into
# running a file can read its own key and nobody else's.
install -d -m 0755 /srv/stopbath
port=8282
for tray in "${TRAYS[@]}"; do
    user="sb_$tray"
    home="/srv/stopbath/$tray"
    flag="${FLAG[$tray]}"
    rm -rf "$home"
    install -d -m 0700 "$home" "$home/files"
    case "$tray" in
        frames)  printf '%s\n' "$flag" > "$home/secret.txt" ;;
        *)       # a name nobody can guess, and the same one after a restart
                 printf '%s\n' "$flag" > "$home/key-$(printf '%s' "$flag" | sha256sum | cut -c1-12).txt" ;;
    esac
    case "$tray" in
        albums)  install -d -m 0700 "$home/files/inbox" ;;
        contact) install -d -m 0700 "$home/files/sheets" ;;
        labels)  install -d -m 0700 "$home/files/prints" ;;
    esac
    chown -R "$user:$user" "$home"

    workers=2
    case "$tray" in drying) workers=4 ;; esac        # the drying line has to answer while it is busy scanning
    (
        cd "$home"
        while true; do
            runuser -u "$user" -- env TRAY="$tray" PHP_CLI_SERVER_WORKERS="$workers" \
                php -d display_errors=0 -d log_errors=1 -d error_reporting=E_ALL -d expose_php=0 \
                    -d max_execution_time=20 -d file_uploads=1 -d upload_max_filesize=512K -d post_max_size=1M \
                    -d allow_url_include=0 -d register_argc_argv=0 \
                    -S "127.0.0.1:$port" /opt/lab/services/site.php \
                >> "/var/log/stopbath-$tray.log" 2>&1 || true
            sleep 1
        done
    ) &
    port=$((port + 1))
done

echo "[file-upload] Stopbath on $APP_URL"
exec apache2-foreground
