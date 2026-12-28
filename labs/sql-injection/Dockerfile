# Thockwell — the SQL injection lab. One image, two roles (see docker/entrypoint.sh):
#   shop    the storefront: Apache + PHP, MariaDB and PostgreSQL in the same box
#   trade   the reseller portal: a separate LAMP box with its own MariaDB
#
# Build context is the repository root, so the image can take kit/ as well.
FROM php:8.3-apache-trixie

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends mariadb-server postgresql libpq-dev; \
    docker-php-ext-install -j"$(nproc)" mysqli pgsql; \
    a2enmod rewrite; \
    rm -rf /var/lib/apt/lists/*

COPY kit/lab-init.sh              /opt/websec/lab-init.sh
COPY labs/sql-injection/docker/   /opt/lab/docker/
COPY labs/sql-injection/db/       /opt/lab/db/
COPY labs/sql-injection/app/      /srv/thockwell/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv/thockwell; \
    chmod -R a+rX /srv/thockwell

EXPOSE 80
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
