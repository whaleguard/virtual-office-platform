<?php
// 정적 데모 생성: php build.php <서버URL> <출력폴더> <베이스경로> <업종JSON파일>
[$_, $B, $OUT, $BASE, $INDJSON] = $argv;
@mkdir($OUT, 0777, true);
function req($url, $jar, $post = null) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30]);
    if ($post !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $r = (string) curl_exec($ch); curl_close($ch); return $r;
}
function login($B, $jar, $path, $email, $pw) {
    $h = req($B . $path, $jar);
    preg_match('/name="_csrf" value="([a-f0-9]+)"/', $h, $m);
    req($B . $path, $jar, ['_csrf' => $m[1] ?? '', 'email' => $email, 'password' => $pw]);
}
$G = '/tmp/vop_guest.jar'; $U = '/tmp/vop_user.jar'; $A = '/tmp/vop_admin.jar'; $T = '/tmp/vop_partner.jar';
@unlink($G); @unlink($U); @unlink($A); @unlink($T);
login($B, $T, '/partner/login.php', 'partner@goodps.co.kr', 'Partner2026!');
$O = '/tmp/vop_owner.jar'; @unlink($O); login($B, $O, '/owner/login.php', 'owner@goodps.co.kr', 'Owner2026!');
login($B, $U, '/login.php', 'demo@goodps.co.kr', 'Demo2026!');
login($B, $A, '/admin/login.php', 'admin@goodps.co.kr', 'HqAdmin2026!');

