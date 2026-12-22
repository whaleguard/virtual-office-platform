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

  // 채널톡이 있으면 채팅 버튼 연결
  $$('[data-chat]').forEach(function (a) {
    a.addEventListener('click', function (e) { if (window.ChannelIO) { e.preventDefault(); window.ChannelIO('showMessenger'); } });
  });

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
