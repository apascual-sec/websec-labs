FROM php:8.2-apache

COPY docker/php.ini        /usr/local/etc/php/conf.d/zz-lab.ini
COPY docker/app.conf       /etc/apache2/conf-enabled/zz-lab.conf
COPY docker/entrypoint.sh  /usr/local/bin/entrypoint.sh
COPY src/                  /var/www/html/

# Flags for the read-only labs live outside the web root; the two RCE flags
# come from the environment (see docker-compose.yml) so they need code exec.
RUN set -eux; \
    mkdir -p /flags; \
    printf 'FLAG{inclusio_a3f90c17}\n' > /flags/load.flag; \
    printf 'FLAG{inclusio_7c21b8e4}\n' > /flags/download.flag; \
    printf 'FLAG{inclusio_1f6d4a90}\n' > /flags/lang.flag; \
    printf 'FLAG{inclusio_9b03e7c5}\n' > /flags/docs.flag; \
    chmod 755 /flags; \
    chmod 644 /flags/*.flag; \
    chmod +x /usr/local/bin/entrypoint.sh; \
    chown -R www-data:www-data /var/www/html

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
