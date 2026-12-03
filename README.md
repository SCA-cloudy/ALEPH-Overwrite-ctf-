# Overwrite — 의료 법정 미스터리 boot2root CTF

![poster](images/poster.png)

팀 KLOAD가 ALEPH 과정 중 자체 제작한 boot2root CTF 머신입니다.

> ⚠️ 이 문서에는 **실제 플래그와 풀이 전 과정**이 포함되어 있습니다. 직접 풀어보고 싶다면 `docs/04-walkthrough.md`는 나중에 열어보세요.

## 시나리오 한 줄 소개

의료사고로 딸을 잃은 아버지에게 병원이 내민 의무기록은 수정본이었다. 조사관 서정을 돕는 익명 "협력자"가 되어, 포트 노킹부터 웹 게시판 권한상승, Shamir 3-of-3 비밀 복원까지 이어지는 병원 서버를 파고든다.

| 항목 | 내용 |
| --- | --- |
| 장르 | 의료 법정 미스터리 · 추리 웹게임형 boot2root CTF |
| 카테고리 | Web, Privilege Escalation, Crypto, Forensics |
| 난이도 | Hard (예상 3.5~5시간) |
| 대상 OS | Ubuntu Server 22.04 LTS |
| 네트워크 | Host-only (외부 인터넷 비연결, 리버스 셸은 플레이어 Kali로만) |
| 플래그 형식 | `OVERWRITE{영문+숫자_문자열}` |

## 공격 체인 요약

```
정찰(nmap)
  → 이미지 단서(exiftool/HTML 주석/steghide) → 포트 노킹
  → 8080 게시판 guest 로그인 → ffuf 퍼징 → robots.txt → base64 계정 백업
  → 비번 초기화 흔적(.pwreset_D1.bak) → member(dy.lee) 로그인
  → 업로드 확장자 우회(.phtml) → 리버스 셸 → dangjik (userflag)
  → 제한된 sudo로 config.php.bak 열람 → director 계정 획득
  → 3개 금고(zip 크래킹 / steghide, strings, 토큰 API) → Shamir 3조각 복원
  → root (rootflag)
```

## 챕터 구성

| 챕터 | 제목(서류) | 권한 | 핵심 기법 |
| --- | --- | --- | --- |
| 프롤로그 | 조정 신청서 | 없음 | 서류 읽기 |
| 1장 | 홈페이지 공지 | 외부인 | EXIF·HTML 주석·steghide → 포트 노킹 |
| 2장 | 당직실 게시글 | guest | 403 → 면허증 벽 → ffuf 파일 퍼징 → Base64 |
| 3장 | 근무표 | member → dangjik | 비번 재설정 흔적 → 업로드 확장자 우회 → 리버스 셸 |
| 4장 | 전산실 인계장 | director | 제한된 sudo → 평문 자격증명 재사용 |
| 5장 | 원본 | root | zip 크래킹·steghide·바이너리 분석·로컬 API → ssss-combine |
| 에필로그 | 조사 보고서 | — | 연출만 |

## 제작 과정

기획 값(네트워크·계정·파일 위치·플래그 등)을 먼저 확정한 뒤, **Claude(AI)로 OVA 초안을 생성**하고 팀원이 검수·수정하는 방식으로 제작했습니다. 순서는 기획 값 확정 → Claude로 OVA 초안 생성 → 웹·CLI 담당 검수·수정 → 무연출 전체 풀이 1회 통과 → 게임 UI 결합 → 회귀 테스트 → 팀원 교차 플레이였습니다. 배포 전 체크리스트에도 "Claude 생성 초안의 설정 주석에 남은 비밀값" 제거 항목이 포함돼 있습니다. 자세한 명세는 `docs/01-기획서-초안.md`의 "9. 기술 사양 (OVA 초안 생성용)" 참고.

## 게임 시스템

이 CTF는 단순 터미널 문제가 아니라 **정적 웹게임 UI와 결합된 구조**입니다. 공격 대상 서버(OVA)와는 통신하지 않는 별도의 정적 사이트가 있고, 플레이어가 터미널에서 찾은 값(접속 코드·열람번호·플래그 등)을 UI 입력칸에 직접 입력하면, 그 단계에 맞는 **비하인드 스토리 연출**이 풀립니다. "덧칠 벗기기" 연출이라고 해서, 처음엔 검은 막대로 가려진 서류(수술기록지 집도의 칸 등)가 값을 입력할 때마다 한 칸씩 드러나는 방식입니다. 엔딩(rootflag 입력)까지 가면 모든 막대가 걷히고 전체 진실이 공개됩니다. 자세한 체크포인트 값과 UI 구조는 `docs/01-기획서-초안.md`의 "7. 게임 시스템과 UI" 참고.

## 사용 도구

`netdiscover`, `nmap`, `exiftool`, `steghide`, `ffuf`, `curl`, `nc`, `unzip`/`fcrackzip`, `strings`, `ss`, `find`, `knock`

