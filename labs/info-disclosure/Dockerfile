# Slipway: a small marina's site that gives away more than it means to.
# Build from the repository root (the compose file does it):  docker compose build info-disclosure
FROM php:8.3-apache-trixie

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY labs/info-disclosure/docker/ /opt/lab/docker/
COPY labs/info-disclosure/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8300
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
