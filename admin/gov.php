<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require dirname(__DIR__) . '/inc/gov.php';
require_admin();
if (is_post()) {
    csrf_check();
    @set_time_limit(180);
    $a = fetch_g2b_bids(3); $b = fetch_bizinfo();
    q('DELETE FROM gov_items WHERE end_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)');
    flash("수집 완료: 입찰공고 $a 건, 지원사업 $b 건");
    redirect('/admin/gov.php');
}
$cnt = rows('SELECT kind, COUNT(*) n, MAX(fetched_at) last FROM gov_items GROUP BY kind');
ad_head('공공데이터 수집', 'gov');
?>
<h1>공공데이터 수집</h1>
<p class="hint">cron 으로 <code>cron/daily.php</code> 를 하루 1회 실행하면 자동 수집됩니다. 여기서는 수동으로 즉시 수집할 수 있어요.</p>
<section class="panel"><table class="tbl" style="min-width:0"><thead><tr><th>종류</th><th>보관 건수</th><th>마지막 수집</th></tr></thead><tbody>
<?php foreach ($cnt as $c): ?><tr><td><?= $c['kind'] === 'bid' ? '나라장터 입찰공고' : '정부 지원사업' ?></td><td><?= number_format((int) $c['n']) ?></td><td><?= e($c['last']) ?></td></tr><?php endforeach; ?>
<?php if (!$cnt): ?><tr><td colspan="3" class="empty">아직 수집된 데이터가 없어요.</td></tr><?php endif; ?>
</tbody></table>
<form method="post" style="margin-top:16px"><?= csrf_field() ?><button class="btn btn-navy">지금 수집하기</button></form>
<?php if (!cfg('public_data.g2b_service_key') || !cfg('public_data.bizinfo_key')): ?><p class="err" style="margin-top:12px">config.php 의 public_data 키가 비어 있으면 수집되지 않습니다.</p><?php endif; ?>
</section>
<?php ad_foot(); ?>
