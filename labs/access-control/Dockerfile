# Callsheet: the crew portal of a small theatre, and the gateway in front of it.
# Build from the repository root (the compose file does it):  docker compose build access-control
FROM php:8.3-apache-trixie

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY labs/access-control/docker/ /opt/lab/docker/
COPY labs/access-control/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8180
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
