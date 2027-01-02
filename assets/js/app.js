(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // 모바일 메뉴
  var tg = $('[data-toggle-nav]');
  if (tg) tg.addEventListener('click', function () {
    var g = $('.gnb'); var open = g.classList.toggle('open');
    tg.setAttribute('aria-expanded', open ? 'true' : 'false');
    var nav = $('.gnb-nav'); if (nav) g.style.setProperty('--navh', nav.offsetHeight + 'px');
  });

  // 휴대폰에서 칸이 많거나 옆으로 넘치는 표는 한 줄씩 세로로 펼침 (제목은 th 글자를 그대로 씀)
  var tbls = $$('.tbl').map(function (t) {
    var hs = $$('thead th', t).map(function (h) { return h.textContent.trim(); });
    function label() {
      $$('tbody tr', t).forEach(function (r) {
        var i = 0;
        Array.prototype.forEach.call(r.cells, function (c) {
          if (c.colSpan === 1 && hs[i]) c.setAttribute('data-l', hs[i]); else c.removeAttribute('data-l');
          i += c.colSpan;
        });
      });
    }
    label();
    if (window.MutationObserver) $$('tbody', t).forEach(function (b) { new MutationObserver(label).observe(b, { childList: true }); });
    return { t: t, n: hs.length };
  });
  var small = window.matchMedia('(max-width:720px)');
  function over(t) { var p = t.parentNode, c = getComputedStyle(p); return t.offsetWidth > p.clientWidth - parseFloat(c.paddingLeft) - parseFloat(c.paddingRight) + 1; }
  function stack() {
    tbls.forEach(function (o) {
      o.t.classList.remove('stack');
      if (small.matches && (o.n > 3 || over(o.t))) o.t.classList.add('stack');
    });
  }
  var lastW = window.innerWidth;
  stack();
  window.addEventListener('load', stack);
  window.addEventListener('resize', function () { if (window.innerWidth !== lastW) { lastW = window.innerWidth; stack(); } });

  // 채널톡이 있으면 채팅 버튼 연결
  $$('[data-chat]').forEach(function (a) {
    a.addEventListener('click', function (e) { if (window.ChannelIO) { e.preventDefault(); window.ChannelIO('showMessenger'); } });
  });

  // 자주 묻는 질문 챗봇
  var bot = $('#bot');
  if (bot) (function () {
    var log = $('.bot-log', bot), form = $('.bot-f', bot), inp = $('input', form), opener = null, started = false, busy = false;
    function el(tag, cls, text) { var n = document.createElement(tag); n.className = cls; if (text) n.textContent = text; return n; }
    function add(n) { log.appendChild(n); log.scrollTop = log.scrollHeight; return n; }
    function show(d) {
      var m = add(el('div', 'bot-a')); m.appendChild(el('p', '', d.text));
      if ((d.links || []).length) {
        var ls = m.appendChild(el('div', 'bot-links'));
        d.links.forEach(function (l) { var a = el('a', '', l.label); a.href = l.url; if (/^https?:/.test(l.url)) { a.target = '_blank'; a.rel = 'noopener'; } ls.appendChild(a); });
      }
      if ((d.chips || []).length) {
        var cs = add(el('div', 'bot-chips'));
        d.chips.forEach(function (c) { var b = el('button', '', c.label); b.type = 'button'; b.addEventListener('click', function () { ask({ id: c.id }, c.label); }); cs.appendChild(b); });
      }
      // 긴 답도 첫 줄부터 보이게
      log.scrollTop = m.offsetTop - 60;
    }
    function ask(data, label) {
      if (busy) return;
      busy = true;
      if (label) add(el('div', 'bot-q', label));
      var wait = add(el('div', 'bot-a bot-wait', '답을 찾고 있어요'));
      fetch('/api/chat.php', { method: 'POST', body: new URLSearchParams(data) }).then(function (r) { return r.json(); }).then(function (d) {
        if (!d.text) throw 0;
        wait.remove(); show(d);
      }).catch(function () {
        wait.remove(); show({ text: '지금은 답을 불러오지 못했어요. 잠시 후 다시 물어보시거나 문의를 남겨 주세요.', links: [{ label: '문의 남기기', url: '/inquiry.php?type=general' }] });
      }).then(function () { busy = false; });
    }
    function close() { bot.hidden = true; document.body.classList.remove('bot-on'); if (opener) opener.focus(); }
    $$('[data-bot-open]').forEach(function (b) {
      b.addEventListener('click', function () {
        opener = b; bot.hidden = false; document.body.classList.add('bot-on');
        if (!started) { started = true; ask({}); }
        // 휴대폰에서는 자판이 추천 질문을 가리지 않게 입력칸을 자동으로 누르지 않음
        if (window.matchMedia('(min-width:721px)').matches) inp.focus(); else $('.bot-x', bot).focus();
      });
    });
    $('[data-bot-close]', bot).addEventListener('click', close);
    bot.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    form.addEventListener('submit', function (e) { e.preventDefault(); var q = inp.value.trim(); if (!q || busy) return; inp.value = ''; ask({ q: q }, q); });
  })();

  // 업종 확인 위젯
  $$('[data-industry-check]').forEach(function (form) {
    var inp = $('input', form), out = $('.check-result', form);
    function run(q) {
      if (!q) return;
      fetch('/api/industry.php?q=' + encodeURIComponent(q)).then(function (r) { return r.json(); }).then(function (d) {
        out.className = 'check-result ' + (d.level || 'none');
        out.innerHTML = '';
        var b = document.createElement('b'); b.textContent = d.title; out.appendChild(b);
        if (d.message) { out.appendChild(document.createElement('br')); out.appendChild(document.createTextNode(d.message)); }
      });
    }
    form.addEventListener('submit', function (e) { e.preventDefault(); run(inp.value.trim()); });
    $$('.chip', form).forEach(function (c) { c.addEventListener('click', function () { inp.value = c.textContent; run(c.textContent); }); });
  });

  // 설명 영상: 화면에 보일 때만 재생, 멈춤·재생 버튼, '동작 줄이기'를 켠 기기에서는 자동 재생 안 함
  $$('[data-film]').forEach(function (f) {
    var v = $('video', f), b = $('button', f), hold = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function sync() { f.classList.toggle('paused', v.paused); b.setAttribute('aria-label', v.paused ? '영상 재생' : '영상 멈추기'); }
    ['play', 'pause'].forEach(function (n) { v.addEventListener(n, sync); });
    b.addEventListener('click', function () { hold = !v.paused; if (hold) v.pause(); else v.play().catch(sync); });
    if (hold) { v.autoplay = false; v.pause(); }
    if ('IntersectionObserver' in window) new IntersectionObserver(function (es) {
      if (es[es.length - 1].isIntersecting) { if (!hold) v.play().catch(sync); } else v.pause();
    }, { threshold: .4 }).observe(f);
    sync();
  });

  // 요금제 월간/연간 토글
  $$('[data-price-toggle]').forEach(function (wrap) {
    var btns = $$('button', wrap);
    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        btns.forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        var cyc = b.getAttribute('data-cycle');
        $$('[data-price]').forEach(function (el) { el.textContent = el.getAttribute('data-' + cyc); });
        $$('[data-plan-link]').forEach(function (a) { a.href = a.href.replace(/cycle=\w+/, 'cycle=' + cyc); });
      });
    });
  });

  // 복사 버튼
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = document.getElementById(b.getAttribute('data-copy'));
      var v = t.value || t.textContent;
      (navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).catch(function () { t.select && t.select(); document.execCommand('copy'); });
      var o = b.textContent; b.textContent = '복사됨'; setTimeout(function () { b.textContent = o; }, 1500);
    });
  });

  // 공유
  $$('[data-share]').forEach(function (b) {
    b.addEventListener('click', function () {
      var u = b.getAttribute('data-share');
      if (navigator.share) navigator.share({ title: document.title, url: u }); else prompt('링크를 복사하세요', u);
    });
  });

  // 확인 대화상자 대신 2단계 버튼 (data-confirm)
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      var btn = $('button[type=submit]', f);
      if (!f.dataset.armed) { e.preventDefault(); f.dataset.armed = '1'; btn.dataset.orig = btn.textContent; btn.textContent = f.getAttribute('data-confirm'); setTimeout(function () { delete f.dataset.armed; btn.textContent = btn.dataset.orig; }, 4000); }
    });
  });
})();
