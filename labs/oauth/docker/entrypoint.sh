#!/bin/bash
# Fieldbook start-up: deal the flags, put Aviary ID next to the app, rebuild both sets of
# records and start the browser of the people who follow links.
set -euo pipefail

. /opt/websec/lab-init.sh
. /opt/websec/client-init.sh

websec_flags oauth app oauth \
    secret anywhere email prefix unverified scope state redirect issuer audience
client_setup oauth Fieldbook 8420 8421

# The identity server is a site of its own, on its own port. The app calls it from the
# server as well as sending browsers to it, so it has the same address inside and outside.
IDP_URL="${IDP_URL:-http://127.0.0.1:8422}"
printf 'Listen 8422\n' >> /etc/apache2/ports.conf
cat >> /etc/apache2/sites-available/000-default.conf <<VHOSTS

<VirtualHost *:8422>
    DocumentRoot /opt/lab/services/idp/public
    <If "%{HTTP_HOST} != '${IDP_URL#http://}'">
        Redirect 307 / $IDP_URL/
    </If>
    <Directory /opt/lab/services/idp/public>
        Options -Indexes
        AllowOverride None
        Require all granted
        FallbackResource /index.php
    </Directory>
    # the Authorization header has to reach PHP
    SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=\$1
    ErrorLog \${APACHE_LOG_DIR}/idp-error.log
    CustomLog \${APACHE_LOG_DIR}/idp-access.log combined
</VirtualHost>
VHOSTS

rm -rf /var/lib/labidp
install -d -o www-data -g www-data -m 0750 /var/lib/labidp

flags="{"
for slug in "${!FLAG[@]}"; do
    flags+="\"$slug\":\"${FLAG[$slug]}\","
done
flags="${flags%,}}"
LAB_FLAGS="$flags" APP_URL="$APP_URL" IDP_URL="$IDP_URL" php /opt/lab/docker/seed.php

client_victim_start
echo "[oauth] Fieldbook on $APP_URL, Aviary ID on $IDP_URL, exploit server on $EXPLOIT_URL"
exec apache2-foreground
