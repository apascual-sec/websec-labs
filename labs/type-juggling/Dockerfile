# Close Enough: a quiz machine that marks its answers with comparisons that forgive too much.
# Build from the repository root (the compose file does it):  docker compose build type-juggling
FROM php:8.3-apache-trixie

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY labs/type-juggling/docker/ /opt/lab/docker/
COPY labs/type-juggling/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8340
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
