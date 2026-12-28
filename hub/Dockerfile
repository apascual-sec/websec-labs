# The hub: lab catalogue, briefings, flag submission and progress.
#
# Build context is the repository root. The lab manifests and reference pages are copied into
# the image, so the hub needs no access to the checkout at run time (a bind mount from a folder
# such as ~/Documents makes macOS ask for permission and stalls the engine until someone answers).
FROM php:8.3-apache-trixie AS manifests
COPY labs/ /tmp/labs/
RUN set -eux; \
    mkdir -p /srv/labs; \
    cd /tmp/labs; \
    for lab in */; do \
        lab="${lab%/}"; \
        [ -f "$lab/lab.json" ] || continue; \
        mkdir -p "/srv/labs/$lab"; \
        cp "$lab/lab.json" "/srv/labs/$lab/"; \
        if [ -d "$lab/reference" ]; then cp -r "$lab/reference" "/srv/labs/$lab/"; fi; \
    done

FROM php:8.3-apache-trixie

RUN set -eux; \
    a2enmod rewrite; \
    groupadd -g 9999 websec; \
    usermod -aG websec www-data; \
    install -d -o www-data -g www-data -m 0750 /var/lib/websec-hub

COPY hub/apache.conf /etc/apache2/sites-available/000-default.conf
COPY hub/app/ /srv/hub/
COPY --from=manifests /srv/labs/ /srv/labs/

EXPOSE 80
