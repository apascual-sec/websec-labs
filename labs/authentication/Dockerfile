# The Ferryman: a hotel whose ten back-office systems each have their own login, and a
# server for the attacker. Build from the repository root:  docker compose build authentication
FROM php:8.3-apache-trixie

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/queue.php /opt/websec/victim/queue.php
COPY kit/exploit-server/ /srv/exploit/
COPY labs/authentication/docker/ /opt/lab/docker/
COPY labs/authentication/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8220 8221
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
