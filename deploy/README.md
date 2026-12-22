# 운영 서버와 자동 설치

GitHub `main` 에 코드가 올라오면 서버가 2분 안에 스스로 받아 설치합니다. PC 는 꺼져 있어도 됩니다.

## 서버 만들기 (처음 한 번)

### 카페24 (이지업 서버호스팅 등)

1. 신청할 때 **Ubuntu 24.04**, 설치사항 **OS만 설치**를 고릅니다. 보안설정은 사용해도 됩니다.
   이미 "OS+APM" 으로 받은 새 서버라면 두 번째 줄을 `RESET_APM=1 bash /root/bootstrap.sh` 로 실행합니다. 기존 웹서버·DB 는 `/root/apm-backup-*` 에 보관하고 제거합니다.
2. 서버에 root 로 접속해 아래 두 줄을 실행합니다. 접속이 끊겨도 설치는 계속됩니다.

```bash
curl -fsSLo /root/bootstrap.sh https://raw.githubusercontent.com/whaleguard/virtual-office-platform/main/deploy/bootstrap.sh
bash /root/bootstrap.sh
```

3. 끝나면 아래 Vultr 4번부터와 같습니다. 카페24 는 백업이 고객 책임이므로 업로드 사진까지 별도로 백업해야 합니다.

### Vultr

1. Vultr › Compute › Instances › Create Instance: Shared CPU, 위치 Seoul, RAM 2GB 이상, **Ubuntu 24.04 x64**.
2. Additional Features 에서 Automatic Backups 는 켜 두고, **Cloud-Init User Data** 를 켜서 [`cloud-init.sh`](cloud-init.sh) 내용을 그대로 붙여넣습니다.
3. Deploy 를 누르고 10분쯤 뒤 `http://서버IP/` 를 엽니다. 설치 기록은 서버의 `/var/log/goodps-setup.log`.
4. 관리자 비밀번호는 서버 콘솔에서 `cat /root/goodps-admin.txt` 로 봅니다.
5. 도메인 DNS 의 A 레코드(`@`, `www`)를 서버 IP 로 바꾸면 https 가 자동으로 적용됩니다.
   https 가 되기 전에는 실제 고객 정보를 넣지 마세요.
6. 결제·알림톡 등 API 키는 `/srv/rooms/room01/shared/config.php` 에 넣습니다. 이 파일은 GitHub 에 올라가지 않고 새 버전을 설치해도 유지됩니다.

## 방 10개

서버 한 대를 `room01`~`room10` 으로 나눕니다. 방마다 리눅스 계정, 폴더(`/srv/rooms/방이름`), PHP 프로세스, 데이터베이스가 따로 있어서 한 사이트가 해킹돼도 다른 방의 파일과 DB 는 읽지 못합니다. CPU·메모리는 함께 씁니다.

- `room01` 은 굿파트너스페이스입니다. 아래 자동 설치와 되돌리기는 이 방에만 적용됩니다.
- 나머지 방은 `www` 폴더에 PHP·HTML 파일을 넣고 도메인을 연결하면 됩니다. 도메인이 서버를 가리키면 https 가 자동 적용됩니다.

| 명령 | 하는 일 |
| --- | --- |
| `rooms list` | 방, 도메인, 용량 |
| `rooms info room02` | 폴더와 DB 정보 |
| `rooms domain room02 example.com` | 도메인 연결 |

## 설치 순서 (room01)

| 단계 | 실패하면 |
| --- | --- |
| 새 폴더에 코드 받기, 라이브러리 설치, PHP 문법 검사 | 사이트는 그대로 |
| (DB 가 바뀌는 버전만) 점검 화면, DB 백업, DB 변경 | DB 를 백업으로 복구 |
| 서버 안에서만 열리는 주소로 [`healthcheck.txt`](healthcheck.txt) 화면 확인 | 사이트는 그대로 |
| 새 버전으로 교체한 뒤 같은 화면을 다시 확인 | 이전 버전으로 되돌림 |

실패한 커밋은 다시 시도하지 않고, 새 커밋이 올라오면 설치합니다. 결과는 `https://도메인/deploy-status.json` 에서 볼 수 있습니다.

화면이 열리는지만 확인합니다. 금액 계산이 틀리는 것 같은 내용 오류는 잡지 못하므로, 그럴 때는 `goodps rollback` 을 씁니다.

## DB 를 바꿀 때 지킬 것

- `install/schema.sql` 을 고치고, 같은 변경을 `install/migrations/날짜_이름.sql` 로 추가합니다. 서버가 파일마다 한 번만 실행합니다.
- 이미 올라간 마이그레이션 파일은 고치지 말고 새 파일을 만듭니다.
- 새 테이블은 `schema.sql` 에 `CREATE TABLE IF NOT EXISTS` 로만 넣어도 됩니다.
- 열이나 테이블 삭제는 그것을 쓰지 않는 버전이 나간 다음에 따로 합니다. 수동 되돌리기는 코드만 되돌리고 DB 는 그대로 두기 때문입니다.

## 서버 명령 (root)

| 명령 | 하는 일 |
| --- | --- |
| `goodps status` | 지금 버전과 최근 기록 |
| `goodps rollback` | 바로 이전 버전으로 되돌림. 새 커밋이 올라올 때까지 유지 |
| `goodps deploy` | 지금 바로 설치 (건너뛴 버전도 다시 시도) |
| `goodps domain 도메인` | https 바로 적용 |
| `goodps private` | 저장소를 비공개로 바꿀 때 쓰는 읽기 전용 키 표시 |
| `goodps self-update` | 배포 도구 자체를 최신으로. 보안 때문에 자동으로 하지 않음 |

## 알아 둘 점

- `main` 에 올릴 수 있는 사람은 실서버를 바꿀 수 있습니다. GitHub 계정에 2단계 인증을 켜 두세요.
- DB 는 매일 04:10 에 `/var/backups/goodps` 에 14일치 보관합니다. 같은 서버 안이라, 업로드 사진까지 지키려면 Vultr Automatic Backups 가 필요합니다.
- 비밀번호 재설정 메일은 메일 발송 서비스를 따로 연결해야 나갑니다. 이 설치에는 메일 서버가 없습니다.
