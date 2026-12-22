<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require dirname(__DIR__) . '/inc/chatbot.php';
require_admin();
if (is_post()) {
    csrf_check();
    if (input('act') === 'clear') { q('DELETE FROM chat_misses'); flash('모두 지웠어요.'); }
    else { q('DELETE FROM chat_misses WHERE id = ?', [(int) input('id')]); flash('지웠어요.'); }
    redirect('/admin/chat.php');
}
$list = rows('SELECT * FROM chat_misses ORDER BY hits DESC, last_at DESC LIMIT 200');
$try = (string) input('try');
$res = $try !== '' ? chat_answer(mb_substr($try, 0, 100)) : null;
ad_head('챗봇 질문', 'chat');
?>
<div class="mp-head"><h1>챗봇 질문</h1><a class="btn btn-sm btn-line" href="/admin/crud.php?t=faqs">답변 목록 (FAQ)</a></div>
<p class="hint" style="margin:0 0 16px">챗봇은 FAQ에 적어 둔 답과 지점·업종 정보로만 답해요. 끄고 켜는 건 <a class="link-u" href="/admin/settings.php">사이트 설정</a>의 '따라다니는 버튼'에 있어요.</p>
<section class="panel" style="margin-top:0"><h2>답변 시험해 보기</h2>
  <form class="filters" style="margin-top:12px"><input class="inp" name="try" value="<?= e($try) ?>" maxlength="100" placeholder="손님처럼 질문해 보세요" aria-label="시험할 질문"><button class="btn btn-sm btn-navy">확인</button></form>
  <?php if ($res): ?><p style="margin:12px 0 0"><span class="badge badge-<?= $res['found'] ? 'green' : 'amber' ?>"><?= $res['found'] ? '답함' : '답 없음' ?></span><br><?= nl2br(e($res['text'])) ?></p><?php endif; ?>
</section>
<section class="panel"><div class="panel-head"><h2>답을 못 한 질문 (<?= count($list) ?>)</h2><?php if ($list): ?><form method="post" data-confirm="정말 모두 지울까요? 한 번 더"><?= csrf_field() ?><input type="hidden" name="act" value="clear"><button type="submit" class="btn btn-sm btn-line">모두 지우기</button></form><?php endif; ?></div>
<p class="hint" style="margin:0 0 12px">답을 만들어 두면 다음 손님부터 챗봇이 바로 답해요. 90일이 지난 질문은 자동으로 지워져요.</p>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>질문</th><th>횟수</th><th>마지막</th><th></th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="4" class="empty">답을 못 한 질문이 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $m): $now = chat_answer($m['q'])['found']; ?><tr><td><?= e($m['q']) ?><?= $now ? ' <span class="badge badge-green">이제 답할 수 있어요</span>' : '' ?></td><td><?= (int) $m['hits'] ?></td><td><?= date_kr($m['last_at'], 'm.d H:i') ?></td>
<td><div style="display:flex;gap:6px;justify-content:flex-end"><?php if (!$now): ?><a class="btn btn-sm btn-navy" href="/admin/crud.php?t=faqs&new=1&ask=<?= e(urlencode($m['q'])) ?>">답 만들기</a><?php endif; ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="btn btn-sm btn-line">지우기</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php ad_foot(); ?>
