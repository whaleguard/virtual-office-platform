<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/service_pages.php';

if (is_post()) {
    csrf_check();
    $u = require_login();
    $sid = (int) input('service_id');
    if (val('SELECT 1 FROM services WHERE id = ? AND active = 1', [$sid])) {
        q('INSERT IGNORE INTO cart_items (user_id, service_id) VALUES (?, ?)', [$u['id'], $sid]);
        flash('장바구니에 담았어요.');
    }
    redirect(input('go') === 'cart' ? '/cart.php' : $_SERVER['REQUEST_URI']);
}

$code = (string) input('c');
$one = $code !== '' ? row('SELECT * FROM services WHERE code = ? AND active = 1', [$code]) : null;
$all = rows('SELECT * FROM services WHERE active = 1 ORDER BY sort');
$by = array_column($all, null, 'code');
$pg = $one ? service_page($one['code']) : null;
$faq = $one ? ($pg['faq'] ?? []) : service_common_faq();
$ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)];
$desc = $one ? ($pg['desc'] ?? $one['summary']) : '법인설립, 세무기장, 상표 등록, 인허가 신고, 우편물 발송까지 필요한 것만 골라 신청하세요. 금액과 준비할 서류, 진행 순서를 안내합니다.';
$ask = '/inquiry.php?' . http_build_query(['type' => 'general', 'subject' => ($one['name'] ?? '사업자 서비스') . ' 상담']);

$card = function (array $s): void { ?>
      <div class="aff"><b><?= e($s['name']) ?></b><span class="muted" style="font-size:14px"><?= e($s['summary']) ?></span><span class="bn"><?= won($s['price']) ?> <small class="muted">(<?= e($s['price_note']) ?>)</small></span><a class="btn btn-line btn-sm" href="/services.php?c=<?= e($s['code']) ?>" aria-label="<?= e($s['name']) ?> 자세히 보기">자세히 보기</a></div>
<?php };

page_head($one ? $one['name'] : '사업자 서비스', $desc, $faq ? ['head' => '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>'] : []);
?>
<section class="page-hero"><div class="wrap"><h1><?= e($one['name'] ?? '사업자 서비스') ?></h1><p><?= e($one ? ($pg['lead'] ?? $one['summary']) : '필요한 것만 골라 신청하세요. 금액과 준비할 서류, 진행 순서를 서비스마다 적어 두었습니다.') ?></p></div></section>
<?php if ($one): ?>
<section class="wrap sv-top">
  <div class="sv-main">
    <?php if ($pg): ?>
    <h2 class="sv-h">맡기시면 이렇게 진행합니다</h2>
    <dl class="sv-does"><?php foreach ($pg['does'] as [$t, $d]): ?><div><dt><?= e($t) ?></dt><dd><?= e($d) ?></dd></div><?php endforeach; ?></dl>
    <?php if (!empty($pg['who'])): ?><p class="sv-who"><?= e($pg['who']) ?></p><?php endif; ?>
    <?php elseif (!$one['body']): ?><p><?= e($one['summary']) ?></p><?php endif; ?>
    <?php if ($one['body']): ?><div class="prose sv-body"><?= md_lite($one['body']) ?></div><?php endif; ?>
  </div>
  <aside class="box sv-buy" id="apply">
    <div class="muted" style="font-size:14px">이용 금액</div>
    <div class="sv-price"><?= won($one['price']) ?></div>
    <div class="muted" style="font-size:14px"><?= e($one['price_note']) ?><?= $one['price_note'] !== '' ? ' · ' : '' ?>VAT 포함</div>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="service_id" value="<?= (int) $one['id'] ?>">
      <button class="btn btn-gold" name="go" value="cart">신청하기</button>
      <button class="btn btn-line" name="go" value="stay">장바구니 담기</button>
    </form>
    <a class="link-u sv-ask" href="<?= e($ask) ?>">신청 전에 물어보기</a>
  </aside>
</section>
<?php if ($pg): ?>
<section class="sec wrap">
  <h2 class="h2"><?= e($pg['choose'][0]) ?></h2>
  <div class="grid3 sv-choose">
    <?php foreach ($pg['choose'][1] as $c): ?><div class="box"><h3><?= e($c[0]) ?></h3><p><?= e($c[1]) ?></p><?php if (isset($c[3])): ?><a class="link-u" href="<?= e($c[3]) ?>"><?= e($c[2]) ?></a><?php endif; ?></div><?php endforeach; ?>
  </div>
