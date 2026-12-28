#!/bin/bash
# Cairn start-up: deal the flags, give every section its folder, its account and its key,
# put the web server in front of the twelve section programs and start everything.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

SECTIONS=(guide maps lang huts gear news stats badges photos themes notices postcards)
websec_flags file-inclusion app lfi "${SECTIONS[@]}"

# The web server passes each section's address to the program of that section, and keeps a
# log of every request in a file of its own.
proxy=""
port=8262
for section in "${SECTIONS[@]}"; do
    proxy+="    ProxyPass /$section http://127.0.0.1:$port/$section"$'\n'
    port=$((port + 1))
done
WEB_VHOST_EXTRA="    ProxyPreserveHost On
    ProxyTimeout 40
$proxy    CustomLog /var/log/cairn/access.log combined"
a2enmod -q proxy proxy_http
client_setup file-inclusion Cairn 8260 8261

# The log starts empty on every start, so a line that broke it is gone after a restart.
# Only the statistics section can read it.
rm -rf /var/log/cairn /var/lib/cairn
install -d -o root -g ca_stats -m 0750 /var/log/cairn
: > /var/log/cairn/access.log
chown root:ca_stats /var/log/cairn/access.log
chmod 0640 /var/log/cairn/access.log
install -d -m 0755 /var/lib/cairn
install -d -o ca_badges -g ca_badges -m 0700 /var/lib/cairn/sessions

# One folder, one account, one key and one program per section: a section that is talked
# into running a command can read its own key and nobody else's.
install -d -m 0755 /srv/cairn
port=8262
for section in "${SECTIONS[@]}"; do
    user="ca_$section"
    home="/srv/cairn/$section"
    flag="${FLAG[$section]}"
    rm -rf "$home"
    install -d -m 0700 "$home"
    cp -R "/opt/lab/services/content/$section/." "$home/"

    case "$section" in
        guide|maps|lang|huts|gear)
            printf '%s\n' "$flag" > "$home/secret.txt" ;;
        news)
            sed -i "s/@KEY@/$flag/" "$home/config.php" ;;
        *)  # a name nobody can guess, and the same one after a restart
            printf '%s\n' "$flag" > "$home/key-$(printf '%s' "$flag" | sha256sum | cut -c1-12).txt" ;;
    esac
    case "$section" in photos|postcards) install -d -m 0700 "$home/uploads" ;; esac
    chown -R "$user:$user" "$home"

    settings=(-d display_errors=1 -d html_errors=1 -d error_reporting=E_ALL -d log_errors=0 -d expose_php=0
              -d max_execution_time=15 -d default_socket_timeout=4 -d register_argc_argv=0
              -d upload_max_filesize=512K -d post_max_size=1M -d allow_url_include=0)
    case "$section" in themes|notices) settings+=(-d allow_url_include=1) ;; esac
    (
        cd "$home"
        while true; do
            runuser -u "$user" -- env FEATURE="$section" PHP_CLI_SERVER_WORKERS=2 \
                php "${settings[@]}" -S "127.0.0.1:$port" /opt/lab/services/site.php \
                >> "/var/log/cairn-$section.log" 2>&1 || true
            sleep 1
        done
    ) &
    port=$((port + 1))
done

echo "[file-inclusion] Cairn on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
