# Gantry: a small hosting company's server. Many sites behind one address, a proxy or three
# in front, and a server for the attacker.
# Build from the repository root (the compose file does it):  docker compose build host-header
FROM php:8.3-apache-trixie

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/queue.php /opt/websec/victim/queue.php
COPY kit/exploit-server/ /srv/exploit/
COPY labs/host-header/docker/ /opt/lab/docker/
COPY labs/host-header/services/ /opt/lab/services/
COPY labs/host-header/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec; \
    php -r 'exit(function_exists("curl_init") && class_exists("DOMDocument") ? 0 : 1);'

EXPOSE 8500 8501 8502
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
