<?php
/** 지역 탭 + 카카오맵 + 지점 리스트. $mapRegions (region => branches[]), $mapFirst 필요 */
$jsKey = api_key('kakao.js_key');
$mapData = [];
foreach ($mapRegions as $reg => $list) {
    foreach ($list as $b) {
        $mapData[$reg][] = ['id' => (int) $b['id'], 'name' => $b['name'], 'addr' => trim($b['address'] . ' ' . $b['address_detail']), 'lat' => (float) $b['lat'], 'lng' => (float) $b['lng'], 'direct' => (int) $b['is_direct'], 'meet' => (int) $b['has_meeting_room'], 'ok' => (int) $b['accept_contracts'], 'ask' => branch_inquiry_url($b)];
    }
}
?>
<div class="tabs" role="tablist" aria-label="지역" data-br-tabs>
  <?php foreach (regions() as $r): if (empty($mapData[$r])) continue; ?>
    <button type="button" role="tab" data-region="<?= e($r) ?>" class="<?= $r === $mapFirst ? 'on' : '' ?>" aria-selected="<?= $r === $mapFirst ? 'true' : 'false' ?>"><?= e($r) ?> <small>(<?= count($mapData[$r]) ?>)</small></button>
  <?php endforeach; ?>
</div>
<div class="br-wrap">
  <div class="br-map" id="br-map"><div class="br-map-ph"><?= $jsKey ? '지도를 불러오는 중…' : '지도를 준비하고 있어요' ?></div></div>
  <div class="br-list" id="br-list" aria-live="polite"></div>
</div>
<script>
(function(){
  var DATA = <?= json_encode($mapData, JSON_UNESCAPED_UNICODE) ?>;
  var cur = <?= json_encode($mapFirst, JSON_UNESCAPED_UNICODE) ?>;
  var list = document.getElementById('br-list'), mapEl = document.getElementById('br-map');
  var map = null, markers = [];
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
  function render(){
    var items = DATA[cur] || [];
    list.innerHTML = items.map(function(b){
      return '<div class="br-item"><div><div class="br-name">'+esc(b.name)+'</div><div class="br-addr">'+esc(b.addr)+'</div><div class="br-tags">'+(b.direct?'<span class="tag-s">직영</span>':'')+(b.meet?'<span class="tag-s">회의실</span>':'')+'</div></div>'+(b.ok?'<a class="btn btn-navy btn-sm" href="/contract/?branch='+b.id+'">계약하기</a>':'<a class="btn btn-line btn-sm" href="'+esc(b.ask)+'">입점 문의</a>')+'</div>';
    }).join('') || '<div class="empty">지점이 없습니다</div>';
    if (map && window.kakao) {
      markers.forEach(function(m){m.setMap(null);}); markers = [];
      var bounds = new kakao.maps.LatLngBounds();
      items.forEach(function(b){ if(!b.lat) return; var p = new kakao.maps.LatLng(b.lat,b.lng); var m = new kakao.maps.Marker({position:p,map:map,title:b.name}); markers.push(m); bounds.extend(p);
        var iw = new kakao.maps.InfoWindow({content:'<div style="padding:6px 10px;font-size:12px">'+esc(b.name)+'</div>'}); kakao.maps.event.addListener(m,'click',function(){iw.open(map,m);}); });
      if (markers.length) map.setBounds(bounds);
    }
  }
  document.querySelectorAll('[data-br-tabs] button').forEach(function(btn){
    btn.addEventListener('click', function(){
      document.querySelectorAll('[data-br-tabs] button').forEach(function(x){x.classList.remove('on');x.setAttribute('aria-selected','false');});
      btn.classList.add('on'); btn.setAttribute('aria-selected','true'); cur = btn.getAttribute('data-region'); render();
    });
  });
  <?php if ($jsKey): ?>
  var s = document.createElement('script');
  s.src = 'https://dapi.kakao.com/v2/maps/sdk.js?autoload=false&appkey=<?= e($jsKey) ?>';
  s.onload = function(){ kakao.maps.load(function(){ mapEl.innerHTML=''; map = new kakao.maps.Map(mapEl,{center:new kakao.maps.LatLng(36.5,127.8),level:12}); render(); }); };
  document.head.appendChild(s);
  <?php endif; ?>
  render();
})();
</script>