// 경로 => [출력파일, 쿠키]
$P = [
 '/' => ['index.html', $G], '/pricing.php' => ['pricing.html', $G], '/branches.php' => ['branches.html', $G], '/industry.php' => ['industry.html', $G],
 '/virtual-office.php' => ['virtual-office.html', $G], '/shared-office.php' => ['shared-office.html', $G], '/services.php' => ['services.html', $G],
 '/services.php?c=corp_setup' => ['service-corp.html', $G], '/services.php?c=bookkeeping' => ['service-bookkeeping.html', $G], '/services.php?c=trademark' => ['service-trademark.html', $G],
 '/services.php?c=mail_forward' => ['service-mail.html', $G], '/services.php?c=permit' => ['service-permit.html', $G],
 '/faq.php' => ['faq.html', $G], '/blog.php' => ['blog.html', $G], '/blog.php?type=resource' => ['blog-resource.html', $G], '/blog.php?type=template' => ['blog-template.html', $G], '/blog.php?type=notice' => ['blog-notice.html', $G],
 '/blog.php?slug=what-is-virtual-office' => ['post-1.html', $G], '/blog.php?slug=lease-copy-guide' => ['post-2.html', $G],
 '/inquiry.php' => ['inquiry.html', $G], '/inquiry.php?type=industry' => ['inquiry-industry.html', $G], '/inquiry.php?type=enterprise' => ['inquiry-enterprise.html', $G], '/inquiry.php?type=partnership' => ['inquiry-partnership.html', $G], '/inquiry.php?type=general' => ['inquiry.html', $G],
 '/terms.php' => ['terms.html', $G], '/privacy.php' => ['privacy.html', $G], '/login.php' => ['login.html', $G], '/register.php' => ['register.html', $G], '/forgot.php' => ['forgot.html', $G],
 '/contract/' => ['contract.html', $G],
 '/mypage/' => ['mypage.html', $U], '/mypage/contracts.php' => ['mypage-contracts.html', $U], '/mypage/contracts.php?tab=off' => ['mypage-contracts-off.html', $U], '/mypage/services.php' => ['mypage-services.html', $U],
 '/mypage/mails.php' => ['mypage-mails.html', $U], '/mypage/inspection.php' => ['mypage-inspection.html', $U], '/mypage/affiliates.php' => ['mypage-affiliates.html', $U],
 '/mypage/referral.php' => ['mypage-referral.html', $U], '/mypage/quests.php' => ['mypage-quests.html', $U], '/mypage/settlements.php' => ['mypage-settlements.html', $U], '/mypage/guides.php' => ['mypage-guides.html', $U],
 '/mypage/bizreg.php' => ['mypage-bizreg.html', $U], '/mypage/bizreg.php?kind=new' => ['mypage-bizreg-new.html', $U], '/mypage/bizreg.php?kind=move' => ['mypage-bizreg-move.html', $U],
 '/mypage/gov.php' => ['mypage-gov.html', $U], '/mypage/gov.php?mode=search' => ['mypage-gov-search.html', $U], '/mypage/subsidies.php' => ['mypage-subsidies.html', $U], '/mypage/subsidies.php?mode=search' => ['mypage-subsidies-search.html', $U],
 '/mypage/quotes.php' => ['mypage-quotes.html', $U], '/mypage/quote_edit.php' => ['mypage-quote-edit.html', $U], '/mypage/billing.php' => ['mypage-billing.html', $U], '/mypage/settings.php' => ['mypage-settings.html', $U],
 '/contract/doc.php?id=1' => ['contract-doc.html', $U], '/cart.php' => ['cart.html', $U],
 '/admin/login.php' => ['admin-login.html', $G],
 '/admin/' => ['admin.html', $A], '/admin/contracts.php' => ['admin-contracts.html', $A], '/admin/contracts.php?id=1' => ['admin-contract-1.html', $A], '/admin/payments.php' => ['admin-payments.html', $A],
 '/admin/mails.php' => ['admin-mails.html', $A], '/admin/mails.php?tab=ai' => ['admin-mails.html', $A], '/admin/mails.php?tab=reg' => ['admin-mails-one.html', $A], '/admin/mails.php?tab=req' => ['admin-mails-req.html', $A], '/admin/mails.php?tab=box' => ['admin-mails-box.html', $A], '/admin/mails.php?tab=reg&contract=1' => ['admin-mails-reg.html', $A],
 '/admin/inspections.php' => ['admin-inspections.html', $A], '/admin/orders.php' => ['admin-orders.html', $A], '/admin/inquiries.php' => ['admin-inquiries.html', $A],
 '/admin/members.php' => ['admin-members.html', $A], '/admin/members.php?id=2' => ['admin-member-2.html', $A], '/admin/referrals.php' => ['admin-referrals.html', $A], '/admin/quests.php' => ['admin-quests.html', $A],
 '/admin/settings.php' => ['admin-settings.html', $A],
 '/admin/partners.php' => ['admin-partners.html', $A], '/admin/partners.php?tab=list' => ['admin-partners-list.html', $A], '/admin/partners.php?st=all' => ['admin-partners-all.html', $A],
 '/admin/partners.php?app=6' => ['admin-partner-app.html', $A], '/admin/partners.php?app=4' => ['admin-partner-app-4.html', $A], '/admin/partners.php?id=1' => ['admin-partner-1.html', $A], '/admin/partners.php?id=3' => ['admin-partner-3.html', $A],
 '/admin/partner_settle.php' => ['admin-partner-settle.html', $A],
 '/admin/landlords.php' => ['admin-landlords.html', $A], '/admin/landlords.php?tab=list' => ['admin-landlords-list.html', $A], '/admin/landlords.php?tab=new' => ['admin-landlords-new.html', $A], '/admin/landlords.php?tab=settle' => ['admin-landlords-settle.html', $A], '/admin/landlords.php?id=1' => ['admin-landlord-1.html', $A],
 '/owner/login.php' => ['owner-login.html', $G], '/owner/' => ['owner-home.html', $O], '/owner/settlements.php' => ['owner-settlements.html', $O], '/owner/contracts.php' => ['owner-contracts.html', $O], '/owner/contracts.php?tab=signed' => ['owner-contracts-signed.html', $O], '/owner/sign.php?id=12' => ['owner-sign.html', $O], '/owner/mails.php' => ['owner-mails.html', $O], '/owner/spaces.php' => ['owner-spaces.html', $O], '/owner/join.php' => ['owner-join.html', $G], '/owner/terms.php' => ['owner-terms.html', $G], '/owner/account.php' => ['owner-account.html', $O],
 '/partner.php' => ['partner.html', $G], '/partner/login.php' => ['partner-login.html', $G],
 '/partner/' => ['partner-home.html', $T], '/partner/customers.php' => ['partner-customers.html', $T], '/partner/customers.php?id=4' => ['partner-customer.html', $T],
 '/partner/mails.php' => ['partner-mails.html', $T], '/partner/settlements.php' => ['partner-settlements.html', $T], '/partner/settlements.php?id=3' => ['partner-settlement.html', $T],
 '/partner/branch.php' => ['partner-branch.html', $T], '/partner/agreement.php' => ['partner-agreement.html', $T], '/admin/gov.php' => ['admin-gov.html', $A], '/admin/logs.php' => ['admin-logs.html', $A],
];
foreach (['branches', 'industries', 'services', 'affiliates', 'posts', 'faqs', 'reviews', 'guides'] as $t) {
    $P["/admin/crud.php?t=$t"] = ["admin-$t.html", $A]; $P["/admin/crud.php?t=$t&id=1"] = ["admin-$t-1.html", $A]; $P["/admin/crud.php?t=$t&new=1"] = ["admin-$t-new.html", $A];
}
// 쿼리 없는 경로 기본 매핑
$byPath = [];
foreach ($P as $k => $v) { $p = strtok($k, '?'); if (!isset($byPath[$p])) $byPath[$p] = $v[0]; }
$byPath['/partner/index.php'] = 'partner-home.html'; $byPath['/owner/index.php'] = 'owner-home.html'; $byPath['/reset.php'] = 'partner-login.html';
$byPath['/mypage/index.php'] = 'mypage.html'; $byPath['/admin/index.php'] = 'admin.html'; $byPath['/contract/index.php'] = 'contract.html';
$byPath['/contract/sign.php'] = 'mypage-contracts.html'; $byPath['/contract/pay.php'] = 'mypage-billing.html'; $byPath['/q.php'] = 'mypage-quotes.html';
$byPath['/mypage/card.php'] = 'mypage-billing.html'; $byPath['/logout.php'] = 'index.html'; $byPath['/oauth/kakao.php'] = 'mypage.html'; $byPath['/oauth/naver.php'] = 'mypage.html'; $byPath['/oauth/google.php'] = 'mypage.html';

