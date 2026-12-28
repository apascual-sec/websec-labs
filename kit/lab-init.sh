#!/bin/bash
# Start-up helper shared by every v2 lab. Source it from the lab's entrypoint (running as root):
#
#   . /opt/websec/lab-init.sh
#   websec_flags <lab-id> <role> <flag-prefix> <slug> [<slug> ...]
#
# For each slug it fills FLAG[<slug>] with FLAG{<prefix>_<8 hex>}. The value is generated on the
# first start of the container and kept across restarts, so `docker compose restart` never
# changes a flag and `docker compose down` + `up` gives a fresh set. To pin one, set F_<SLUG>
# in the environment (slug in capitals, dashes as underscores).
#
# The SHA-256 of every flag is then published to the registry volume. That is all the hub
# ever sees: it recognises a submitted flag by its hash, and the plain values never leave
# the lab that owns them.

WEBSEC_STATE="${WEBSEC_STATE:-/var/lib/websec}"
WEBSEC_REGISTRY="${WEBSEC_REGISTRY:-/run/websec/registry}"
WEBSEC_GID=9999            # the hub's web user is in this group; no lab web user is
declare -gA FLAG

websec_flags() {
    local lab="$1" role="$2" prefix="$3"; shift 3
    local seed="$WEBSEC_STATE/seed" slug var val json=""
    mkdir -p "$seed"
    chmod 700 "$WEBSEC_STATE" "$seed"
    for slug in "$@"; do
        var="F_$(printf '%s' "$slug" | tr 'a-z-' 'A-Z_')"
        val="${!var:-}"
        case "$val" in *[!A-Za-z0-9_{}.-]*) echo "[websec] ignoring $var: only letters, digits and _ { } . - are allowed" >&2; val="" ;; esac
        [ -n "$val" ] || val="$(cat "$seed/$slug" 2>/dev/null || true)"
        [ -n "$val" ] || val="FLAG{${prefix}_$(od -An -N4 -tx1 /dev/urandom | tr -d ' \n')}"
        printf '%s' "$val" > "$seed/$slug"
        chmod 600 "$seed/$slug"
        FLAG[$slug]="$val"
        json+="${json:+,}\"$slug\":\"$(printf '%s' "$val" | sha256sum | cut -d' ' -f1)\""
        unset "$var"                       # keep pinned flags out of the web server's environment
    done
    mkdir -p "$WEBSEC_REGISTRY"
    chown 0:"$WEBSEC_GID" "$WEBSEC_REGISTRY"
    chmod 750 "$WEBSEC_REGISTRY"
    local file="$WEBSEC_REGISTRY/$lab.$role.json"
    printf '{"lab":"%s","role":"%s","started":%s,"hashes":{%s}}\n' "$lab" "$role" "$(date +%s)" "$json" > "$file.tmp"
    chown 0:"$WEBSEC_GID" "$file.tmp"
    chmod 640 "$file.tmp"
    mv -f "$file.tmp" "$file"

    # A heartbeat the hub can see: this is how it tells a running lab from a stopped one.
    ( while :; do : > "$WEBSEC_REGISTRY/$lab.$role.alive" 2>/dev/null || true; sleep 8; done ) &
}
