# Heirloom: a seed bank in ten rooms, each a small Node program in a JavaScript world of its
# own; two of them in a process and a system user of their own. Apache in front, the members
# who follow links, and a server for the attacker.
# Build from the repository root (the compose file does it):  docker compose build prototype-pollution
FROM php:8.3-apache-trixie

# The same layer in every lab that needs somebody else's browser, so it is built only once.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends chromium fonts-liberation python3; \
    rm -rf /var/lib/apt/lists/*; \
    useradd --system --create-home --home-dir /var/lib/victim --shell /usr/sbin/nologin victim

# Node for the rooms, and a system user for the front desk and for each room that runs programs.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends nodejs; \
    rm -rf /var/lib/apt/lists/*; \
    for user in hlweb hlreport hllabel; do useradd --system --no-create-home --shell /usr/sbin/nologin "$user"; done

# The labels room renders with EJS 3.1.6, the last release before the fix this lab is about.
ADD https://registry.npmjs.org/ejs/-/ejs-3.1.6.tgz /tmp/ejs.tgz
RUN set -eux; \
    echo "3febbdf72140dfd2721f4d32583e6e8cb0a2c1cff57118940ba3f71c943b7b2b  /tmp/ejs.tgz" | sha256sum -c -; \
    mkdir -p /opt/ejs; \
    tar -xzf /tmp/ejs.tgz -C /opt/ejs --strip-components=1; \
    rm /tmp/ejs.tgz; \
    test "$(node -p "require('/opt/ejs/package.json').version")" = 3.1.6

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/ /opt/websec/victim/
COPY kit/exploit-server/ /srv/exploit/
COPY labs/prototype-pollution/docker/ /opt/lab/docker/
COPY labs/prototype-pollution/victims.php /opt/lab/victims.php
COPY labs/prototype-pollution/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    a2enmod -q proxy proxy_http; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec /opt/ejs; \
    chmod -R a+rX /srv /opt/lab /opt/websec /opt/ejs; \
    node --check /srv/app/server.js

EXPOSE 8460 8461
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
