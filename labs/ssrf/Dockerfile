# Dogear: a reading shelf that fetches addresses for you, the internal services behind it and a
# server for the attacker. Build from the repository root:  docker compose build ssrf
FROM php:8.3-apache-trixie

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends redis-server iproute2; \
    rm -rf /var/lib/apt/lists/*; \
    useradd --system --no-create-home --shell /usr/sbin/nologin intra

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/queue.php /opt/websec/victim/queue.php
COPY kit/exploit-server/ /srv/exploit/
COPY labs/ssrf/docker/ /opt/lab/docker/
COPY labs/ssrf/intra/ /opt/lab/intra/
COPY labs/ssrf/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8150 8151
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
