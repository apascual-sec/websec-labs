# Paperjam: a print shop's back office that reads XML in every shape, one small service per tool,
# and a server for the attacker. Build from the repository root:  docker compose build xxe
FROM php:8.3-apache-trixie

# One system account per back-end service: a service can only read its own files.
RUN set -eux; \
    for name in invoice status template stamp logo quote contacts bulk archive spool; do \
        useradd --system --no-create-home --shell /usr/sbin/nologin "pj_$name"; \
    done

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/queue.php /opt/websec/victim/queue.php
COPY kit/exploit-server/ /srv/exploit/
COPY labs/xxe/docker/ /opt/lab/docker/
COPY labs/xxe/services/ /opt/lab/services/
COPY labs/xxe/dtd/ /opt/lab/dtd/
COPY labs/xxe/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8160 8161
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
