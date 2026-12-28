# Paddle: live bidding for a small auction house. Pages on Apache, a WebSocket server written
# by hand behind it, the people who follow links, the clerk, and a server for the attacker.
# Build from the repository root (the compose file does it):  docker compose build websockets
FROM php:8.3-apache-trixie

# The same layer in every lab that needs somebody else's browser, so it is built only once.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends chromium fonts-liberation python3; \
    rm -rf /var/lib/apt/lists/*; \
    useradd --system --create-home --home-dir /var/lib/victim --shell /usr/sbin/nologin victim

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/ /opt/websec/victim/
COPY kit/exploit-server/ /srv/exploit/
COPY labs/websockets/docker/ /opt/lab/docker/
COPY labs/websockets/victims.php /opt/lab/victims.php
COPY labs/websockets/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    a2enmod -q proxy proxy_http proxy_wstunnel; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec; \
    php -r 'exit(extension_loaded("pdo_sqlite") && function_exists("stream_socket_server") ? 0 : 1);'

EXPOSE 8440 8441
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
