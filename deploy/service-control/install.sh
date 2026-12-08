#!/bin/bash
set -euo pipefail
source=/var/tmp/simanis-service-control-release
backup=/var/backups/simanis/service-control-20261208
test ! -e "$backup/READY"
test ! -e /etc/systemd/system/simanis-service-control.service
install -d -m 700 "$backup"
front_config=$(python3 - <<'PY'
from pathlib import Path
import re
matches=[]
for p in Path('/etc/apache2/sites-enabled').glob('*.conf'):
    if p.is_file() and re.search(r'^\s*DocumentRoot\s+"?/var/www/frontendnotaris"?\s*$',p.read_text(),re.M):
        matches.append(p.resolve())
assert len(matches)==1, 'Expected one frontend vhost'
print(matches[0])
PY
)
cp -a "$front_config" "$backup/frontend-vhost.conf"
printf '%s\n' "$front_config" > "$backup/frontend-vhost-path"
rollback() {
    cp -a "$backup/frontend-vhost.conf" "$front_config"
    systemctl stop simanis-service-control 2>/dev/null || true
    apache2ctl configtest && systemctl reload apache2 || true
}
trap rollback ERR
install -o root -g root -m 755 "$source/server.py" /usr/local/libexec/simanis-service-control.py
install -o root -g root -m 755 "$source/simanis-service-auth" /usr/local/sbin/simanis-service-auth
install -o root -g root -m 755 "$source/simanis-php-fpm-control" /usr/local/sbin/simanis-php-fpm-control
install -o root -g root -m 644 "$source/simanis-service-control.service" /etc/systemd/system/simanis-service-control.service
install -o root -g root -m 440 "$source/sudoers" /etc/sudoers.d/simanis-service-control
visudo -cf /etc/sudoers.d/simanis-service-control
install -o root -g root -m 644 "$source/apache.inc" /etc/apache2/simanis-service-control.inc
python3 - "$front_config" <<'PY'
from pathlib import Path
import sys,re
p=Path(sys.argv[1]);s=p.read_text()
s,n=re.subn(r'(^\s*DocumentRoot\s+"?/var/www/frontendnotaris"?\s*$)',r'\1\n    Include /etc/apache2/simanis-service-control.inc',s,count=1,flags=re.M)
assert n==1
p.write_text(s)
PY
a2enmod proxy_http >/dev/null
apache2ctl configtest
systemctl daemon-reload
systemctl enable --now simanis-service-control
systemctl reload apache2
status=$(curl -sS --max-time 5 -o /dev/null -w '%{http_code}' http://127.0.0.1/service-control/php-fpm)
test "$status" = 401
status=$(curl -sS --max-time 15 -H 'Authorization: Bearer 999999999999999999|invalidtokenfortesting12345' -o /dev/null -w '%{http_code}' http://127.0.0.1/service-control/php-fpm)
test "$status" = 401
sudo -u www-data sudo -n /usr/local/sbin/simanis-php-fpm-control status
sudo -u www-data sudo -n /usr/local/sbin/simanis-php-fpm-control start
touch "$backup/READY"
printf 'RECOVERY_CONTROL_READY\n'
trap - ERR
