# Sawhorse: a tool library that hands MongoDB whatever its visitors write.
# Build from the repository root (the compose file does it):  docker compose build nosql-injection
FROM mongo:8.0 AS mongo

FROM php:8.3-apache-trixie

# The database server is the one from the official MongoDB image. It runs inside this
# container, on its loopback, as its own user. The PHP driver is built from PECL.
COPY --from=mongo /usr/bin/mongod /usr/local/bin/mongod
RUN set -eux; \
    MAKEFLAGS="-j$(nproc)" pecl install mongodb; \
    docker-php-ext-enable mongodb; \
    rm -rf /tmp/pear; \
    useradd --system --home-dir /var/lib/mongodb --shell /usr/sbin/nologin mongodb; \
    install -d -o mongodb -g mongodb -m 0750 /var/lib/mongodb /var/log/mongodb; \
    mongod --version; \
    php -r 'exit(extension_loaded("mongodb") ? 0 : 1);'; \
    command -v runuser

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY labs/nosql-injection/docker/ /opt/lab/docker/
COPY labs/nosql-injection/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec

EXPOSE 8380
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
