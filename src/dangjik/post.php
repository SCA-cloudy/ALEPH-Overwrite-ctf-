<?php
require __DIR__ . '/lib.php';

$s = db()->prepare('SELECT * FROM posts WHERE id = ?');
$s->execute([(int)($_GET['id'] ?? 0)]);
$p = $s->fetch(PDO::FETCH_ASSOC);

// 초기화 복구 맥락: 해금된 숨김 공지는 비로그인이어도 열람 허용(실패 메시지 링크가 바로 통하도록).
// 그 외 글은 평소처럼 로그인 필요.
$unlockedHidden = $p && !empty($p['hidden']) && !empty($_SESSION['reset_unlocked']);
if (!me() && !$unlockedHidden) { header('Location: /login.php'); exit; }

if (!$p) deny(404, '존재하지 않는 글입니다.');
// 숨김 글은 해금된 세션에서만 열람 가능(미리 보기 차단)
if (!empty($p['hidden']) && empty($_SESSION['reset_unlocked'])) deny(404, '존재하지 않는 글입니다.');
// 공지만 읽기: 비회원은 공지(notice) 외 글을 열람할 수 없음
if ($p['board'] !== 'notice' && !is_member()) deny(403, '회원 전용 게시판입니다. 비회원(실습생)은 공지만 열람할 수 있습니다.');

head($p['title']);
echo '<div class="panel">';
echo '<div class="badges" style="margin-bottom:12px">' . board_badge($p['board']) . '</div>';
echo '<h2>' . h($p['title']) . '</h2>';
echo '<p class="meta">' . h(author_label($p)) . ' · ' . h($p['posted_at']) . '</p>';
echo '<div class="body">';
// html=1 은 전산실이 직접 올린 공지 (주석 포함 원문 출력)
echo $p['html'] ? $p['body'] : nl2br(h($p['body']));
echo '</div>';
if ($p['attachment']) {
    echo '<p class="attach">첨부파일: <a href="/uploads/' . h(rawurlencode($p['attachment'])) . '">' . h($p['attachment']) . '</a></p>';
}
if ($p['member_note'] && is_member()) {
    echo '<div class="note">' . h($p['member_note']) . '</div>';
}
echo '</div>';
// 숨김 공지(복구 안내)에는 목록 backlink을 두지 않음
if (empty($p['hidden'])) {
    echo '<a class="backlink" href="/board.php?b=' . h($p['board']) . '">← ' . h(BOARD_NAMES[$p['board']] ?? '목록') . ' 목록으로</a>';
}
foot();
