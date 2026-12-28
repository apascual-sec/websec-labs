# Late Edition: a small-town weekly behind a cache. The newsroom (Apache and PHP) and the
# Reader's back end on loopback, nginx in front of both as the cache, the readers who open
# pages, and a server for the attacker.
# Build from the repository root (the compose file does it):  docker compose build cache-poisoning
FROM php:8.3-apache-trixie

# The same layer in every lab that needs somebody else's browser, so it is built only once.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends chromium fonts-liberation python3; \
    rm -rf /var/lib/apt/lists/*; \
    useradd --system --create-home --home-dir /var/lib/victim --shell /usr/sbin/nologin victim

# The cache is a real one.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends nginx; \
    rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/ /opt/websec/victim/
COPY kit/exploit-server/ /srv/exploit/
COPY labs/cache-poisoning/docker/ /opt/lab/docker/
COPY labs/cache-poisoning/services/ /opt/lab/services/
COPY labs/cache-poisoning/victims.php /opt/lab/victims.php
COPY labs/cache-poisoning/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec; \
    php -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);'

EXPOSE 8520 8521 8522
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
