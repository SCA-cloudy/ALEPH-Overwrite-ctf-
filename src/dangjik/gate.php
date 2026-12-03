<?php
// /backup/ 과 /notice/files/ 는 로그인 세션이 있어야 열린다.
require __DIR__ . '/lib.php';

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
// /notice/files/ 하위는 비밀번호 초기화 복구 맥락(reset_unlocked) 또는 정회원만 허용.
// guest 로그인만으로는 열리지 않음 — 옛 비번 실패 → 숨김 공지 단계를 건너뛰지 못하게.
$isNoticeFiles = strpos($path, '/notice/files/') === 0;
$resetRecovery = !empty($_SESSION['reset_unlocked']);
if ($isNoticeFiles) {
    $allowed = $resetRecovery || is_member();
} else {
    if (!me()) { header('Location: /login.php'); exit; }
    $allowed = true;
}
$real = realpath(__DIR__ . $path);
if (!$allowed || $real === false || !is_file($real) || strpos($real, __DIR__ . '/') !== 0) {
    http_response_code(404);
    readfile(__DIR__ . '/404.html');
    exit;
}
header('Content-Type: text/plain; charset=utf-8');
readfile($real);
