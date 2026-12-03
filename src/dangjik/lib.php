<?php
// 당직실 게시판 (DJ-Board v2.3) 공용 함수
session_start();
const DB_PATH = '/var/lib/dangjik/board.db';
const PHONE = '02-519-4782';

// 게시판 카테고리. 'all' 은 전체 조회용 가상 탭. 쓰기 허용은 WRITABLE_BOARDS 참고.
const BOARD_NAMES = [
    'notice'   => '병원 공지',
    'free'     => '자유게시판',
    'tips'     => '진료·수술 팁',
    'qna'      => 'Q&A·케이스 상담',
    'bamboo'   => '대나무숲',
    'handover' => '당직·스케줄',
];
const WRITABLE_BOARDS = ['free', 'handover', 'tips', 'qna', 'bamboo'];

function board_badge(string $b): string {
    switch ($b) {
        case 'notice':   return '<span class="badge b-notice">공지</span>';
        case 'free':     return '<span class="badge b-free">자유</span>';
        case 'tips':     return '<span class="badge b-tips">진료·수술 팁</span>';
        case 'qna':      return '<span class="badge b-qna">Q&amp;A</span>';
        case 'bamboo':   return '<span class="badge b-bamboo">대나무숲</span>';
        case 'handover': return '<span class="badge b-oncall">당직·스케줄</span>';
        default:         return '';
    }
}

function db(): PDO {
    static $d = null;
    if (!$d) {
        $d = new PDO('sqlite:' . DB_PATH);
        $d->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    return $d;
}

function me() { return $_SESSION['u'] ?? null; }
function is_member(): bool { $u = me(); return $u && $u['role'] === 'member'; }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function require_login(): void {
    if (!me()) { header('Location: /login.php'); exit; }
}

function deny(int $code, string $msg): void {
    http_response_code($code);
    $titles = [403 => '접근 제한', 404 => '찾을 수 없음'];
    $heads  = [403 => '권한이 없습니다', 404 => '페이지를 찾을 수 없습니다'];
    $lock = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
    $nf   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="m9.5 13 5 4M14.5 13l-5 4"/></svg>';
    head($titles[$code] ?? '접근 제한');
    echo '<div class="denied">';
    echo '<div class="denied-icon' . ($code === 404 ? ' nf' : '') . '">' . ($code === 404 ? $nf : $lock) . '</div>';
    echo '<p class="denied-code">ERROR ' . (int)$code . '</p>';
    echo '<h2>' . h($heads[$code] ?? '접근이 제한되었습니다') . '</h2>';
    echo '<p class="denied-msg">' . h($msg) . '</p>';
    echo '<a class="btn" href="/board.php">목록으로 돌아가기</a>';
    echo '</div>';
    foot();
    exit;
}

function head(string $title): void {
    header('X-Powered-By: DJ-Board/2.3 PHP/' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION);
    $u = me();
    $cur = $_GET['b'] ?? '';
    if ($cur === '' && basename($_SERVER['SCRIPT_NAME'] ?? '') === 'board.php') $cur = is_member() ? 'free' : 'notice';
    $ic_search = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.34-4.34"/></svg>';
    $ic_bell = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>';
    $ic_plus = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>';

    echo '<!doctype html><html lang="ko"><head><meta charset="utf-8"><title>' . h($title) . ' - KLOAD 커뮤니티</title>';
    echo '<meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/style.css?v=9"></head><body>';

    // 상단 헤더
    echo '<header class="hdr"><div class="hdr-in">';
    echo '<div class="brand"><a class="logo" href="/board.php"><b>KLOAD</b><span>커뮤니티</span></a>';
    echo '<span class="tag">KLOAD대학교병원 익명 원내망</span></div>';
    if ($u) {
        echo '<div class="search">' . $ic_search . '<input placeholder="의국, 당직, 수술 케이스, 규정 검색..."></div>';
        echo '<div class="hdr-right">';
        echo '<button class="bell" title="알림">' . $ic_bell . '</button>';
        $sub = ($u['role'] === 'member')
            ? h($u['dept'] ?: '소속 미상') . ' (인증 완료)'
            : '실습생 (공지 열람)';
        echo '<div class="user"><div class="avatar">의료진</div><div><p class="nm">익명 · ' . h($u['name']) . '</p><p class="sub">' . $sub . '</p></div></div>';
        echo '<a class="btn-ghost" href="/logout.php">로그아웃</a>';
        echo '</div>';
    }
    echo '</div></header>';

    if ($u) {
        // 좌측 사이드바 + 본문
        echo '<div class="wrap"><aside class="side"><div>';
        echo '<a class="btn-write" href="/write.php?b=free">' . $ic_plus . '글쓰기</a>';
        echo '<p class="nav-label">게시판 카테고리</p><nav class="nav">';
        foreach (BOARD_NAMES as $k => $label) {
            $active = ($cur === $k) ? ' class="active"' : '';
            echo '<a' . $active . ' href="/board.php?b=' . $k . '">' . h($label) . '</a>';
        }
        echo '</nav></div>';
        echo '<div class="side-foot"><p class="a">KLOAD대학교병원 전산실</p><p class="b">대표번호 ' . PHONE . '</p><p class="b">DJ-Board v2.3 · 보안 서브넷</p></div>';
        echo '</aside><main class="main">';
    } else {
        // 로그인 등 비로그인 화면 — 가운데 카드
        echo '<main class="auth">';
    }
}

function foot(): void {
    echo me() ? '</main></div>' : '</main>';
    echo '</body></html>';
}

function author_label(array $p): string {
    if ($p['board'] === 'notice') return '전산실';
    if (!is_member()) return '익명';
    $s = db()->prepare('SELECT dept FROM users WHERE name = ?');
    $s->execute([$p['author']]);
    return (string)($s->fetchColumn() ?: '미상');
}
