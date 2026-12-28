#!/bin/bash
# Nightshift start-up: deal the flags, give every tool its folder and its key, start the tools.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

TOOLS=(check quoted validated blind report webhook words chars backup hidden label)
websec_flags command-injection app cmdi "${TOOLS[@]}"
client_setup command-injection Nightshift 8240 8241

# One folder, one key and one process per tool, each under its own account: a tool that is
# talked into running a command can read its own key and nobody else's.
install -d -m 0755 /srv/nightshift
port=8242
for tool in "${TOOLS[@]}"; do
    user="ns_$tool"
    home="/srv/nightshift/$tool"
    rm -rf "$home"
    install -d -o "$user" -g "$user" -m 0755 "$home"
    printf '%s\n' "${FLAG[$tool]}" > "$home/secret.txt"
    chmod 0600 "$home/secret.txt"

    case "$tool" in
        quoted)
            printf '%s\n' \
                '203.0.113.9 - - [27/Dec/2026:22:14:03 +0000] "GET /checkout HTTP/1.1" 200 5120' \
                '198.51.100.24 - - [27/Dec/2026:22:14:09 +0000] "POST /checkout/pay HTTP/1.1" 302 0' \
                '203.0.113.9 - - [27/Dec/2026:22:15:41 +0000] "GET /basket HTTP/1.1" 200 2210' \
                '192.0.2.77 - - [27/Dec/2026:23:02:17 +0000] "GET /wp-login.php HTTP/1.1" 404 153' \
                '198.51.100.24 - - [27/Dec/2026:23:40:55 +0000] "GET /checkout/thanks HTTP/1.1" 200 1877' > "$home/access.log" ;;
        report) install -d -m 0755 "$home/reports" ;;
        label)
            # The print log stays in the tool's own folder. Only shared/ is served by the website.
            install -d -m 0755 "$home/shared"
            : > "$home/printed.log"
            printf 'rack-<number>/<device>-<letter>\n' > "$home/shared/naming.txt" ;;
        words)
            install -d -m 0755 "$home/pages"
            printf 'When the pager goes, acknowledge within five minutes.\nThen read the alert twice before touching anything.\n' > "$home/pages/oncall.md"
            printf 'If it is still broken after thirty minutes, wake the next person on the list.\n' > "$home/pages/escalation.md" ;;
        chars)
            install -d -m 0755 "$home/data/exports" "$home/data/uploads"
            head -c 40000 /dev/zero > "$home/data/exports/december.csv"
            head -c 9000 /dev/zero > "$home/data/uploads/logo.png" ;;
        backup)
            install -d -m 0755 "$home/data/notes" "$home/data/invoices"
            printf 'Rotate the staging certificate before the 14th.\n' > "$home/data/notes/todo.txt"
            printf 'INV-2026-118;420.00\n' > "$home/data/invoices/december.csv" ;;
    esac
    chown -R "$user:$user" "$home"

    (
        cd "$home"
        while true; do
            runuser -u "$user" -- env TOOL="$tool" php -S "127.0.0.1:$port" /opt/lab/services/tool.php \
                >> "/var/log/nightshift-$tool.log" 2>&1 || true
            sleep 1
        done
    ) &
    port=$((port + 1))
done

echo "[command-injection] Nightshift on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
