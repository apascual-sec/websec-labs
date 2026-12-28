# Gatefold: a record club whose ten rooms each check a signed pass in their own way, and a
# server for the attacker. Build from the repository root:  docker compose build jwt
FROM php:8.3-apache-trixie

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/queue.php /opt/websec/victim/queue.php
COPY kit/exploit-server/ /srv/exploit/
COPY labs/jwt/docker/ /opt/lab/docker/
COPY labs/jwt/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8190 8191
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
