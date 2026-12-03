# Pinned to Debian trixie (what the labs were built and tested on) so a future
# default-OS bump of the php image cannot silently break the build.
FROM php:8.2-apache-trixie

# wkhtmltopdf (SSRF-to-PDF lab), zip ext (zip-slip lab), mod_rewrite (PUT/WebDAV lab).
# The base image's Debian no longer ships wkhtmltopdf in apt, so install the official
# static .deb (patched-qt build); apt resolves its runtime deps. arch-aware (amd64/arm64).
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends ca-certificates wget libzip-dev; \
    docker-php-ext-install zip; \
    a2enmod rewrite; \
    arch="$(dpkg --print-architecture)"; \
    wget -qO /tmp/wkhtmltox.deb "https://github.com/wkhtmltopdf/packaging/releases/download/0.12.6.1-3/wkhtmltox_0.12.6.1-3.bookworm_${arch}.deb"; \
    apt-get install -y --no-install-recommends /tmp/wkhtmltox.deb; \
    rm -f /tmp/wkhtmltox.deb; \
    rm -rf /var/lib/apt/lists/*

COPY docker/php.ini        /usr/local/etc/php/conf.d/zz-lab.ini
COPY docker/app.conf       /etc/apache2/conf-enabled/zz-lab.conf
COPY docker/entrypoint.sh  /usr/local/bin/entrypoint.sh
COPY src/                  /var/www/html/
COPY reference/            /var/www/html/reference/

RUN set -eux; \
    chmod +x /usr/local/bin/entrypoint.sh; \
    chown -R www-data:www-data /var/www/html; \
    # Serve on 8080 so the player-facing URL (and the SSRF target) match inside and out.
    sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf; \
    sed -i 's/:80>/:8080>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
