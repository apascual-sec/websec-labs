# Longwave: a radio station whose site, archive and studio each speak GraphQL.
# Build from the repository root (the compose file does it):  docker compose build graphql
FROM php:8.3-apache-trixie

# The same layer in every lab that needs somebody else's browser, so it is built only once.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends chromium fonts-liberation python3; \
    rm -rf /var/lib/apt/lists/*; \
    useradd --system --create-home --home-dir /var/lib/victim --shell /usr/sbin/nologin victim

# The GraphQL engine is webonyx/graphql-php (MIT). Only its src/ folder is needed: the app
# loads the classes itself.
ADD https://github.com/webonyx/graphql-php/archive/refs/tags/v15.54.6.tar.gz /tmp/graphql-php.tar.gz
RUN set -eux; \
    mkdir -p /opt/graphql-php; \
    tar -xzf /tmp/graphql-php.tar.gz -C /opt/graphql-php --strip-components=1 graphql-php-15.54.6/src graphql-php-15.54.6/LICENSE; \
    rm /tmp/graphql-php.tar.gz; \
    chown -R root:root /opt/graphql-php; \
    chmod -R a+rX /opt/graphql-php

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/ /opt/websec/victim/
COPY kit/exploit-server/ /srv/exploit/
COPY labs/graphql/docker/ /opt/lab/docker/
COPY labs/graphql/victims.php /opt/lab/victims.php
COPY labs/graphql/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec; \
    chmod -R a+rX /srv /opt/lab /opt/websec; \
    php -r 'require "/opt/graphql-php/src/GraphQL.php"; exit(class_exists("GraphQL\\GraphQL", false) ? 0 : 1);'

EXPOSE 8400 8401
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
