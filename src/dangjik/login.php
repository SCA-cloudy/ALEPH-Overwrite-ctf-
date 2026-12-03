<?php
require __DIR__ . '/lib.php';

// 이미 로그인한 상태면 로그인 상자 대신 게시판으로 (사이드바 레이아웃과 겹침 방지)
if (me()) { header('Location: /board.php'); exit; }

$err = '';
$show_notice_hint = false; // 계정은 존재하나 비밀번호가 틀린 경우에만 공지 재확인 안내를 노출
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['id'] ?? '');
    $pw = $_POST['pw'] ?? '';
    $s = db()->prepare('SELECT * FROM users WHERE name = ?');
    $s->execute([$name]);
    $u = $s->fetch(PDO::FETCH_ASSOC);
    if (!$u) {
        $err = '계정을 찾을 수 없습니다.';
    } elseif (!password_verify($pw, $u['pw_hash'])) {
        $err = '비밀번호가 일치하지 않습니다.';
        // 초기화 안내는 '초기화 전 옛 비밀번호를 정확히 입력'했을 때만 노출.
        // (아무 비번이나 틀렸다고 뜨는 게 아니라, members.txt 옛 비번을 넣은 경우에만)
        if (!empty($u['old_pw_hash']) && password_verify($pw, $u['old_pw_hash'])) {
            $show_notice_hint = true;
            $_SESSION['reset_unlocked'] = true;  // 숨김 공지(초기화 안내) 해금
        }
    } else {
        session_regenerate_id(true);
        $_SESSION['u'] = ['name' => $u['name'], 'role' => $u['role'], 'dept' => $u['dept']];
        header('Location: /board.php');  // 역할별 기본 게시판(회원=자유, 비회원=공지)
        exit;
    }
}

// 해금 시 숨김 공지(초기화 안내) id 조회 — 실패 메시지에서 그 공지로 링크
$reset_notice_id = 0;
if ($show_notice_hint) {
    $rid = db()->query("SELECT id FROM posts WHERE hidden = 1 AND board = 'notice' ORDER BY id LIMIT 1")->fetchColumn();
    $reset_notice_id = (int)$rid;
}

head('로그인');
?>
<div class="box">
  <h2>KLOAD 커뮤니티 접속</h2>
  <p class="lead">KLOAD대학교병원 익명 원내망 · 전산실 운영</p>
  <p class="code">접속 코드: <b>DJ-9c4e71ab5d3f8206</b>
    <span class="tip" tabindex="0" aria-label="접속 코드 안내">!<span class="tip-body">이 접속 코드를 <b>Overwrite</b> 게임의 체크포인트 입력란에 붙여넣어 진행 상황을 기록하세요.</span></span></p>
  <?php if ($err): ?><p class="err"><?= h($err) ?></p><?php endif; ?>
  <?php if ($show_notice_hint): ?>
    <p class="notice-hint">입력하신 계정은 <b>비밀번호 초기화 대상</b>입니다. 입력하신 비밀번호는 초기화 전 옛 비밀번호입니다. 전산실 공지 <a href="<?= $reset_notice_id ? '/post.php?id=' . $reset_notice_id : '/board.php?b=notice' ?>"><b>「비밀번호 일괄 초기화 안내」</b></a>를 확인해 주세요.</p>
  <?php endif; ?>
  <form method="post" accept-charset="UTF-8">
    <label>아이디 <input name="id" autocomplete="off"></label>
    <label>비밀번호 <input name="pw" type="password"></label>
    <button class="submit">로그인</button>
  </form>
  <div class="hint-group">
    <p class="hint">실습생 계정은 <b>병원 공지만 열람</b>할 수 있습니다. 실습생 아이디/비밀번호: <code>guest_student</code> / <code>guest_student</code></p>
    <p class="hint">나머지 게시판 열람·작성과 글쓴이 소속 확인은 면허 인증을 마친 정회원에게만 제공됩니다.</p>
  </div>
</div>
<?php foot();
