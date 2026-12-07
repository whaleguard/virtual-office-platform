<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = mp_head('추천하고 수익받기', 'referral');
$link = url('ref/' . $u['ref_code']);
$rate = setting('referral_rate', '10'); $disc = setting('referral_discount', '10'); $days = setting('referral_window_days', '90');
$joined = (int) val('SELECT COUNT(*) FROM users WHERE referred_by = ?', [$u['id']]);
$paidN = (int) val('SELECT COUNT(DISTINCT referee_id) FROM referral_rewards WHERE referrer_id = ? AND status <> "cancelled"', [$u['id']]);
$sum = (int) val('SELECT COALESCE(SUM(reward),0) FROM referral_rewards WHERE referrer_id = ? AND status <> "cancelled"', [$u['id']]);
?>
<div class="mp-head"><div><h1>내 링크</h1><p class="lead" style="margin-top:6px">친구는 <?= e($disc) ?>% 할인, 나는 결제 금액의 <?= e($rate) ?>%</p></div></div>
<section class="panel" style="margin-top:0;background:#FBF4E6;border:1px solid #EAD9B5">
  <p style="margin:0 0 14px;font-size:15px">링크로 들어온 친구는 첫 결제가 <?= e($disc) ?>% 싸지고, 그 결제 금액의 <?= e($rate) ?>%를 내가 받아요. <?= e($days) ?>일 안에 결제하면 어떤 상품이든요.</p>
  <div class="copybox"><input class="inp" id="mylink" value="<?= e($link) ?>" readonly aria-label="내 추천 링크"><button type="button" class="btn btn-navy" data-copy="mylink">링크 복사하기</button><button type="button" class="btn btn-line" data-share="<?= e($link) ?>">다른 앱으로 보내기</button></div>
</section>
<div class="kpis" style="margin-top:20px">
  <div class="kpi"><div class="l">링크로 가입</div><div class="v"><?= $joined ?>명</div></div>
  <div class="kpi"><div class="l">결제한 친구</div><div class="v"><?= $paidN ?>명</div></div>
  <div class="kpi"><div class="l">누적 수수료</div><div class="v"><?= won($sum) ?></div><div class="s"><a class="link-u" href="/mypage/settlements.php">정산 내역 보기</a></div></div>
</div>
<section class="panel">
  <div class="panel-head"><h2>홍보글 올리고 포인트 <?= number_format((int) setting('quest_reward', '5000')) ?>원 받기</h2><a class="btn btn-sm btn-gold" href="/mypage/quests.php">퀘스트 보기</a></div>
  <p class="hint" style="margin:0">글 주소만 넣으면 확인해 드려요. 한 달에 한 번.</p>
</section>
<section class="panel">
  <h2>이렇게 시작하면 돼요</h2>
  <ol class="steps" style="margin-top:16px">
    <li style="background:var(--paper)"><div class="n">01</div><h3>링크 공유</h3><p>위 링크를 블로그·단톡방·SNS에 올려요.</p></li>
    <li style="background:var(--paper)"><div class="n">02</div><h3>친구가 결제</h3><p>링크로 들어온 친구는 첫 결제가 <?= e($disc) ?>% 할인돼요.</p></li>
    <li style="background:var(--paper)"><div class="n">03</div><h3>수수료 입금</h3><p>결제한 달의 다다음 달 5일에 입금돼요.</p></li>
  </ol>
</section>
<?php mp_foot(); ?>
