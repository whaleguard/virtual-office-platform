<?php
/** 계약서 전체 HTML. 서명한 계약은 서명 당시 보관한 본문을 그대로 보여 주고, 그 뒤 바뀐 내용은 아래에 따로 적음 */
function contract_html(array $c, array $b): string
{
    $saved = (string) ($c['doc_html'] ?? '');
    ob_start();
    echo $saved !== '' ? $saved : contract_body_html($c, $b);
    if ($saved !== '') {
        $later = [];
        if ($c['company_name'] !== '' && strpos($saved, e($c['company_name'])) === false) $later[] = '상호 ' . $c['company_name'];
        if ($c['end_date'] && strpos($saved, date_kr($c['end_date'])) === false) $later[] = '이용 기간 ' . date_kr($c['start_date']) . ' ~ ' . date_kr($c['end_date']);
        if ($later) echo '<p style="font-size:13px;margin-top:12px">서명 이후 변경: ' . e(implode(' · ', $later)) . '</p>';
    }
?>
<?php if ($c['signed_at']): ?>
<div style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-top:20px;flex-wrap:wrap">
  <div style="font-size:12px;color:#5B6473">전자서명 일시 <?= e($c['signed_at']) ?> · IP <?= e($c['sign_ip']) ?><br>문서 해시 <?= e(substr((string) $c['sign_hash'], 0, 32)) ?>…</div>
  <div style="text-align:center">을 서명: <b><?= e($c['sign_name']) ?></b><?php if ($c['sign_image']): ?><img src="<?= e($c['sign_image']) ?>" alt="서명" style="height:70px;display:inline-block;vertical-align:middle;margin-left:8px"><?php endif; ?></div>
</div>
<?php endif; ?>
<?php $ls = row('SELECT s.*, l.name lname FROM landlord_tenant_signs s JOIN landlords l ON l.id = s.landlord_id WHERE s.contract_id = ?', [$c['id']]); if ($ls): ?>
<div style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-top:12px;flex-wrap:wrap;border-top:1px dashed #D5D9DE;padding-top:12px">
  <div style="font-size:12px;color:#5B6473">건물 소유자 주소지 사용 승낙<?= $ls['status'] === 'signed' ? ' · ' . e($ls['signed_at']) . ' · 해시 ' . e(substr((string) $ls['sign_hash'], 0, 16)) . '…' : ' · 서명 대기 중' ?></div>
  <?php if ($ls['status'] === 'signed'): ?><div style="text-align:center">건물주 서명: <b><?= e($ls['sign_name']) ?></b><?php if ($ls['sign_image']): ?><img src="<?= e($ls['sign_image']) ?>" alt="건물주 서명" style="height:56px;display:inline-block;vertical-align:middle;margin-left:8px"><?php endif; ?></div><?php endif; ?>
</div>
<?php endif; ?>
<?php
    return (string) ob_get_clean();
}

/** 임대차(전대차) 계약서 본문 HTML. 관리자 › 설정 › 계약서 특약 문구로 특약 추가 가능 */
function contract_body_html(array $c, array $b): string
{
    $lessor = setting('company_name');
    $period = $c['start_date'] ? date_kr($c['start_date']) . ' ~ ' . date_kr($c['end_date']) : '서명일로부터 ' . ($c['cycle'] === 'month' ? '1개월 (자동 연장)' : '12개월');
    $special = setting('contract_special', "1. 본 계약의 목적물은 사업자등록 및 우편물 수령 용도로만 사용한다.\n2. 임차인은 목적물을 상시 점유하지 않으며, 회의실 등 공용시설은 예약 후 이용한다.\n3. 사업자등록이 관할 세무서에서 반려된 경우 임대인은 수령한 금액 전액을 환불한다.\n4. 계약 종료 시 임차인은 사업장 이전(또는 폐업) 신고를 하여야 한다.");
    ob_start(); ?>
<h2>사무실 임대차(전대차) 계약서</h2>
<p style="text-align:right;font-size:12px">계약번호 <?= e($c['doc_no']) ?></p>
<p>임대인 <b><?= e($lessor) ?></b>(이하 "갑")과 임차인 <b><?= e($c['company_name'] ?: $c['ceo_name']) ?></b>(이하 "을")은 아래 목적물에 대하여 다음과 같이 임대차 계약을 체결한다.</p>
<h3 style="font-size:15px;margin:16px 0 6px">1. 목적물</h3>
<table class="tbl" style="min-width:0"><tbody>
<tr><th style="width:110px">소재지</th><td><?= e($b['address'] . ' ' . $b['address_detail'] . ' ' . $c['room_no']) ?></td></tr>
<tr><th>지점</th><td><?= e($b['name']) ?></td></tr>
<tr><th>용도</th><td>사업자등록 소재지 및 우편물 수령 (비상주)</td></tr>
</tbody></table>
<h3 style="font-size:15px;margin:16px 0 6px">2. 계약 조건</h3>
<table class="tbl" style="min-width:0"><tbody>
<tr><th style="width:110px">임대 기간</th><td><?= e($period) ?></td></tr>
<tr><th>보증금</th><td>없음</td></tr>
<tr><th>차임</th><td><?= $c['cycle'] === 'month' ? '월 ' . won($c['amount']) . ' (매월 자동 결제)' : '연 ' . won($c['amount']) . ' (일시 선납)' ?> · 부가가치세 포함</td></tr>
<tr><th>업종</th><td><?= e(str_replace(',', ', ', $c['industries'])) ?></td></tr>
</tbody></table>
<h3 style="font-size:15px;margin:16px 0 6px">3. 특약사항</h3>
<p style="white-space:pre-line"><?= e($special) ?></p>
<h3 style="font-size:15px;margin:16px 0 6px">4. 당사자</h3>
<table class="tbl" style="min-width:0"><tbody>
<tr><th style="width:110px">갑 (임대인)</th><td><?= e($lessor) ?> · 대표 <?= e(setting('company_ceo')) ?> · 사업자번호 <?= e(setting('company_bizno')) ?><br><?= e(setting('company_address')) ?></td></tr>
<tr><th>을 (임차인)</th><td><?= e($c['company_name'] ? $c['company_name'] . ' · ' : '') ?>대표 <?= e($c['ceo_name']) ?> (<?= e($c['ceo_birth']) ?>) · <?= e($c['ceo_phone']) ?><br><?= e($c['ceo_address']) ?></td></tr>
</tbody></table>
<?php
    return (string) ob_get_clean();
}
