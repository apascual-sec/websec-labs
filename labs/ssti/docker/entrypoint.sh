#!/bin/bash
# Confetti start-up: deal the flags, give every rendering service its key, start them.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

TOOLS=(greeting thanks rsvp countdown seating partypage labels signature reminder newsletter)
websec_flags ssti app ssti "${TOOLS[@]}"
client_setup ssti Confetti 8200 8201

# One folder, one key and one process per tool, each under its own account: a service that is
# talked into running commands can read its own key and nobody else's.
install -d -m 0755 /srv/confetti
port=8202
for tool in "${TOOLS[@]}"; do
    user="cf_$tool"
    install -d -o "$user" -g "$user" -m 0750 "/srv/confetti/$tool"
    printf '%s\n' "${FLAG[$tool]}" > "/srv/confetti/$tool/secret.txt"
    chown "$user:$user" "/srv/confetti/$tool/secret.txt"
    chmod 0600 "/srv/confetti/$tool/secret.txt"
    (
        while true; do
            runuser -u "$user" -- env ROLE="$tool" PORT="$port" PYTHONDONTWRITEBYTECODE=1 python3 /opt/lab/services/render.py \
                >> "/var/log/confetti-$tool.log" 2>&1 || true
            sleep 1
        done
    ) &
    port=$((port + 1))
done
install -d -o cf_newsletter -g cf_newsletter -m 0750 /srv/confetti/newsletter/partials
printf 'Confetti · 5 Chandlers Yard, Port Marlow · unsubscribe any time\n' > /srv/confetti/newsletter/partials/footer.txt
printf 'Paper news from the yard\n' > /srv/confetti/newsletter/partials/header.txt
chown cf_newsletter:cf_newsletter /srv/confetti/newsletter/partials/*.txt

echo "[ssti] Confetti on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
