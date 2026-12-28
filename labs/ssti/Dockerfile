# Confetti: a card studio whose ten tools paste what the customer types into a template, in
# six template engines and four languages. Build from the repository root:
#     docker compose build ssti
FROM node:22-slim AS node
WORKDIR /opt/node
RUN npm install --omit=dev --no-audit --no-fund nunjucks@3.2.4

FROM php:8.3-apache-trixie

# Python engines (Jinja2, Mako, Tornado) and Ruby (ERB) come from Debian. Twig comes from its
# own repository: only its src/ folder is needed, services/twig.php loads the classes itself.
ADD https://github.com/twigphp/Twig/archive/refs/tags/v3.14.0.tar.gz /tmp/twig.tar.gz
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends python3 python3-jinja2 python3-mako python3-tornado ruby; \
    rm -rf /var/lib/apt/lists/*; \
    mkdir -p /opt/twig; \
    tar -xzf /tmp/twig.tar.gz -C /opt/twig --strip-components=1 Twig-3.14.0/src; \
    rm /tmp/twig.tar.gz; \
    for tool in greeting thanks rsvp countdown seating partypage labels signature reminder newsletter; do \
        useradd --system --no-create-home --shell /usr/sbin/nologin "cf_$tool"; \
    done

COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /opt/node/node_modules /opt/node/node_modules

COPY kit/lab-init.sh kit/client-init.sh /opt/websec/
COPY kit/victim/queue.php /opt/websec/victim/queue.php
COPY kit/exploit-server/ /srv/exploit/
COPY labs/ssti/docker/ /opt/lab/docker/
COPY labs/ssti/services/ /opt/lab/services/
COPY labs/ssti/app/ /srv/app/

RUN set -eux; \
    cp /opt/lab/docker/php.ini /usr/local/etc/php/conf.d/zz-lab.ini; \
    chmod +x /opt/lab/docker/entrypoint.sh; \
    chown -R root:root /srv /opt/lab /opt/websec /opt/twig /opt/node; \
    chmod -R a+rX /srv /opt/lab /opt/websec /opt/twig /opt/node; \
    node -e "require('/opt/node/node_modules/nunjucks')"; \
    python3 -c "import jinja2, mako, tornado"; \
    ruby -rerb -e "ERB"

EXPOSE 8200 8201
ENTRYPOINT ["/opt/lab/docker/entrypoint.sh"]
