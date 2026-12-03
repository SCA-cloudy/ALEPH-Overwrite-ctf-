<?php
require __DIR__ . '/lib.php';
require_login();

$descs = [
    'notice'   => '전산실·교육수련팀 공식 공지입니다.',
    'free'     => '익명으로 나누는 자유로운 이야기 공간입니다.',
    'tips'     => '진료·수술 현장의 임상 노하우를 공유합니다.',
    'qna'      => '증례·처방 관련 질문과 케이스 상담 공간입니다.',
    'bamboo'   => '익명으로 속마음을 털어놓는 공간입니다. 민감한 이야기는 서로 배려해 주세요.',
    'handover' => '당직 교대·스케줄·인수인계 기록 공간입니다.',
];
$b = $_GET['b'] ?? '';
if (!isset(BOARD_NAMES[$b])) $b = is_member() ? 'free' : 'notice';
// 공지만 읽기: 비회원(실습생)은 공지(notice) 외 게시판에 접근할 수 없음
if ($b !== 'notice' && !is_member()) deny(403, '회원 전용 게시판입니다. 비회원(실습생)은 공지만 열람할 수 있습니다.');

// 숨김 글(hidden=1)은 목록에 '절대' 노출하지 않음. (해금돼도 목록엔 안 뜨고, 실패 메시지 링크로만 직접 접근)
$s = db()->prepare('SELECT * FROM posts WHERE board = ? AND (hidden IS NULL OR hidden = 0) ORDER BY posted_at DESC');
$s->execute([$b]);
$rows = $s->fetchAll(PDO::FETCH_ASSOC);

head(BOARD_NAMES[$b]);
echo '<div class="page-head"><div><h2>' . h(BOARD_NAMES[$b]) . '</h2><p>' . h($descs[$b]) . '</p></div>';
echo '<span class="count">총 ' . count($rows) . '개 게시글</span></div>';

// 대나무숲: 회원 열람 시 상단 안내문으로 열람번호 노출 (게임 체크포인트 · 2→3장 경계)
if ($b === 'bamboo' && is_member()) {
    echo '<div style="background:#fffbeb;border:1px solid #fcd34d;color:#92400e;padding:12px 16px;border-radius:10px;margin-bottom:14px;font-size:13.5px">이 게시판은 비공식 통로입니다. 열람 시 기록이 남습니다. <b>열람번호 RD-5b81f0c2e9a74d36</b></div>';
}

echo '<div class="feed">';
if (!$rows) {
    echo '<div class="empty">아직 게시글이 없습니다.</div>';
}
foreach ($rows as $p) {
    $cardcls = ($p['board'] === 'notice') ? 'card notice' : 'card';

    // 본문 요약 (공지 html=1 은 태그 제거 후 요약)
    $raw = $p['html'] ? strip_tags($p['body']) : $p['body'];
    $raw = trim(preg_replace('/\s+/', ' ', (string)$raw));
    $excerpt = mb_substr($raw, 0, 90);
    if (mb_strlen($raw) > 90) $excerpt .= '…';

    // 장식용 고정 수치 (id 기반 결정값 — DB 컬럼 아님)
    $views = 80 + ($p['id'] * 137) % 1400;
    $likes = 3 + ($p['id'] * 7) % 50;
    $comments = ($p['id'] * 3) % 13;

    echo '<a class="' . $cardcls . '" href="/post.php?id=' . (int)$p['id'] . '">';
    echo '<div class="card-top"><div class="badges">' . board_badge($p['board']) . '</div>';
    echo '<span class="date">' . h($p['posted_at']) . '</span></div>';
    echo '<h3>' . h($p['title']) . '</h3>';
    if ($excerpt !== '') echo '<p class="excerpt">' . h($excerpt) . '</p>';
    echo '<div class="card-foot"><span class="author">작성자: ' . h(author_label($p)) . '</span>';
    echo '<div class="stats"><span>조회 ' . $views . '</span><span>추천 ' . $likes . '</span><span>댓글 ' . $comments . '</span></div>';
    echo '</div></a>';
}
echo '</div>';

echo '<div class="pager"><div class="in"><button class="pg active">1</button></div></div>';
foot();
