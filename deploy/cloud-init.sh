#!/bin/bash
# Vultr 서버를 만들 때 "Cloud-Init User Data" 칸에 이 내용을 그대로 붙여넣으세요.
# 서버가 처음 켜질 때 한 번 실행되고, 설치 기록은 서버의 /var/log/goodps-setup.log 에 남습니다.
export ADMIN_EMAIL='admin@goodps.co.kr'   # 관리자 로그인 아이디
export WANT_DOMAIN='goodps.co.kr'         # 이 도메인이 서버를 가리키면 https 가 자동 적용됩니다
exec > >(tee -a /var/log/goodps-setup.log) 2>&1
export DEBIAN_FRONTEND=noninteractive
apt-get -o DPkg::Lock::Timeout=600 update && apt-get -o DPkg::Lock::Timeout=600 install -y git ca-certificates
rm -rf /root/goodps-setup
git clone --depth 1 https://github.com/whaleguard/virtual-office-platform.git /root/goodps-setup \
  && bash /root/goodps-setup/deploy/setup.sh
