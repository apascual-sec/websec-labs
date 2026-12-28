#!/bin/bash
# Start-up helpers for the web side of a lab. Source this after lab-init.sh, from the lab's
# entrypoint (running as root). Three levels, each on top of the one before:
#
#   web_setup <lab-id> <app name> <app port>                     the app
#   client_setup <lab-id> <app name> <app port> <exploit port>   the app and a server for the attacker
#   client_victim_start                                          somebody else's browser (needs Chromium)
#
#   ...then seed the app and: exec apache2-foreground
#
# Layout inside the container:
#   /srv/app/public        the lab's app          http://127.0.0.1:<app port>
#   /srv/exploit/public    the exploit server     http://localhost:<exploit port>
#   /opt/lab/victims.php   who can be sent to an exploit page (optional)
#
# The two servers answer on the same ports inside and outside the container, and on two
# different host names. That way a URL means the same thing in your browser and in the
# victim's, and the two are different sites: cookies set by one never reach the other.

# web_setup <lab-id> <app name> <app port>: the app alone, for labs that need no attacker's server.
# A lab that needs more in the app's virtual host (a proxy rule, a log of its own) puts the
# directives in WEB_VHOST_EXTRA before calling this.
web_setup() {
    local lab="$1" app="$2" app_port="$3"
    APP_URL="${APP_URL:-http://127.0.0.1:$app_port}"

    printf 'Listen %s\n' "$app_port" > /etc/apache2/ports.conf
    cat > /etc/apache2/sites-available/000-default.conf <<VHOSTS
ServerName localhost
ServerTokens Prod
ServerSignature Off

<VirtualHost *:$app_port>
    DocumentRoot /srv/app/public
    # one address for the app, so that its cookies always belong to the same host
    <If "%{HTTP_HOST} != '${APP_URL#http://}'">
        Redirect 307 / $APP_URL/
    </If>
    <Directory /srv/app/public>
        Options -Indexes
        AllowOverride None
        Require all granted
        FallbackResource /index.php
    </Directory>
    # things people upload are files, never code
    <Directory /srv/app/public/uploads>
        php_admin_flag engine off
        FallbackResource disabled
        AddType image/svg+xml .svg
    </Directory>
${WEB_VHOST_EXTRA:-}
    ErrorLog \${APACHE_LOG_DIR}/error.log
    CustomLog \${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
VHOSTS

    install -d -m 0755 /etc/websec
    cat > /etc/websec/lab.php <<CONFIG
<?php return ['lab' => '$lab', 'app' => '$app', 'app_url' => '$APP_URL', 'exploit_url' => '${EXPLOIT_URL:-}'];
CONFIG

    # a clean start every time
    rm -rf /var/lib/labapp
    install -d -o www-data -g www-data -m 0750 /var/lib/labapp
}

# client_setup <lab-id> <app name> <app port> <exploit port>: the app and the exploit server.
client_setup() {
    local lab="$1" app="$2" app_port="$3" exploit_port="$4"
    EXPLOIT_URL="${EXPLOIT_URL:-http://localhost:$exploit_port}"
    web_setup "$lab" "$app" "$app_port"

    printf 'Listen %s\n' "$exploit_port" >> /etc/apache2/ports.conf
    cat >> /etc/apache2/sites-available/000-default.conf <<VHOSTS

<VirtualHost *:$exploit_port>
    DocumentRoot /srv/exploit/public
    <Directory /srv/exploit/public>
        Options -Indexes
        AllowOverride None
        Require all granted
        FallbackResource /index.php
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/exploit-error.log
    CustomLog \${APACHE_LOG_DIR}/exploit-access.log combined
</VirtualHost>
VHOSTS

    cat > /etc/websec/exploit.php <<CONFIG
<?php return ['lab' => '$lab', 'app' => '$app', 'origin' => '$EXPLOIT_URL', 'target' => '$APP_URL'];
CONFIG

    # the exploit server's pages and log start empty, and so does the queue of visits
    rm -rf /var/lib/websec-exploit /var/spool/websec-victim
    install -d -o www-data -g www-data -m 0750 /var/lib/websec-exploit
}

# The victim's browser: restarted if it ever dies, running as its own unprivileged user.
client_victim_start() {
    # The victims' browser allows third-party cookies, as Chrome does by default. Some Chromium
    # builds do not, which would break every attack that needs a cookie on a cross-site subrequest.
    local policies
    for policies in /etc/chromium/policies/managed /etc/chromium-browser/policies/managed /etc/opt/chrome/policies/managed; do
        install -d -m 0755 "$policies"
        printf '{"BlockThirdPartyCookies": false}\n' > "$policies/websec-victim.json"
    done

    install -d -o www-data -g victim -m 2770 /var/spool/websec-victim
    install -d -o victim -g www-data -m 2750 /var/spool/websec-victim/done
    install -d -o victim -g victim -m 0700 /var/lib/victim
    (
        while true; do
            runuser -u victim -- env HOME=/var/lib/victim python3 /opt/websec/victim/victim.py \
                >> /var/log/victim.log 2>&1 || true
            sleep 2
        done
    ) &
}
