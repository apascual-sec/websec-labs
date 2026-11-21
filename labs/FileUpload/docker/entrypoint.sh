#!/bin/bash
set -e

# ---- flags -----------------------------------------------------------------
# RCE / file-read labs read their flag from a file under /flags (outside the web
# root). Values come from the environment so docker-compose can override them;
# they must match the defaults in src/lib.php (FLAGS()).
mkdir -p /flags
write_flag () { printf '%s\n' "$2" > "/flags/$1.flag"; }
write_flag clientside  "${F_CLIENTSIDE:-FLAG{upload_4b1c7e90}}"
write_flag contenttype "${F_CONTENTTYPE:-FLAG{upload_a3f80d21}}"
write_flag extension   "${F_EXTENSION:-FLAG{upload_7e2c9b54}}"
write_flag magic       "${F_MAGIC:-FLAG{upload_0d6fa3c8}}"
write_flag traversal   "${F_TRAVERSAL:-FLAG{upload_c91a4b7f}}"
write_flag htaccess    "${F_HTACCESS:-FLAG{upload_5f0e82a6}}"
write_flag svgxxe      "${F_SVGXXE:-FLAG{upload_9c35e0b7}}"
write_flag race        "${F_RACE:-FLAG{upload_e41b6d2a}}"
write_flag zipslip     "${F_ZIPSLIP:-FLAG{upload_6b8f03c5}}"
write_flag putdav      "${F_PUTDAV:-FLAG{upload_83a0c7e1}}"
chmod 755 /flags
chmod 644 /flags/*.flag

# ---- writable upload areas --------------------------------------------------
for d in clientside contenttype extension magic traversal htaccess ssrfpdf svgxxe race zipslip; do
    mkdir -p "/var/www/html/u_${d}/store"
done
mkdir -p /var/www/html/u_zipslip/store/extract
mkdir -p /var/www/html/u_putdav/files
chown -R www-data:www-data /var/www/html/u_*
# the traversal lab's theme file must be overwritable by the web user
chmod 664 /var/www/html/u_traversal/theme/skin.php || true

exec apache2-foreground
