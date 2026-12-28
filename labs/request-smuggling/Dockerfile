# Poste Restante: a village post office's website. A counter written by hand in front of six
# departments written by hand, a new counter (nginx) in front of three more, the customers who
# call in, and a server for the attacker.
# Build from the repository root (the compose file does it):  docker compose build request-smuggling
FROM php:8.3-apache-trixie

# The same layer in every lab that needs somebody else's browser, so it is built only once.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends chromium fonts-liberation python3; \
    rm -rf /var/lib/apt/lists/*; \
    useradd --system --create-home --home-dir /var/lib/victim --shell /usr/sbin/nologin victim

# The new counter is a real nginx, and the queue display runs on hypercorn, which speaks HTTP/2.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends nginx python3-hypercorn; \
    rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default; \
    useradd --system --no-create-home --shell /usr/sbin/nologin postal

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/ /opt/websec/victim/
COPY kit/exploit-server/ /srv/exploit/
COPY labs/request-smuggling/docker/ /opt/lab/docker/
COPY labs/request-smuggling/victims.php /opt/lab/victims.php
COPY labs/request-smuggling/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec; \
    python3 -m py_compile /srv/app/counter.py /srv/app/offices.py /srv/app/live.py; \
    python3 -c 'import hypercorn, h2'

EXPOSE 8540 8541 8542
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
