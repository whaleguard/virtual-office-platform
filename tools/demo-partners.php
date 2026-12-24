<?php
/** 데모용 지사 데이터 (로컬 데모 생성 전용). php tools/demo-partners.php */
if (PHP_SAPI !== 'cli') exit;
$_SERVER['HTTP_HOST'] = 'localhost';
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/partner.php';
$apps = [
 ['초량오피스', '박지훈', '602-11-23456', '01024681357', 'partner@goodps.co.kr', '부산', '부산 동구 중앙대로 196', '4층', 'lease', 30, 1, '초량역 바로 앞 건물이에요. 평일 9~18시 상주합니다.'],
 ['(주)동성로비즈', '이서연', '504-86-11223', '01033332222', 'dg@example.com', '대구', '대구 중구 동성로 30', '5층', 'owned', 20, 1, ''],
 ['수원스페이스', '최민호', '124-23-98765', '01077778888', 'sw@example.com', '경기', '경기 수원시 팔달구 효원로 300', '3층', 'lease', 15, 0, ''],
 ['김해비즈센터', '정하늘', '615-12-55555', '01055556666', 'gh@example.com', '경남', '경남 김해시 김해대로 2300', '2층', 'lease', 25, 1, '세무사 사무실 같이 운영 중이라 기장 연계 가능해요.'],
 ['창원오피스텔', '강도윤', '', '01099990000', 'cw@example.com', '경남', '경남 창원시 성산구 중앙대로 100', '7층 701호', 'sublease', 8, 0, ''],
 ['울산스테이션', '윤소희', '610-31-77777', '01012121212', 'us@example.com', '울산', '울산 남구 삼산로 200', '6층', 'lease', 20, 1, ''],
];
$ids = [];
foreach ($apps as $i => $a) {
    $ids[] = insert('partner_applications', array_combine(['company_name','ceo_name','biz_no','phone','email','region','space_address','space_detail','space_type','room_count','has_meeting_room','message'], $a) + ['created_at' => date('Y-m-d H:i:s', strtotime('-' . (40 - $i * 7) . ' days'))]);
}
// 승인 3곳 (초량·동성로·수원), 1곳 검토중, 1곳 반려, 1곳 신규
[$p1] = partner_approve($ids[0], ['fee_rate' => 30, 'branch_name' => '부산 초량2호점', 'room_prefix' => 'CE', 'start_date' => date('Y-m-d', strtotime('-75 days')), 'years' => 2]);
[$p2] = partner_approve($ids[1], ['fee_rate' => 25, 'branch_name' => '대구 동성로2호점', 'room_prefix' => 'DS', 'start_date' => date('Y-m-d', strtotime('-70 days')), 'years' => 3]);
[$p3] = partner_approve($ids[2], ['fee_rate' => 30, 'branch_name' => '경기 수원역점', 'room_prefix' => 'SY', 'start_date' => date('Y-m-d', strtotime('-2 days')), 'years' => 2]);
update('partner_applications', ['status' => 'reviewing', 'admin_memo' => '임대차계약서 받으면 승인'], 'id = ?', [$ids[3]]);
update('partner_applications', ['status' => 'rejected', 'reject_reason' => '전대 공간은 임대인 동의서가 있어야 해요', 'reviewed_at' => date('Y-m-d H:i:s')], 'id = ?', [$ids[4]]);
foreach ([$p1, $p2] as $pid) partner_sign(row('SELECT * FROM partners WHERE id = ?', [$pid]), row('SELECT ceo_name FROM partners WHERE id = ?', [$pid])['ceo_name']);
q('UPDATE partners SET signed_at = DATE_SUB(NOW(), INTERVAL 68 DAY) WHERE id IN (?,?)', [$p1, $p2]);
update('users', ['password_hash' => password_hash('Partner2026!', PASSWORD_DEFAULT)], 'email = ?', ['partner@goodps.co.kr']);
update('partners', ['bank' => '부산은행', 'holder' => '초량오피스', 'account_masked' => '********4821', 'account_enc' => encrypt_str('1012004821')], 'id = ?', [$p1]);
update('partners', ['bank' => '대구은행', 'holder' => '(주)동성로비즈', 'account_masked' => '********0917', 'account_enc' => encrypt_str('5080010917')], 'id = ?', [$p2]);
update('branches', ['description' => '초량역 1번 출구에서 걸어서 3분. 평일 9시~6시 상주, 등기 대리 수령 가능해요.', 'image' => '/assets/img/gps-building.jpg'], 'partner_id = ?', [$p1]);

