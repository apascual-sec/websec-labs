#!/bin/bash
set -e

# Debian locks /var/log/apache2 to root:adm (0750); the PHP user (www-data) must be able
# to read the logs for the read-log and log-poisoning labs. Loosen it for the lab only.
mkdir -p /var/log/apache2
chmod 755 /var/log/apache2

# Seed the "read the access log" lab with a leaked session token.
cat > /var/log/apache2/readlog.log <<'LOG'
10.0.0.9 - - [21/Nov/2026:09:41:02 +0000] "GET /assets/app.js HTTP/1.1" 200 1810 "-" "Mozilla/5.0"
10.0.0.9 - admin [21/Nov/2026:09:41:17 +0000] "GET /login?user=admin&token=FLAG{t0ken_leaked_in_access_log} HTTP/1.1" 302 0 "-" "curl/8.4.0"
10.0.0.9 - - [21/Nov/2026:09:41:20 +0000] "GET /dashboard HTTP/1.1" 200 2044 "-" "Mozilla/5.0"
LOG

# php:8.2-apache ships access.log as a symlink to /dev/stdout. That sends logs to
# the container's stdout and makes the file unreadable via LFI, which breaks the
# log-poisoning lab. Replace it with a real file Apache can append to and PHP can read.
rm -f /var/log/apache2/access.log
touch /var/log/apache2/access.log
chmod 644 /var/log/apache2/*.log

exec apache2-foreground
