# Quorum: the members' site of a residents' association, its suggestion box, the committee
# members who press what a page tells them to, and a server for the attacker.
# Build from the repository root (the compose file does it):  docker compose build clickjacking
FROM php:8.3-apache-trixie

# The same layer in every lab that needs somebody else's browser, so it is built only once.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends chromium fonts-liberation python3; \
    rm -rf /var/lib/apt/lists/*; \
    useradd --system --create-home --home-dir /var/lib/victim --shell /usr/sbin/nologin victim

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/ /opt/websec/victim/
COPY kit/exploit-server/ /srv/exploit/
COPY labs/clickjacking/docker/ /opt/lab/docker/
COPY labs/clickjacking/services/ /opt/lab/services/
COPY labs/clickjacking/victims.php /opt/lab/victims.php
COPY labs/clickjacking/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec; \
    php -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);'

EXPOSE 8480 8481 8482
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
