# Saturday Market: ten stalls, each with a flaw in the way it takes an order.
# Build from the repository root (the compose file does it):  docker compose build business-logic
FROM php:8.3-apache-trixie

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY labs/business-logic/docker/ /opt/lab/docker/
COPY labs/business-logic/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8230
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
