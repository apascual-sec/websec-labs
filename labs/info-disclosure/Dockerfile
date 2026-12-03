# Pinned to Debian trixie (what the labs were built and tested on) so a future
# default-OS bump of the php image cannot silently break the build.
FROM php:8.2-apache-trixie

# git is needed to build the DevBlog lab's exposed .git repository at startup.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends git ca-certificates; \
    rm -rf /var/lib/apt/lists/*

COPY docker/php.ini        /usr/local/etc/php/conf.d/zz-lab.ini
COPY docker/app.conf       /etc/apache2/conf-enabled/zz-lab.conf
COPY docker/entrypoint.sh  /usr/local/bin/entrypoint.sh
COPY src/                  /var/www/html/
COPY reference/            /var/www/html/reference/

RUN set -eux; \
    chmod +x /usr/local/bin/entrypoint.sh; \
    chown -R www-data:www-data /var/www/html; \
    # Serve on 8081 so the player-facing URL matches the hints.
    sed -i 's/^Listen 80$/Listen 8081/' /etc/apache2/ports.conf; \
    sed -i 's/:80>/:8081>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 8081
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