// 고객 계약·결제
$names = [['스튜디오하루','김하루'],['온새미로','이온새'],['바른세무컨설팅','박바른'],['라온커머스','최라온'],['도담디자인','정도담'],['해솔트레이딩','한해솔'],['',  '오새봄'],['누리랩','윤누리'],['다온식품','서다온'],['미르소프트','장미르'],['가람스토어','임가람'],['별하마켓','신별하']];
$seq = 0;
$mk = function (int $branchId, string $prefix, array $nm, string $paidAt, string $cycle, string $type) use (&$seq) {
    $seq++;
    $uid = create_user(['email' => "cust$seq@example.com", 'name' => $nm[1], 'phone' => '0105555' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT)]);
    $amt = $cycle === 'year' ? ($type === 'corp' ? 396000 : 240000) : ($type === 'corp' ? 55000 : 40000);
    $start = substr($paidAt, 0, 10);
    $cid = insert('contracts', ['doc_no' => 'GPS-D' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT), 'user_id' => $uid, 'branch_id' => $branchId, 'room_no' => $prefix . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT), 'biz_type' => $type, 'industries' => '전자상거래업', 'company_name' => $nm[0], 'ceo_name' => $nm[1], 'ceo_phone' => '0105555' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT), 'cycle' => $cycle, 'amount' => $amt, 'status' => 'active', 'start_date' => $start, 'end_date' => date('Y-m-d', strtotime("$start +" . ($cycle === 'year' ? '12' : '1') . ' months -1 day')), 'auto_renew' => $seq % 4 ? 1 : 0, 'signed_at' => $paidAt, 'sign_name' => $nm[1], 'created_at' => $paidAt]);
    insert('payments', ['order_id' => 'DEMO' . $seq . bin2hex(random_bytes(3)), 'user_id' => $uid, 'contract_id' => $cid, 'order_name' => '비상주사무실 ' . ($cycle === 'year' ? '연간' : '월간') . ' (' . ($type === 'corp' ? '법인' : '개인') . ')', 'amount' => $amt, 'method' => '카드', 'status' => 'done', 'buyer_name' => $nm[1], 'paid_at' => $paidAt, 'created_at' => $paidAt]);
    return [$cid, $uid];
};
$b1 = (int) val('SELECT id FROM branches WHERE partner_id = ?', [$p1]); $b2 = (int) val('SELECT id FROM branches WHERE partner_id = ?', [$p2]);
$m2 = date('Y-m', strtotime(date('Y-m-01') . ' -2 month')); $m1 = date('Y-m', strtotime(date('Y-m-01') . ' -1 month')); $m0 = date('Y-m');
$plan = [[$b1,'CR',$m2.'-12 10:20:00','year','personal'],[$b1,'CR',$m2.'-21 15:02:00','month','corp'],[$b2,'DS',$m2.'-25 11:40:00','year','corp'],
         [$b1,'CR',$m1.'-03 09:15:00','year','corp'],[$b1,'CR',$m1.'-09 13:30:00','year','personal'],[$b1,'CR',$m1.'-17 16:45:00','month','personal'],[$b2,'DS',$m1.'-11 10:05:00','year','personal'],[$b2,'DS',$m1.'-28 17:20:00','month','corp'],
         [$b1,'CR',$m0.'-02 10:00:00','year','personal'],[$b1,'CR',$m0.'-08 14:10:00','month','corp'],[$b2,'DS',$m0.'-05 09:50:00','year','corp'],[$b1,'CR',$m0.'-15 11:11:00','year','corp']];
