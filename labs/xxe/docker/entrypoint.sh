#!/bin/bash
# Paperjam start-up: deal the flags, give each service its secret, start the services.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags xxe app xxe invoice status template stamp logo quote contacts bulk archive
client_setup xxe Paperjam 8160 8161

# secret <user> <file> <content>: a file only that service's account can read
secret() {
    local user="$1" file="$2" content="$3"
    install -d -o "$user" -g "$user" -m 0700 "$(dirname "$file")"
    printf '%s\n' "$content" > "$file"
    chown "$user:$user" "$file"
    chmod 0600 "$file"
}
install -d -m 0755 /etc/paperjam /srv/paperjam /usr/share/paperjam/dtd
cp /opt/lab/dtd/invoice.dtd /usr/share/paperjam/dtd/invoice.dtd

secret pj_invoice  /etc/paperjam/invoice/signing.key   "${FLAG[invoice]}"
secret pj_spool    /etc/paperjam/spool/admin.pin       "${FLAG[status]}"
secret pj_stamp    /etc/paperjam/stamp/seal.txt        "${FLAG[stamp]}"
secret pj_logo     /etc/paperjam/logo/watermark.key    "${FLAG[logo]}"
secret pj_quote    /etc/paperjam/quote/pricing.key     "${FLAG[quote]}"
secret pj_contacts /etc/paperjam/contacts/crm.token    "${FLAG[contacts]}"
secret pj_bulk     /etc/paperjam/bulk/queue.secret     "${FLAG[bulk]}"
secret pj_archive  /etc/paperjam/archive/vault.key     "${FLAG[archive]}"
# The template service keeps its secret in a PHP file: full of < and &, so it is not XML.
secret pj_template /srv/paperjam/template/mail.php \
"<?php
// Mail settings for template runs. Tom & the front desk <print@paperjam.test>
return ['host' => 'smtp.paperjam.test', 'port' => 587, 'user' => 'templates', 'password' => '${FLAG[template]}'];"

# service <name> <port> [php options]: one PHP process per service, under its own account
service() {
    local name="$1" port="$2"; shift 2
    (
        while true; do
            runuser -u "pj_$name" -- env PAPERJAM_SERVICE="$name" \
                php -d display_errors=0 -d user_agent="Paperjam-$name" "$@" \
                -S "127.0.0.1:$port" /opt/lab/services/router.php >> "/var/log/paperjam-$name.log" 2>&1 || true
            sleep 1
        done
    ) &
}
service invoice  9162
service status   9163
service template 9164
service stamp    9165
service logo     9166
service quote    9167
service contacts 9168
service bulk     9169
service archive  9170 -d allow_url_fopen=0        # the archive has no network access
service spool    9171

echo "[xxe] Paperjam on $APP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
