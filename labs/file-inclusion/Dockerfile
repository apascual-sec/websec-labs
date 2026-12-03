# Pinned to Debian trixie (what the labs were built and tested on) so a future
# default-OS bump of the php image cannot silently break the build.
FROM php:8.2-apache-trixie

COPY docker/php.ini        /usr/local/etc/php/conf.d/zz-lab.ini
COPY docker/app.conf       /etc/apache2/conf-enabled/zz-lab.conf
COPY docker/entrypoint.sh  /usr/local/bin/entrypoint.sh
COPY src/                  /var/www/html/

# Flags are generated at container start (docker/entrypoint.sh): the read-only labs
# get a file under /flags, the two RCE labs get an environment variable.
RUN set -eux; \
    chmod +x /usr/local/bin/entrypoint.sh; \
    chown -R www-data:www-data /var/www/html; \
    # Serve on 8001 like the published port, same as the other modules.
    sed -i 's/^Listen 80$/Listen 8001/' /etc/apache2/ports.conf; \
    sed -i 's/:80>/:8001>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 8001
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
