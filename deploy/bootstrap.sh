#!/bin/bash
# Cloud-Init 칸이 없는 업체(카페24 등)용. 서버에 root 로 접속해 한 번 실행합니다. 사용법은 deploy/README.md
# 접속이 끊겨도 설치는 끝까지 계속됩니다.
set -eu
umask 022
[ "$(id -u)" = 0 ] || { echo 'root 로 실행하세요. (sudo -i 후 다시)'; exit 1; }
export DEBIAN_FRONTEND=noninteractive
command -v git >/dev/null || { apt-get -o DPkg::Lock::Timeout=600 update && apt-get -o DPkg::Lock::Timeout=600 install -y git ca-certificates; }
rm -rf /root/goodps-setup
# SETUP_REF: 아직 main 에 합치지 않은 설치 도구를 쓸 때의 브랜치. 사이트 코드는 항상 main 에서 받습니다
git clone -q --depth 1 --branch "${SETUP_REF:-main}" "${REPO_URL:-https://github.com/whaleguard/virtual-office-platform.git}" /root/goodps-setup
export ADMIN_EMAIL="${ADMIN_EMAIL:-admin@goodps.co.kr}" WANT_DOMAIN="${WANT_DOMAIN-goodps.co.kr}"
LOG=/var/log/goodps-setup.log; touch $LOG; chmod 600 $LOG
setsid nohup bash /root/goodps-setup/deploy/setup.sh >> $LOG 2>&1 < /dev/null &
PID=$!
echo "설치를 시작했습니다. 5~10분 걸립니다. 접속이 끊기면 다시 접속해 'tail $LOG' 로 확인하세요."
tail -n 0 -f --pid=$PID $LOG || true
wait $PID
