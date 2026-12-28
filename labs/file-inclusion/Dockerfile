# Cairn: a mountain club's site whose twelve sections each show a file chosen in the address,
# and a server for the attacker. Build from the repository root:
#     docker compose build file-inclusion
FROM php:8.3-apache-trixie

# The web server passes each section to its own program, so it needs its proxy modules.
RUN set -eux; \
    for section in guide maps lang huts gear news stats badges photos themes notices postcards; do \
        useradd --system --no-create-home --shell /usr/sbin/nologin "ca_$section"; \
    done; \
    a2enmod -q proxy proxy_http; \
    php -m | grep -qi '^phar$'; \
    command -v runuser sha256sum

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/queue.php /opt/websec/victim/queue.php
COPY kit/exploit-server/ /srv/exploit/
COPY labs/file-inclusion/docker/ /opt/lab/docker/
COPY labs/file-inclusion/services/ /opt/lab/services/
COPY labs/file-inclusion/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8260 8261
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
