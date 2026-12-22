#!/bin/bash
# 굿파트너스페이스 운영 서버 초기 설정 (Ubuntu 24.04, 새 서버 전용). 다시 실행해도 기존 데이터는 건드리지 않습니다.
set -Eeuo pipefail
umask 022
trap 'echo "설치가 ${LINENO}번째 줄에서 멈췄습니다."' ERR
[ "$(id -u)" = 0 ] || { echo 'root 로 실행하세요.'; exit 1; }
. /etc/os-release
[ "${ID:-}:${VERSION_ID:-}" = ubuntu:24.04 ] || { echo 'Ubuntu 24.04 에서만 동작합니다.'; exit 1; }

SRC=$(cd "$(dirname "$0")" && pwd)
REPO_URL=${REPO_URL:-https://github.com/whaleguard/virtual-office-platform.git}
BRANCH=${BRANCH:-main}
ADMIN_EMAIL=${ADMIN_EMAIL:-admin@goodps.co.kr}
WANT_DOMAIN=${WANT_DOMAIN:-}
for v in "$REPO_URL" "$BRANCH" "$ADMIN_EMAIL" "$WANT_DOMAIN"; do
  [[ $v =~ ^[A-Za-z0-9@:/._+-]*$ ]] || { echo "쓸 수 없는 글자가 있습니다: $v"; exit 1; }
done

# 업체가 미리 깔아 준 웹서버·DB(카페24 "OS+APM 설치")는 설정이 겹칩니다.
# RESET_APM=1 이면 기존 자료를 /root/apm-backup-* 로 옮긴 뒤 제거하고 새로 설치합니다.
if [ ! -d /srv/rooms ]; then
  APM=$(dpkg-query -W -f='${db:Status-Status} ${Package}\n' 2>/dev/null | awk '$1=="installed"{print $2}' | grep -E '^(apache2|libapache2-mod-|nginx|mysql-(server|client|common)|mariadb-(server|client|common)|php[0-9.]*(-|$)|libmysqlclient)' || true)
  OTHER=$(ss -Hltnp 2>/dev/null | awk '$4 ~ /:(80|443|3306)$/' || true)
  if [ -n "$APM$OTHER" ]; then
    echo "이미 설치된 웹서버·DB 가 있습니다: $(echo $APM)"; echo "$OTHER"
    echo "데이터베이스: $(ls -d /var/lib/mysql/*/ 2>/dev/null | xargs -r -n1 basename | xargs)"
    echo "웹 폴더: $(ls -A /var/www /var/www/html 2>/dev/null | xargs)"
    [ "${RESET_APM:-}" = 1 ] || { echo '새로 받은 서버이고 위 내용을 지워도 되면 RESET_APM=1 을 붙여 다시 실행하세요.'; exit 1; }
    [ -n "$APM" ] || { echo '패키지로 설치된 것이 아니라서 자동으로 제거할 수 없습니다. OS 만 설치로 다시 설치하세요.'; exit 1; }
    OLD=/root/apm-backup-$(date +%Y%m%d-%H%M%S); install -d -m 700 "$OLD"
    for svc in apache2 nginx mysql mariadb; do systemctl stop $svc 2>/dev/null || true; done
    for d in /var/lib/mysql /etc/mysql /etc/apache2 /etc/php /var/www; do [ ! -e $d ] || cp -a $d "$OLD/$(echo $d | tr / _)"; done
    export DEBIAN_FRONTEND=noninteractive
    apt-get -y -o DPkg::Lock::Timeout=600 purge $APM
    rm -rf /var/lib/mysql /etc/mysql /etc/apache2 /etc/php
    LEFT=$(ss -Hltnp 2>/dev/null | awk '$4 ~ /:(80|443|3306)$/' || true)
    [ -z "$LEFT" ] || { echo "아직 포트를 쓰는 프로그램이 있습니다: $LEFT"; exit 1; }
    echo "기존 자료는 $OLD 에 보관했습니다."
  fi
fi

echo '== 1. 프로그램 설치'
export DEBIAN_FRONTEND=noninteractive
APT='apt-get -y -o DPkg::Lock::Timeout=600'
$APT update
$APT install apache2 mariadb-server php8.3-fpm php8.3-mysql php8.3-curl php8.3-mbstring php8.3-gd php8.3-xml php8.3-zip php8.3-intl \
  composer git curl unzip openssl openssh-client cron certbot ufw fail2ban unattended-upgrades
ln -sfn /usr/share/zoneinfo/Asia/Seoul /etc/localtime; echo Asia/Seoul > /etc/timezone

if [ "$(awk '/MemTotal/{print $2}' /proc/meminfo)" -lt 3000000 ] && [ -z "$(swapon --noheadings 2>/dev/null)" ]; then
  if fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile >/dev/null && swapon /swapfile; then
    grep -q '^/swapfile ' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
  else rm -f /swapfile; fi
fi

echo '== 2. 폴더와 계정'
id goodps >/dev/null 2>&1 || useradd --system --create-home --home-dir /var/lib/goodps --shell /usr/sbin/nologin goodps
B=/srv/rooms/room01
install -m 755 "$SRC/rooms" /usr/local/sbin/rooms
install -d -m 700 /var/lib/goodps-state /var/backups/goodps
install -d -m 755 /etc/goodps
if [ ! -f /etc/goodps/deploy.conf ]; then
  cat > /etc/goodps/deploy.conf <<C
REPO_URL=$REPO_URL
BRANCH=$BRANCH
ADMIN_EMAIL=$ADMIN_EMAIL
WANT_DOMAIN=$WANT_DOMAIN
DOMAIN=
C
fi
# 저장소를 비공개로 바꿀 때 쓰는 읽기 전용 키
runuser -u goodps -- sh -c 'mkdir -p -m 700 ~/.ssh; [ -f ~/.ssh/id_ed25519 ] || ssh-keygen -q -t ed25519 -N "" -C goodps-server -f ~/.ssh/id_ed25519'

echo '== 3. 데이터베이스'
printf '[mysqld]\nbind-address=127.0.0.1\ninnodb_buffer_pool_size=256M\nmax_connections=80\n' > /etc/mysql/mariadb.conf.d/99-rooms.cnf
systemctl enable mariadb; systemctl restart mariadb
if [ ! -f /etc/goodps/db.cnf ]; then
  DBPW=$(openssl rand -hex 24)
  mariadb -e "CREATE DATABASE IF NOT EXISTS goodps CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER IF NOT EXISTS 'goodps'@'localhost'; ALTER USER 'goodps'@'localhost' IDENTIFIED BY '$DBPW';
    GRANT ALL PRIVILEGES ON goodps.* TO 'goodps'@'localhost';"
  (umask 077; printf '[client]\nuser=goodps\npassword=%s\ndefault-character-set=utf8mb4\n' "$DBPW" > /etc/goodps/db.cnf)
fi

echo '== 4. 방 10개와 PHP'
rooms init
# 공유기(NAT) 뒤의 서버는 자기 공인 IP 를 모르므로 따로 확인해 둡니다
PUBIP=$(curl -4 -fsS -m 10 https://checkip.amazonaws.com 2>/dev/null || true)
[[ $PUBIP =~ ^[0-9.]+$ ]] && echo "$PUBIP" > /etc/rooms/public-ip || true
install -d -m 755 $B/releases $B/shared $B/public
install -d -m 750 -o room01 -g room01 $B/shared/storage $B/shared/storage/logs $B/shared/uploads
rm -f /etc/php/8.3/fpm/pool.d/www.conf
cat > /etc/php/8.3/fpm/conf.d/99-goodps.ini <<'C'
expose_php=Off
display_errors=Off
log_errors=On
memory_limit=256M
upload_max_filesize=20M
post_max_size=200M
max_file_uploads=50
date.timezone=Asia/Seoul
C
# 새 버전으로 바꿀 때 처리 중인 요청(결제 등)이 끝날 때까지 기다립니다
sed -i 's/^;\?process_control_timeout *=.*/process_control_timeout = 60s/' /etc/php/8.3/fpm/php-fpm.conf
systemctl enable php8.3-fpm; systemctl restart php8.3-fpm

echo '== 5. 배포 도구와 웹서버'
install -m 755 "$SRC/goodps" /usr/local/sbin/goodps
install -m 644 "$SRC/maintenance.html" $B/public/maintenance.html
a2enmod -q proxy_fcgi setenvif rewrite headers expires ssl alias
a2dissite -q 000-default || true
install -m 644 "$SRC/empty.html" /srv/rooms/default/index.html
printf 'Alias /.well-known/acme-challenge/ /srv/rooms/acme/.well-known/acme-challenge/\n<Directory /srv/rooms/acme>\nRequire all granted\n</Directory>\n' > /etc/apache2/rooms-acme.conf
# 등록되지 않은 주소(IP 직접 접속 등)는 빈 안내 화면
printf '<VirtualHost *:80>\nServerName empty.invalid\nDocumentRoot /srv/rooms/default\n<Directory /srv/rooms/default>\nRequire all granted\n</Directory>\n</VirtualHost>\n' > /etc/apache2/sites-available/000-empty.conf
a2ensite -q 000-empty
goodps apache-config
systemctl enable apache2; systemctl restart apache2
install -d /etc/letsencrypt/renewal-hooks/deploy
printf '#!/bin/sh\nsystemctl reload apache2\n' > /etc/letsencrypt/renewal-hooks/deploy/goodps
chmod 755 /etc/letsencrypt/renewal-hooks/deploy/goodps

echo '== 6. 방화벽'
# SSH 포트가 22 가 아닌 업체도 있어, 지금 쓰는 포트를 찾아 모두 열어 둡니다 (접속이 끊기지 않게)
ssh_ports() {
  sshd -T 2>/dev/null | awk '$1=="port"{print $2}' || true
  ss -Hltnp 2>/dev/null | awk '/"sshd"/{print $4}' | sed 's/.*://' || true
  systemctl show ssh.socket -p Listen --value 2>/dev/null | sed -n 's/^.*:\([0-9]*\) (Stream).*/\1/p' || true
  echo "${SSH_CONNECTION:-}" | awk 'NF==4{print $4}'
}
SSH_PORTS=$(ssh_ports | grep -E '^[0-9]+$' | sort -un || true)
for p in ${SSH_PORTS:-22}; do ufw allow "$p/tcp" >/dev/null; echo "SSH 포트 허용: $p"; done
ufw allow 80/tcp >/dev/null; ufw allow 443/tcp >/dev/null
ufw --force enable

echo '== 7. 사이트 첫 설치'
[ -L $B/current ] || goodps first-install

echo '== 8. 예약 작업'
cat > /etc/systemd/system/goodps-deploy.service <<'C'
[Unit]
Description=goodps: GitHub 새 코드 확인 후 설치
After=network-online.target mariadb.service php8.3-fpm.service apache2.service
Wants=network-online.target
[Service]
Type=oneshot
ExecStart=/usr/local/sbin/goodps auto
C
cat > /etc/systemd/system/goodps-deploy.timer <<'C'
[Unit]
Description=goodps: 2분마다 새 코드 확인
[Timer]
OnBootSec=1min
OnUnitInactiveSec=2min
AccuracySec=10s
[Install]
WantedBy=timers.target
C
cat > /etc/cron.d/goodps <<'C'
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
10 4 * * * root goodps backup >> /var/log/goodps.log 2>&1
10 6 * * * root goodps daily
30 4 * * * root rooms backup >> /var/log/rooms.log 2>&1
17 * * * * root rooms certs >> /var/log/rooms.log 2>&1
C
cat > /etc/logrotate.d/goodps <<'C'
/var/log/goodps.log /var/log/rooms.log {
  monthly
  rotate 12
  compress
  missingok
  notifempty
}
C
systemctl daemon-reload
systemctl enable --now cron fail2ban goodps-deploy.timer

echo
echo '설치가 끝났습니다. 관리자 비밀번호 보기: cat /root/goodps-admin.txt'
goodps status
rooms list
