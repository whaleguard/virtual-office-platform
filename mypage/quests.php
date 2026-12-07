<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];
$month = date('Y-m');
$reward = (int) setting('quest_reward', '5000');
$link = url('ref/' . $u['ref_code']);
$disclosure = setting('quest_disclosure', '이 글은 ' . brand() . ' 파트너스 활동으로 작성했으며, 네이버페이 포인트를 제공받았습니다. 글 속 링크로 결제가 이뤄지면 수수료를 받을 수 있습니다.');
$errors = [];
if (is_post()) {
    csrf_check();
    $url = trim((string) input('url'));
    $phone = preg_replace('/\D/', '', (string) ($u['phone'] ?: input('phone')));
    if (!preg_match('#^https?://[^\s]{6,}$#', $url)) $errors[] = '올린 글 주소를 정확히 입력해 주세요.';
    if (!preg_match('/^01\d{8,9}$/', $phone)) $errors[] = '휴대폰 번호를 확인해 주세요. (설정에서 등록)';
    if (!input('agree')) $errors[] = '필수 항목에 동의해 주세요.';
    if (!$errors && val('SELECT 1 FROM quests WHERE month = ? AND (user_id = ? OR phone = ?)', [$month, $uid, $phone])) $errors[] = '이번 달은 이미 참여했어요. 다음 달에 다시 참여해 주세요.';
    if (!$errors) {
        insert('quests', ['user_id' => $uid, 'month' => $month, 'phone' => $phone, 'url' => mb_substr($url, 0, 500), 'reward' => $reward]);
        flash('제출했어요! 검수 후 결과를 알려 드릴게요.');
        redirect('/mypage/quests.php');
    }
}
$mine = row('SELECT * FROM quests WHERE user_id = ? AND month = ?', [$uid, $month]);
$history = rows('SELECT * FROM quests WHERE user_id = ? ORDER BY id DESC LIMIT 12', [$uid]);
mp_head('퀘스트', 'quests');
?>
<div class="mp-head"><div><h1>퀘스트</h1><p class="lead" style="margin-top:6px">홍보글을 올리면 한 달에 한 번 네이버페이 포인트 <?= number_format($reward) ?>원을 드려요</p></div></div>
<section class="panel" style="margin-top:0">
  <div class="panel-head"><h2><?= (int) date('n') ?>월 퀘스트</h2><?= $mine ? badge($mine['status']) : '<span class="badge badge-green">참여할 수 있어요</span>' ?></div>
  <p style="margin:0"><b>홍보글 1개 올리고 <?= number_format($reward) ?>원 받기</b> <span class="hint"><?= date('n월 t일') ?>까지 · 휴대폰 번호 하나로 한 달에 한 번</span></p>
  <ol style="line-height:2;padding-left:20px"><li>블로그·SNS에 <?= e(brand()) ?> 홍보글 쓰기</li><li>본문에 내 링크와 대가성 문구 넣기</li><li>올린 글 주소 제출하기</li></ol>
  <div class="lbl">내 추천 링크 (넣으면 결제될 때 수수료 <?= e(setting('referral_rate', '10')) ?>%도 받아요)</div>
  <div class="copybox" style="margin:8px 0 16px"><input class="inp" id="ql" value="<?= e($link) ?>" readonly aria-label="추천 링크"><button type="button" class="btn btn-sm btn-navy" data-copy="ql">복사하기</button></div>
  <div class="lbl">대가성 표시 문구 (꼭 넣어주세요)</div>
  <div class="copybox" style="margin:8px 0 16px"><textarea class="inp" id="qd" readonly style="min-height:70px" aria-label="대가성 문구"><?= e($disclosure) ?></textarea><button type="button" class="btn btn-sm btn-navy" data-copy="qd">복사하기</button></div>
  <div class="box" style="background:var(--paper)"><b>이런 글이면 통과해요</b><ul style="margin:8px 0 0;padding-left:18px;line-height:1.9;font-size:14px"><li>누구나 볼 수 있게 전체 공개로 올린 글</li><li>본문 500자 이상</li><li>내 추천 링크나 사이트 링크가 1개 이상</li><li>대가성 표시 문구가 들어간 글</li><li>직접 쓴 새 글 (다른 글과 내용이 많이 겹치면 통과하지 못해요)</li></ul></div>
</section>
<?php if (!$mine): ?>
<section class="panel">
  <h2>글 주소 제출</h2>
  <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach; ?>
  <form method="post" style="margin-top:12px"><?= csrf_field() ?>
    <div class="field"><label for="qu">올린 글 주소</label><input id="qu" class="inp" type="url" name="url" value="<?= e(input('url')) ?>" placeholder="https://blog.naver.com/..." required></div>
    <?php if (!$u['phone']): ?><div class="field"><label for="qp">휴대폰 번호 (포인트 지급용)</label><input id="qp" class="inp" name="phone" inputmode="tel" required></div><?php endif; ?>
    <label class="chk"><input type="checkbox" name="agree" value="1"> (필수) 제출한 글의 내용과 화면을 확인하고 분석하는 데 쓰는 것에 동의해요</label>
    <button class="btn btn-navy">글 주소 제출하기</button>
  </form>
</section>
<?php endif; ?>
<?php if ($history): ?>
<section class="panel"><h2>참여 내역</h2><div class="tbl-wrap" style="margin-top:12px"><table class="tbl"><thead><tr><th>월</th><th>글 주소</th><th>상태</th><th>사유</th></tr></thead><tbody>
<?php foreach ($history as $h): ?><tr><td><?= e($h['month']) ?></td><td><a class="link-u" href="<?= e($h['url']) ?>" target="_blank" rel="noopener"><?= e(mb_strimwidth($h['url'], 0, 50, '…')) ?></a></td><td><?= badge($h['status']) ?></td><td class="muted"><?= e($h['reason'] ?: '-') ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>
<?php mp_foot(); ?>
