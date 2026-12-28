# Stopbath: a film lab whose eleven trays each take an upload and check it their own way.
# Build from the repository root:
#     docker compose build file-upload
FROM php:8.3-apache-trixie

# The web server passes each tray to its own program, so it needs its proxy modules.
RUN set -eux; \
    for tray in counter proofs prints negatives scans retouch albums drying contact frames labels; do \
        useradd --system --no-create-home --shell /usr/sbin/nologin "sb_$tray"; \
    done; \
    a2enmod -q proxy proxy_http; \
    php -m | grep -qi '^dom$'; php -m | grep -qi '^zlib$'; \
    command -v runuser sha256sum sha1sum

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY labs/file-upload/docker/ /opt/lab/docker/
COPY labs/file-upload/services/ /opt/lab/services/
COPY labs/file-upload/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8280
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
