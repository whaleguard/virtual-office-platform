<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
http_response_code(404);
page_head('페이지를 찾을 수 없어요');
?>
<section class="wrap center" style="padding:120px 20px"><h1 class="h2">페이지를 찾을 수 없어요</h1><p class="lead">주소가 바뀌었거나 삭제된 페이지예요.</p><div style="display:flex;gap:10px;justify-content:center;margin-top:24px;flex-wrap:wrap"><a class="btn btn-navy" href="/">홈으로</a><a class="btn btn-line" href="/branches.php">지점 찾기</a></div></section>
<?php page_foot(); ?>
