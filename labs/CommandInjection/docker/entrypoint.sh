#!/bin/bash
set -e

# ---- flags -----------------------------------------------------------------
# Labs read their flag from a file under /flags (outside the web root). Values come
# from the environment so docker-compose can override them; they must match the
# defaults in src/lib.php (FLAGS()).
mkdir -p /flags
write_flag () { printf '%s\n' "$2" > "/flags/$1.flag"; }
# NB: keep the default in its own variable. Writing "${F_X:-FLAG{...}}" inline is wrong —
# the } closing FLAG{...} also closes the ${...} expansion, leaving a stray } on the value.
d_inband='FLAG{cmdi_3c7a1f08}';      write_flag inband      "${F_INBAND:-$d_inband}"
d_blindtime='FLAG{cmdi_9e24b6d1}';   write_flag blindtime   "${F_BLINDTIME:-$d_blindtime}"
d_redirect='FLAG{cmdi_5a0f83c7}';    write_flag redirect    "${F_REDIRECT:-$d_redirect}"
d_oob='FLAG{cmdi_2d71e4a9}';         write_flag oob         "${F_OOB:-$d_oob}"
d_bypasswords='FLAG{cmdi_7f3c05b2}'; write_flag bypasswords "${F_BYPASSWORDS:-$d_bypasswords}"
d_bypasschars='FLAG{cmdi_b8e16a40}'; write_flag bypasschars "${F_BYPASSCHARS:-$d_bypasschars}"
d_arginject='FLAG{cmdi_041d7fae}';   write_flag arginject   "${F_ARGINJECT:-$d_arginject}"
d_disablefunc='FLAG{cmdi_c6920b3d}'; write_flag disablefunc "${F_DISABLEFUNC:-$d_disablefunc}"
d_capstone='FLAG{cmdi_e37a58f1}';    write_flag capstone    "${F_CAPSTONE:-$d_capstone}"
d_commix='FLAG{cmdi_1b4fd9c6}';      write_flag commix      "${F_COMMIX:-$d_commix}"
chmod 755 /flags
chmod 644 /flags/*.flag

# SysPanel (disable_functions lab): its flag must NOT be readable by the PHP user.
# Only the setuid helper /usr/local/bin/flagd (root) can read it — so the player is
# forced to run a command, not just file_get_contents() it.
chown root:root /flags/disablefunc.flag
chmod 600 /flags/disablefunc.flag
if [ -f /usr/local/bin/flagd ]; then
    chown root:root /usr/local/bin/flagd
    chmod 4711 /usr/local/bin/flagd      # setuid, execute-only for others
fi

# ---- writable / served areas ------------------------------------------------
# ReportGen writes output here; HookTest's collector logs here; BackupTool drops
# archives + checkpoint output here. All must be writable by www-data and served.
for d in redirect oob arginject; do
    mkdir -p "/var/www/html/u_${d}/store"
done
chown -R www-data:www-data /var/www/html/u_redirect/store \
                           /var/www/html/u_oob/store \
                           /var/www/html/u_arginject/store

exec apache2-foreground
