#!/bin/bash
# Cloakroom start-up: deal the flags, give every hook its folder, its account and its key, put
# the web server in front of the ten hook programs and start everything.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

HOOKS=(tamper types reference tostring destruct wakeup chain signed filter manager)
websec_flags deserialization app deser "${HOOKS[@]}"

# The web server passes each hook's address to the program of that hook.
proxy=""
port=8322
for hook in "${HOOKS[@]}"; do
    proxy+="    ProxyPass /$hook http://127.0.0.1:$port/$hook"$'\n'
    port=$((port + 1))
done
WEB_VHOST_EXTRA="    ProxyPreserveHost On
    ProxyTimeout 40
${proxy%$'\n'}"
a2enmod -q proxy proxy_http
web_setup deserialization Cloakroom 8320

# One folder, one account, one key and one program per hook: a hook that is talked into
# running a command can read its own key and nobody else's.
install -d -m 0755 /srv/cloakroom
port=8322
for hook in "${HOOKS[@]}"; do
    user="ck_$hook"
    home="/srv/cloakroom/$hook"
    flag="${FLAG[$hook]}"
    digest="$(printf '%s' "$flag" | sha256sum | cut -c1-40)"
    rm -rf "$home"
    install -d -m 0700 "$home"

    case "$hook" in
        tamper|types|reference|tostring|filter)
            printf '%s\n' "$flag" > "$home/secret.txt" ;;
        *)  # a name nobody can guess, and the same one after a restart
            printf '%s\n' "$flag" > "$home/key-${digest:0:12}.txt" ;;
    esac
    case "$hook" in
        types)    printf '%06d\n' "$(( 16#${digest:12:6} % 900000 + 100000 ))" > "$home/pin.txt" ;;
        tostring) install -d "$home/labels"; printf 'Handle with care. Return to the owner of the ticket and to nobody else.\n' > "$home/labels/standard.txt" ;;
        destruct) install -d "$home/receipts" "$home/public"
                  printf 'Open from half past six until the last curtain.\nNo coats are returned during the performance.\n' > "$home/public/opening-hours.txt" ;;
        signed)   install -d "$home/public"
                  printf "<?php\nreturn ['ticket_key' => 'hang-it-up-1987'];\n" > "$home/config.php"
                  printf '%s\n' 'CLOAKROOM TICKETS 2.1 - INSTALLATION' '' \
                      '1. Copy the program to the web server.' \
                      '2. Copy config.sample.php to config.php.' \
                      '3. Change ticket_key in config.php. The sample key, hang-it-up-1987, is the same in every' \
                      '   copy of this program: tickets signed with it can be written by anybody.' \
                      '4. Give the attendant the address of the hook.' > "$home/public/INSTALL.txt" ;;
        filter|manager) printf '%s' "${digest:20:20}" > "$home/signing.key" ;;
    esac
    chown -R "$user:$user" "$home"

    (
        cd "$home"
        while true; do
            runuser -u "$user" -- env HOOK="$hook" PHP_CLI_SERVER_WORKERS=2 \
                php -d display_errors=0 -d log_errors=1 -d error_reporting=E_ALL -d expose_php=0 \
                    -d max_execution_time=15 -d allow_url_include=0 -d register_argc_argv=0 \
                    -S "127.0.0.1:$port" /opt/lab/services/site.php \
                >> "/var/log/cloakroom-$hook.log" 2>&1 || true
            sleep 1
        done
    ) &
    port=$((port + 1))
done

echo "[deserialization] Cloakroom on $APP_URL"
exec apache2-foreground