$ind = file_get_contents($INDJSON);
$banner = '<div style="background:#D4A24C;color:#0B1626;font:700 12px/28px sans-serif;text-align:center">데모 화면 · 입력·저장은 실제로 처리되지 않습니다</div>';
$shim = '<script>(function(){var BASE=' . json_encode($BASE) . ';var IND=' . $ind . ';'
 . 'var of=window.fetch;window.fetch=function(u,o){if(String(u).indexOf("api/industry.php")>-1){var q=decodeURIComponent((String(u).split("q=")[1]||"")).trim(),best=null,sc=0;IND.forEach(function(i){var s=0;if(i.name.indexOf(q)>-1||q.indexOf(i.name)>-1)s=3;(i.keywords||"").split(",").forEach(function(k){k=k.trim();if(k&&(q.indexOf(k)>-1||k.indexOf(q)>-1))s=Math.max(s,k.length>=2?2:1);});if(s>sc){sc=s;best=i;}});'
 . 'var r=!q?{level:"none",title:"업종명을 입력해 주세요."}:!best?{level:"none",title:"목록에서 찾지 못했어요.",message:"업종 상담을 남겨 주시면 계약 전에 확인해 드립니다."}:{level:best.level,title:{ok:"바로 계약 가능한 업종이에요.",check:"계약 전 확인이 필요해요.",no:"비상주 주소로는 어려운 업종이에요."}[best.level],message:"["+best.name+"] "+(best.level=="ok"?best.example:(best.note||best.example))};'
 . 'return Promise.resolve(new Response(JSON.stringify(r),{headers:{"Content-Type":"application/json"}}));}return of.apply(this,arguments);};'
 . 'function toast(t){var d=document.createElement("div");d.textContent=t;d.style.cssText="position:fixed;left:50%;bottom:90px;transform:translateX(-50%);background:#0B1626;color:#fff;padding:14px 20px;border-radius:10px;z-index:9999;font:14px sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.3)";document.body.appendChild(d);setTimeout(function(){d.remove();},2600);}'
 . 'document.addEventListener("submit",function(e){var f=e.target;if(f.hasAttribute("data-industry-check"))return;if(f.method&&f.method.toLowerCase()!=="post"&&!f.querySelector("[type=password]")){e.preventDefault();toast("데모 화면에서는 검색·필터가 동작하지 않습니다");return;}'
 . 'e.preventDefault();if(f.querySelector("[type=password]")){location.href=BASE+(location.pathname.indexOf("admin-login")>-1?"/admin.html":location.pathname.indexOf("partner-login")>-1?"/partner-home.html":location.pathname.indexOf("owner-")>-1?"/owner-home.html":"/mypage.html");return;}'
 . 'var act=f.querySelector("input[name=act]");act=act?act.value:"";if(act==="ai_upload"){toast("데모: 실제 서버에서는 사진을 올리면 AI가 받는 고객을 찾아 아래 목록에 채워 넣어요");return;}var LP=location.pathname;if(act==="approve"&&LP.indexOf("admin-landlord")>-1){toast("데모: 승인하면 지점이 바로 사이트에 공개되고 건물주에게 알림톡이 가요");return;}if(act==="reject"){toast("데모: 반려 사유가 건물주에게 알림톡으로 가요");return;}if(act==="approve"){toast("데모: 실제 서버에서는 지사 계정·지점이 만들어지고 비밀번호 설정 링크가 카톡·메일로 나가요");return;}if(act==="tenant_sign"){toast("데모: 서명이 저장되고 계약서에 건물주 승낙이 붙어요");return;}if(act==="upload"){toast("데모: 실제 서버에서는 사진에서 받는 고객을 찾아 바로 카톡으로 알려드려요");return;}if(act==="sign_resend"){toast("데모: 건물주에게 서명 링크를 다시 보냈어요");return;}if(LP.indexOf("owner-join")>-1){toast("데모: 실제 서버에서는 가입과 함께 본사에 공간 검토 요청이 가요");return;}if(act==="confirm"||act==="confirm_all"){toast("데모: 실제 서버에서는 정산이 확정되고 지사에 알림톡이 가요");return;}if(act==="transfer"){toast("데모: 지급 완료 처리 + 지사에 이체 완료 알림");return;}if(act==="create"){toast("데모: 실제 서버에서는 건물주 계정이 만들어지고 비밀번호 설정 링크가 카톡·메일로 가요");return;}if(act==="sign"){toast("데모: 서명하면 지점이 바로 사이트에 공개돼요");return;}if(location.pathname.indexOf("/partner.html")>-1){toast("데모: 실제 서버에서는 신청이 접수되고 본사·신청자에게 알림이 가요");return;}if(act==="ai_confirm"){toast("데모: 실제 서버에서는 등록과 함께 고객에게 카톡 알림톡이 가고, 안 되면 문자로 대신 보내요");return;}'
 . 'if(f.id==="wzf"){toast("데모: 실제 서버에서는 결제 → 전자서명으로 이어집니다");setTimeout(function(){location.href=BASE+"/mypage-contracts.html";},1800);return;}toast("데모 화면입니다. 실제 서버에서 저장됩니다");},true);})();</script>';