</section>
<?php if (isset($pg['cost'])): $c = $pg['cost']; ?>
<section class="sec wrap">
  <h2 class="h2"><?= e($c['title']) ?></h2><p class="lead"><?= e($c['lead']) ?></p>
  <table class="ctable sv-cost"><thead><tr><?php foreach ($c['head'] as $h): ?><th scope="col"><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody>
    <?php foreach ($c['rows'] as $r): ?><tr><th scope="row"><?= e($r[0]) ?></th><td data-l="<?= e($c['head'][1]) ?>"><?= e($r[1]) ?></td><td data-l="<?= e($c['head'][2]) ?>"><?= e($r[2]) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <p class="muted sv-note"><?= e($c['note']) ?> <?= e(FEE_ASOF) ?>이며 법이 바뀌면 달라질 수 있습니다.</p>
</section>
<?php endif; ?>
<section class="sec wrap">
  <h2 class="h2">진행 순서</h2>
  <ol class="steps"><?php foreach ($pg['steps'] as $i => [$t, $d]): ?><li><div class="n"><?= $i + 1 ?>단계</div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li><?php endforeach; ?></ol>
</section>
<section class="sec wrap">
  <h2 class="h2">미리 준비해 주세요</h2>
  <div class="fit sv-prep"><?php foreach ($pg['prep'] as [$t, $li]): ?><div class="b"><h3><?= e($t) ?></h3><ul><?php foreach ($li as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php else: ?>
<section class="wrap sv-stages">
  <?php $shown = []; foreach (service_stages() as [$t, $d, $codes]): $in = array_intersect_key($by, array_flip($codes)); if (!$in) continue; $shown += $in; ?>
  <div class="sv-stage"><div><h2><?= e($t) ?></h2><p class="muted"><?= e($d) ?></p></div><div class="aff-grid"><?php foreach ($in as $s) $card($s); ?></div></div>
  <?php endforeach; if ($rest = array_diff_key($by, $shown)): ?>
  <div class="sv-stage"><div><h2>그 밖의 서비스</h2></div><div class="aff-grid"><?php foreach ($rest as $s) $card($s); ?></div></div>
  <?php endif; ?>
</section>
<section class="sec wrap">
  <h2 class="h2">신청은 이렇게 합니다</h2>
  <ol class="steps">
    <li><div class="n">1단계</div><h3>담고 결제하기</h3><p>필요한 서비스를 장바구니에 담아 한 번에 결제합니다.</p></li>
    <li><div class="n">2단계</div><h3>담당자 연락</h3><p>신청 내용을 확인하고 필요한 자료를 안내해 드립니다.</p></li>
    <li><div class="n">3단계</div><h3>자료 전달과 진행</h3><p>자료를 보내 주시면 서류 작성과 접수를 진행합니다.</p></li>
    <li><div class="n">4단계</div><h3>완료 확인</h3><p>마이페이지에서 진행 상태와 담당자 메모를 확인합니다.</p></li>
  </ol>
</section>
<?php endif; ?>
<?php if ($faq): ?>
<section class="sec wrap">
  <h2 class="h2">자주 묻는 질문</h2>
  <div class="faq"><?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php if ($one): $next = $pg ? array_filter(array_map(fn($c) => $by[$c] ?? null, $pg['next'])) : array_filter($all, fn($s) => $s['id'] != $one['id']); if ($next): ?>
<section class="sec wrap">
  <div class="sec-head"><h2 class="h2">함께 보면 좋은 서비스</h2><a class="link-u" href="/services.php">사업자 서비스 전체 보기</a></div>
  <div class="aff-grid" style="margin-top:28px"><?php foreach ($next as $s) $card($s); ?></div>
</section>
<?php endif; endif; ?>
<section class="sv-end wrap"><div class="box"><div><h2><?= $one ? '신청 전에 확인할 것이 있으신가요?' : '무엇이 필요한지 모르겠다면' ?></h2><p class="muted">업종과 지금 상황을 남겨 주시면 필요한 것만 골라 안내해 드립니다.</p></div><a class="btn btn-navy" href="<?= e($ask) ?>">상담 남기기</a></div></section>
<?php page_foot(); ?>
