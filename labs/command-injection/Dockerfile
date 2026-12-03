# Pinned to Debian trixie (what the labs were built and tested on) so a future
# default-OS bump of the php image cannot silently break the build.
FROM php:8.2-apache-trixie

# Runtime tools the labs shell out to: ping/sleep (time-based), curl + dnsutils
# (out-of-band callbacks), tar (argument-injection lab).
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        ca-certificates curl iputils-ping dnsutils tar; \
    a2enmod rewrite; \
    # Tiny setuid helper for the SysPanel (disable_functions) lab: it prints that
    # lab's flag only when executed, and is execute-only so it can't be read as a file.
    apt-get install -y --no-install-recommends gcc libc6-dev; \
    printf '%s\n' \
      '#include <stdio.h>' \
      '#include <unistd.h>' \
      'int main(void){ setuid(0); FILE*f=fopen("/flags/disablefunc.flag","r"); if(!f){return 1;}' \
      '  char b[256]; size_t n; while((n=fread(b,1,sizeof b,f))>0){fwrite(b,1,n,stdout);} fclose(f); return 0; }' \
      > /tmp/flagd.c; \
    gcc -O2 -o /usr/local/bin/flagd /tmp/flagd.c; \
    rm -f /tmp/flagd.c; \
    apt-get purge -y gcc libc6-dev; apt-get autoremove -y; \
    rm -rf /var/lib/apt/lists/*

COPY docker/php.ini        /usr/local/etc/php/conf.d/zz-lab.ini
COPY docker/app.conf       /etc/apache2/conf-enabled/zz-lab.conf
COPY docker/entrypoint.sh  /usr/local/bin/entrypoint.sh
COPY src/                  /var/www/html/
COPY reference/            /var/www/html/reference/

RUN set -eux; \
    chmod +x /usr/local/bin/entrypoint.sh; \
    chown -R www-data:www-data /var/www/html; \
    # Serve on 8082 so the player-facing URL (and the OOB target) match inside and out.
    sed -i 's/^Listen 80$/Listen 8082/' /etc/apache2/ports.conf; \
    sed -i 's/:80>/:8082>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 8082
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