$cids = [];
foreach ($plan as $i => $pl) $cids[] = $mk($pl[0], $pl[1], $names[$i], $pl[2], $pl[3], $pl[4]);
// 월간 계약 갱신 결제 (지난달 → 이번 달)
foreach ([1, 5] as $k) { [$cid, $uid] = $cids[$k]; $amt = (int) val('SELECT amount FROM contracts WHERE id = ?', [$cid]); insert('payments', ['order_id' => 'DEMOR' . $k . bin2hex(random_bytes(3)), 'user_id' => $uid, 'contract_id' => $cid, 'order_name' => '비상주사무실 월간 갱신', 'amount' => $amt, 'method' => '카드(정기)', 'status' => 'done', 'paid_at' => $m1 . '-2' . $k . ' 06:10:00']); }
partner_settle_build($m2); foreach (rows('SELECT id FROM partner_settlements WHERE month = ?', [$m2]) as $s) partner_settle_confirm((int) $s['id']);
q('UPDATE partner_settlements SET status = "transferred", transferred_at = ?, invoice_received = 1 WHERE month = ?', [$m1 . '-10 14:00:00', $m2]);
partner_settle_build($m1); foreach (rows('SELECT id FROM partner_settlements WHERE month = ? AND partner_id = ?', [$m1, $p2]) as $s) partner_settle_confirm((int) $s['id']);
partner_settle_build($m0);
// 우편물 요청·실사
[$c1, $u1] = $cids[3]; [$c2, $u2] = $cids[4]; [$c3, $u3] = $cids[8];
insert('mails', ['contract_id' => $c1, 'user_id' => $u1, 'branch_id' => $b1, 'sender' => '부산지방국세청', 'mail_type' => 'registered', 'request' => 'scan', 'request_status' => 'requested', 'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))]);
insert('mails', ['contract_id' => $c2, 'user_id' => $u2, 'branch_id' => $b1, 'sender' => '쿠팡', 'mail_type' => 'parcel', 'request' => 'forward', 'request_status' => 'requested', 'forward_address' => '부산 해운대구 센텀2로 25, 1203호', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 days'))]);
insert('mails', ['contract_id' => $c3, 'user_id' => $u3, 'branch_id' => $b1, 'sender' => '국민건강보험공단', 'mail_type' => 'normal', 'is_read' => 1, 'created_at' => date('Y-m-d H:i:s', strtotime('-3 days'))]);
insert('inspections', ['user_id' => $u3, 'contract_id' => $c3, 'visit_date' => date('Y-m-d', strtotime('+3 days')), 'visit_time' => '14:00', 'tax_office' => '부산진세무서', 'officer' => '김주무관', 'memo' => '사업장 현황 확인', 'status' => 'requested']);
insert('inspections', ['user_id' => $u1, 'contract_id' => $c1, 'visit_date' => date('Y-m-d', strtotime('+6 days')), 'visit_time' => '10:30', 'tax_office' => '초량세무서', 'officer' => '', 'memo' => '', 'status' => 'confirmed']);

// 건물주: 초량점(지사) + 서면점·해운대점(직영)
$bs = (int) val('SELECT id FROM branches WHERE room_prefix = "BS"'); $bh = (int) val('SELECT id FROM branches WHERE room_prefix = "HU"');
foreach ([[$bs,'BS',$m2.'-08 10:00:00','year','corp'],[$bs,'BS',$m1.'-14 15:00:00','year','personal'],[$bs,'BS',$m1.'-22 11:30:00','month','personal'],[$bs,'BS',$m0.'-04 09:40:00','year','corp'],[$bs,'BS',$m0.'-11 16:20:00','year','personal'],[$bh,'HU',$m1.'-06 13:00:00','year','corp'],[$bh,'HU',$m0.'-09 10:30:00','month','corp']] as $i => $pl)
    $mk($pl[0], $pl[1], [['한빛무역','조한빛'],['소담공방','문소담'],['','배하율'],['그린로지스','홍그린'],['나래출판','송나래'],['아라마린','류아라'],['단비랩','노단비']][$i], $pl[2], $pl[3], $pl[4]);
require_once dirname(__DIR__) . '/inc/landlord.php';
[$lid] = landlord_create(['name' => '김정호', 'company_name' => '정호빌딩(주)', 'biz_no' => '601-81-24680', 'phone' => '01046461212', 'email' => 'owner@goodps.co.kr', 'share_type' => 'percent', 'share_value' => 50], [$b1, $bs, $bh]);
landlord_terms_agree($lid); q('UPDATE landlords SET terms_agreed_at = ? WHERE id = ?', [$m2 . '-02 10:12:00', $lid]);
update('users', ['password_hash' => password_hash('Owner2026!', PASSWORD_DEFAULT)], 'email = ?', ['owner@goodps.co.kr']);
update('landlords', ['bank' => '부산은행', 'holder' => '정호빌딩(주)', 'account_masked' => '********3355', 'account_enc' => encrypt_str('1130023355')], 'id = ?', [$lid]);
q('UPDATE branches SET capacity = 30 WHERE id = ?', [$b1]); q('UPDATE branches SET capacity = 50 WHERE id = ?', [$bs]); q('UPDATE branches SET capacity = 40 WHERE id = ?', [$bh]);
// 고객별 건물주 서명: 지난 계약은 서명 완료, 이번 달 계약 일부는 대기
$sig = 'data:image/png;base64,' . base64_encode(file_get_contents(dirname(__DIR__) . '/assets/img/gps-symbol.svg'));
foreach (rows('SELECT c.id, c.created_at FROM contracts c WHERE c.branch_id IN (?,?,?) ORDER BY c.id', [$b1, $bs, $bh]) as $i => $c) {
    insert('landlord_tenant_signs', ['contract_id' => $c['id'], 'landlord_id' => $lid, 'branch_id' => (int) val('SELECT branch_id FROM contracts WHERE id = ?', [$c['id']]), 'token_hash' => hash('sha256', 'demo' . $c['id']), 'created_at' => $c['created_at'], 'notified_at' => $c['created_at']]);
    if (substr($c['created_at'], 0, 7) !== $m0 || $i % 3 === 0) q('UPDATE landlord_tenant_signs SET status = "signed", signed_at = DATE_ADD(created_at, INTERVAL 5 HOUR), sign_name = "김정호", sign_image = ?, sign_ip = "127.0.0.1", sign_hash = SHA2(CONCAT("demo", contract_id), 256) WHERE contract_id = ?', [$sig, $c['id']]);
}
// 건물주가 올린 우편물 사진
foreach ([['registered', 'CE-004', '부산지방국세청', 'high'], ['registered', 'BS-014', '국민연금공단', 'high'], ['pending', null, '', 'none']] as $k => $m) {
    $cid = $m[1] ? (int) val('SELECT id FROM contracts WHERE room_no = ?', [$m[1]]) : null;
    insert('mail_scans', ['photo' => '/assets/img/gps-mail.jpg', 'status' => $m[0], 'contract_id' => $cid, 'sender' => $m[2], 'ai_confidence' => $m[3], 'ai_note' => '건물주 사진 · ' . ($cid ? '글자 인식으로 찾음: 호수·상호 일치' : '미분류: 글자 인식으로 받는 고객을 못 찾았어요.'), 'landlord_id' => $lid, 'created_at' => date('Y-m-d H:i:s', strtotime('-' . ($k * 5 + 1) . ' hours'))]);
}
// 직접 가입한 건물주 (공간 승인 대기)
[$lid2] = landlord_signup(['name' => '이수민', 'company_name' => '', 'biz_no' => '', 'phone' => '01078781234', 'email' => 'sumin@example.com', 'password' => 'Owner2026!', 'ref_code' => 'CR'],
    ['region' => '부산', 'name' => '', 'address' => '부산 동구 중앙대로 214', 'address_detail' => '5층 501호', 'capacity' => 20, 'has_meeting_room' => true, 'description' => '부산역 도보 5분. 1층 무인 택배함 있어요.', 'image' => '/assets/img/gps-office.jpg']);
landlord_terms_agree((int) $lid2);
// 약관 제9조: 결제액 − 환불 − PG 실비의 50%, 익익월 5일 지급. 11월 결제 1건 환불, 10월은 지급 후 환불 1건(→ 11월 정산에서 공제)
$lb = landlord_branch_ids($lid);
$rf = val('SELECT pm.id FROM payments pm JOIN contracts c ON c.id = pm.contract_id WHERE c.branch_id IN (' . implode(',', $lb) . ') AND pm.status = "done" AND pm.paid_at LIKE ? ORDER BY pm.amount LIMIT 1', [$m1 . '%']);
if ($rf) update('payments', ['status' => 'refunded'], 'id = ?', [$rf]);
landlord_settle_build($m2); foreach (rows('SELECT id FROM landlord_settlements WHERE month = ?', [$m2]) as $s) landlord_settle_confirm((int) $s['id']);
q('UPDATE landlord_settlements SET status = "transferred", transferred_at = CONCAT(pay_date, " 14:00:00") WHERE month = ?', [$m2]);
$late = val('SELECT pm.id FROM payments pm JOIN contracts c ON c.id = pm.contract_id WHERE c.branch_id IN (' . implode(',', $lb) . ') AND pm.status = "done" AND pm.paid_at LIKE ? ORDER BY pm.amount LIMIT 1', [$m2 . '%']);
if ($late) update('payments', ['status' => 'refunded'], 'id = ?', [$late]);
landlord_settle_build($m1);
landlord_settle_build($m0);
echo "partners $p1 $p2 $p3 landlord $lid\n";