$fix = function ($html) use ($byPath, $P, $BASE) {
    $map = function ($u) use ($byPath, $P, $BASE) {
        $frag = ''; if (($h = strpos($u, '#')) !== false) { $frag = substr($u, $h); $u = substr($u, 0, $h); }
        if ($u === '') return $frag;
        if (isset($P[$u])) return $BASE . '/' . $P[$u][0] . $frag;
        if (preg_match('#^/(assets|public_uploads)/#', $u)) return $BASE . $u;
        $p = strtok($u, '?');
        if (isset($byPath[$p])) return $BASE . '/' . $byPath[$p] . $frag;
        if (strpos($p, '/ref/') === 0) return $BASE . '/index.html';
        return $BASE . '/index.html';
    };
    $html = preg_replace_callback('#(href|src|action)="(/[^"]*)"#', fn($m) => $m[1] . '="' . htmlspecialchars($map(html_entity_decode($m[2])), ENT_QUOTES) . '"', $html);
    $html = str_replace(['url(/assets', "location.href='/login.php?next='", "'/contract/?branch='", 'href="/contract/?branch=\'', '"/mypage/mails.php?open='], ['url(' . $BASE . '/assets', "location.href='" . $BASE . "/login.html?next='", "'" . $BASE . "/contract.html?branch='", 'href="' . $BASE . '/contract.html?branch=\'', '"' . $BASE . '/mypage-mails.html?open='], $html);
    return $html;
};
$n = 0;
foreach ($P as $path => [$file, $jar]) {
    if (is_file("$OUT/$file")) continue;
    $h = req($B . $path, $jar);
    if (strlen($h) < 200) { echo "SKIP $path\n"; continue; }
    $h = preg_replace('#<link rel="canonical"[^>]*>#', '', $h);
    $h = $fix($h);
    $h = preg_replace('#https?://(127\.0\.0\.1:\d+|localhost(:\d+)?|[a-z0-9-]+\.app\.github\.dev)#', 'https://whaleguard.github.io' . $BASE, $h);
    if ($file === 'admin-login.html') $h = str_replace('<h1>관리자 로그인</h1>', '<h1>관리자 로그인</h1><p style="background:#FBF0DC;padding:10px;border-radius:8px;font-size:14px">데모: 아이디 admin / 비밀번호 1234 (아무 값이나 입력해도 들어갑니다)</p>', $h);
    if ($file === 'partner-login.html') $h = str_replace('<h1>지사 로그인</h1>', '<h1>지사 로그인</h1><p style="background:#FBF0DC;padding:10px;border-radius:8px;font-size:14px">데모: 아무 값이나 입력하면 지사 화면으로 들어갑니다</p>', $h);
    if ($file === 'owner-login.html') $h = str_replace('<h1>건물주 로그인</h1>', '<h1>건물주 로그인</h1><p style="background:#FBF0DC;padding:10px;border-radius:8px;font-size:14px">데모: 아무 값이나 입력하면 건물주 화면으로 들어갑니다</p>', $h);
    if ($file === 'login.html') $h = str_replace('<h1>로그인</h1>', '<h1>로그인</h1><p style="background:#FBF0DC;padding:10px;border-radius:8px;font-size:14px">데모: 아무 값이나 입력하면 마이페이지로 들어갑니다</p>', $h);
    $h = preg_replace('#</body>#', $shim . '</body>', $h, 1);
    $h = preg_replace('#(<body[^>]*>)#', '$1' . $banner, $h, 1);
    file_put_contents("$OUT/$file", $h); $n++;
}
echo "pages: $n\n";
