<?php
require __DIR__ . '/lib.php';
require_login();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = '제출하신 파일에서 의사 면허 정보를 확인할 수 없습니다. 실습생 계정은 면허 인증 대상이 아닙니다.';
}

head('면허 인증');
echo '<div class="page-head"><div><h2>면허 인증 신청</h2><p>정회원 등업은 의사 면허증 스캔본 제출이 필요합니다.</p></div></div>';
echo '<div class="panel">';
echo '<p class="body" style="margin-bottom:16px">정회원 등업은 의사 면허증 스캔본(PDF/JPG) 제출이 필요합니다. 전산실에서 일괄 등록하며, 등록 파일은 내부 백업에 보관됩니다.</p>';
if ($msg) echo '<p class="err">' . h($msg) . '</p>';
?>
<form method="post" enctype="multipart/form-data">
  <label>면허증 파일 <input type="file" name="license"></label>
  <button class="submit">제출</button>
</form>
<?php
echo '</div>';
echo '<a class="backlink" href="/board.php?b=free">← 목록으로</a>';
foot();
