FROM php:8.2-apache

COPY docker/php.ini        /usr/local/etc/php/conf.d/zz-lab.ini
COPY docker/app.conf       /etc/apache2/conf-enabled/zz-lab.conf
COPY docker/entrypoint.sh  /usr/local/bin/entrypoint.sh
COPY src/                  /var/www/html/

# Flags for the read-only labs live outside the web root; the two RCE flags
# come from the environment (see docker-compose.yml) so they need code exec.
RUN set -eux; \
    mkdir -p /flags; \
    printf 'FLAG{null_byte_truncat3s_the_suffix}\n' > /flags/nullbyte.flag; \
    printf 'FLAG{absolut3_path_no_travers4l}\n'     > /flags/absolute.flag; \
    printf 'FLAG{d0uble_url_encode_bypass}\n'       > /flags/double.flag; \
    printf 'FLAG{nested_dotdot_surviv3s_strip}\n'   > /flags/nested.flag; \
    chmod 755 /flags; \
    chmod 644 /flags/*.flag; \
    chmod +x /usr/local/bin/entrypoint.sh; \
    chown -R www-data:www-data /var/www/html

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