## 플래그

| 단계 | 값 |
| --- | --- |
| User | `FLAG{39fa70f4b3a76e65}` |
| Root | `FLAG{8e0469de71f0f3b6}` |

> 개정판 기획서는 `OVERWRITE{...}` 포맷으로 바꾸기로 했으나, 실제 빌드된 OVA에는 `FLAG{...}` 포맷이 그대로 쓰였습니다. 실제 머신 기준은 `docs/05-실제값-대조.md`를 따릅니다.

## OVA 관련 안내

> 이 레포는 **CTF 과제 자체를 기록·정리**하는 용도이며, OVA 파일은 배포하지 않습니다.

| 항목 | 값 |
|---|---|
| 파일명 | `Overwrite.ova` |
| 크기 | 1,795,369,472 바이트 (약 1.8GB) |
| 보관 | 제작자 개인 보관 (레포에는 미포함) |

레포의 `src/`에 들어 있는 파일들은 모두 이 OVA를 7-Zip으로 열어 꺼낸 실물입니다.
실제로 플레이하려면 아래 순서로 진행합니다.

1. VirtualBox/VMware로 OVA를 가져오기(import)
2. 네트워크를 **Host-only**로 설정 (플레이어 Kali와 같은 대역)
3. `nmap -sn <대역>/24` 또는 로그인 배너로 대상 IP 확인
4. 80번 포트부터 시작

## 폴더 구성

```
overwrite-ctf/
├── README.md
├── docs/
│   ├── 01-기획서-초안.md          (Oct 7, 초기 세계관·챕터 구성)
│   ├── 02-기획서-개정판.md        (Oct 8, host-only 전환·세부 사양 확정)
│   ├── 03-설계서-강사검토용.md    (공격 체인, 비의도 풀이 점검)
│   ├── 04-walkthrough.md          (Oct 15, 실제 풀이 전 과정)
│   └── 05-실제값-대조.md          (최종 OVA에서 직접 꺼내 확인한 실제값과 기획서의 차이점)
├── images/
│   └── poster.png
└── src/                            (최종 OVA 안에 실제로 들어있던 소스 — 7-Zip으로 추출해 확인)
    ├── hospital/                   (80번 홈페이지 - HTML, style.css, 사진 5장)
    ├── dangjik/                    (8080 당직실 게시판 PHP 전체, style.css, robots.txt, 백업 파일)
    │   └── uploads/                (확장자 필터 우회(.phtml) 업로드 취약점의 실제 결과물 - 정상 파일 4개 + .phtml 업로드 4개)
    ├── game/                       (체크포인트 입력 → 비하인드 스토리 공개 웹게임 UI)
    │   ├── index.html, data.js
    │   ├── cast.jpg, start-room.jpg, victim.png
    │   └── img/
    │       ├── background/        (게임 배경·연출 이미지 6종)
    │       ├── draft/              (캐릭터 초안 4종)
    │       └── individual/        (인물 개별 이미지 3종)
    ├── home/
    │   ├── dangjik/user.txt        (User 플래그)
    │   └── director/
    │       ├── handover.txt        (3인 분할 안내)
    │       ├── .X-Key-Token        (로컬 서비스 토큰 — 조각 3 경로)
    │       └── vault/
    │           ├── archive.zip     (암호 zip — 샤미어 조각 1)
    │           └── recapprove      (ELF 바이너리 — 샤미어 조각 2)
    ├── root/root.txt               (Root 플래그)
    ├── etc/
    │   ├── knockd.conf             (실제 노크 포트 설정)
    │   └── keysvc/keysvc.conf      (로컬 전용 서비스 설정)
    ├── var-lib-dangjik/board.db    (게시판 실제 DB — 게시글 25개, 계정 3개)
    └── var-backups/config.php.bak  (director 평문 자격증명)
```

> `var/lib/dangjik/uploads.img`(256MB, 업로드 디렉터리용 파일시스템 이미지)는 GitHub 파일 용량 제한(100MB)으로 포함하지 않았습니다. 내용물은 `src/dangjik/uploads/`에 그대로 들어 있습니다.

## 출처

- 게임 화면 디자인: 루미네나이트(Luminenight) 디자인 참고
- 병원 홈페이지 이미지: Pixabay 무료 이미지
- 글꼴: Google Fonts (Noto Sans KR, Nanum Pen Script)

## 주의사항

- 모든 기관·인물·계정·전화번호는 가상이며 실존 기관·개인과 무관합니다.
- 이 작품은 허구이며, 의료사고와 상실을 다룹니다.
- 네트워크는 Host-only로 구성되어 외부 인터넷이나 다른 참가자에게 먼저 나가는 경로가 없습니다.
- 공격은 네트워크 공격만 허용되며, 서비스 거부(DoS) 공격은 금지됩니다.
