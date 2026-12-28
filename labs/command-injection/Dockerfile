# Nightshift: an on-call toolbox whose eleven tools each build a command line out of what the
# operator typed, and a server for the attacker. Build from the repository root:
#     docker compose build command-injection
FROM php:8.3-apache-trixie

# Everything the tools run (curl, getent, grep, tar, du, wc) is already in the base image.
RUN set -eux; \
    for tool in check quoted validated blind report webhook words chars backup hidden label; do \
        useradd --system --no-create-home --shell /usr/sbin/nologin "ns_$tool"; \
    done; \
    command -v curl getent grep tar du wc timeout base64

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/queue.php /opt/websec/victim/queue.php
COPY kit/exploit-server/ /srv/exploit/
COPY labs/command-injection/docker/ /opt/lab/docker/
COPY labs/command-injection/services/ /opt/lab/services/
COPY labs/command-injection/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8240 8241
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
