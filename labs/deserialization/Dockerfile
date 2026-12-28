# The Cloakroom: ten hooks that each rebuild a PHP object from the ticket they are handed.
# Build from the repository root:
#     docker compose build deserialization
FROM php:8.3-apache-trixie

# The web server passes each hook to its own program, so it needs its proxy modules.
RUN set -eux; \
    for hook in tamper types reference tostring destruct wakeup chain signed filter manager; do \
        useradd --system --no-create-home --shell /usr/sbin/nologin "ck_$hook"; \
    done; \
    a2enmod -q proxy proxy_http; \
    command -v runuser sha256sum

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY labs/deserialization/docker/ /opt/lab/docker/
COPY labs/deserialization/services/ /opt/lab/services/
COPY labs/deserialization/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8320
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
