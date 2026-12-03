<?php
require __DIR__ . '/lib.php';
require_login();
if (!is_member()) deny(403, '면허 인증 회원만 작성 가능합니다.');

$b = in_array($_GET['b'] ?? '', WRITABLE_BOARDS, true) ? $_GET['b'] : 'free';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = in_array($_POST['board'] ?? '', WRITABLE_BOARDS, true) ? $_POST['board'] : 'free';
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $att = null;

    if (!empty($_FILES['att']['name']) && $_FILES['att']['error'] === UPLOAD_ERR_OK) {
        $fn = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($_FILES['att']['name']));
        $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
        // 확장자 블랙리스트 (php 만 차단)
        if ($ext === 'php') {
            $msg = '허용되지 않는 파일 형식입니다.';
        } else {
            move_uploaded_file($_FILES['att']['tmp_name'], __DIR__ . '/uploads/' . $fn);
            $att = $fn;
        }
    }
    if ($msg === '' && $title !== '') {
        $s = db()->prepare('INSERT INTO posts(board,title,body,html,author,posted_at,attachment) VALUES(?,?,?,0,?,?,?)');
        $s->execute([$b, $title, $body, me()['name'], date('Y-m-d H:i'), $att]);
        header('Location: /board.php?b=' . $b);
        exit;
    }
}

head('글쓰기');
echo '<div class="page-head"><div><h2>글쓰기</h2><p>면허 인증 회원만 작성할 수 있습니다. 익명으로 등록됩니다.</p></div></div>';
echo '<div class="panel">';
if ($msg) echo '<p class="err">' . h($msg) . '</p>';
?>
<form method="post" enctype="multipart/form-data" accept-charset="UTF-8">
  <label>게시판
    <select name="board">
      <?php foreach (WRITABLE_BOARDS as $wb): ?>
        <option value="<?= h($wb) ?>" <?= $b === $wb ? 'selected' : '' ?>><?= h(BOARD_NAMES[$wb]) ?></option>
      <?php endforeach; ?>
    </select></label>
  <label>제목 <input name="title"></label>
  <label>내용 <textarea name="body" rows="8"></textarea></label>
  <label>출입 명단 첨부 <input type="file" name="att"></label>
  <button class="submit">등록</button>
</form>
<?php
echo '</div>';
echo '<a class="backlink" href="/board.php?b=' . h($b) . '">← 목록으로</a>';
foot();
