(()=>{const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)],C=window.CG;
const el=(t,p={},...k)=>{const e=Object.assign(document.createElement(t),p);e.append(...k);return e};
const man=n=>Math.round(n/1e4).toLocaleString()+'만원';
const nav=$('#nav'),bg=$('.burger');bg.onclick=()=>bg.setAttribute('aria-expanded',nav.classList.toggle('open'));
// 시·도를 고르면 시·군·구 목록을 채운다
const fill=(g,s,all)=>{g.replaceChildren(new Option(all?'전체':'시·군·구',''),...(C.regions[s]||[]).map(x=>new Option(x,x)));if(!all&&C.regions[s]?.length===1)g.selectedIndex=1};
document.addEventListener('change',e=>{if(e.target.matches('[data-sido]')){const f=e.target.closest('form'),g=$('[data-sgg]',f);fill(g,e.target.value,!!e.target.closest('.addarea'))}const f=e.target.closest('form');if(f)est(f)});
document.addEventListener('input',e=>{if(e.target.name==='area')est(e.target.closest('form'))});
// 참고 금액
function est(f){const o=$('.est',f);if(!o||!f.elements.area)return;const s=f.elements.service?.value,a=parseInt((f.elements.area.value||'').replace(/\D/g,'')),p=C.prices[s];o.hidden=!s||!a;if(o.hidden)return;
o.replaceChildren(...(p?['참고 범위',el('b',{textContent:man(p[0]*a)+' ~ '+man(p[1]*a)}),el('small',{textContent:'현장을 보기 전 금액입니다. 층수, 폐기물, 작업 시간에 따라 벗어날 수 있습니다.'})]:[el('b',{textContent:'현장 확인 뒤 견적'}),el('small',{textContent:'구조와 장비에 따라 차이가 커서, 담당 지사가 확인하고 알려 드립니다.'})]))}
async function send(f){const d=new FormData(f);d.set('ajax','1');if(C.demo&&C.static)return{no:'261231-0000',demo:1};const r=await fetch(f.getAttribute('action'),{method:'POST',body:d});const j=await r.json().catch(()=>({error:'보내지 못했습니다. 잠시 뒤 다시 시도해 주세요.'}));if(!r.ok)throw Error(j.error||'보내지 못했습니다.');return j}
const phoneOk=v=>/^0\d{8,10}$/.test(v.replace(/\D/g,''));
document.addEventListener('submit',async e=>{const f=e.target;
if(f.matches('[data-find]')){e.preventDefault();const[s,g]=$$('select',f).map(x=>x.value);if(s)location.href=(C.path||(p=>'/'+p.map(encodeURIComponent).join('/')))(['area',s,g].filter(Boolean));return}
if(!f.matches('[data-ajax]'))return;e.preventDefault();const b=$('button:not([type=button])',f);let er=$('.err',f);if(!er){er=el('p',{className:'err'});er.setAttribute('role','alert');b.before(er)}er.textContent='';
if(!phoneOk(f.elements.phone.value)){er.textContent='연락처를 확인해 주세요.';f.elements.phone.focus();return}b.disabled=true;
try{const j=await send(f);const o=el('div',{className:'ok',tabIndex:-1},el('p',{textContent:j.demo?'시안 화면이라 실제로 접수되지는 않습니다. 운영에서는 이렇게 보입니다.':'접수했습니다. 확인하고 연락드리겠습니다.'}),el('b',{textContent:'접수번호 '+j.no}),j.est?el('p',{textContent:'참고 범위 '+j.est}):'',el('p',{},el('a',{href:C.track||'/track',textContent:'진행 조회에서 사진 추가하기'})));o.setAttribute('role','status');const k=$('h2',f);f.replaceChildren(k,o);f.style.display='block';f.classList.add('box');o.focus()}catch(x){er.textContent=x.message;b.disabled=false}});
// 창 열고 닫기
document.addEventListener('click',e=>{const o=e.target.closest('[data-open]');if(o){const d=document.getElementById(o.dataset.open);d.showModal();if(d.id==='bot')hello()}if(e.target.closest('[data-close]')||e.target.matches('dialog'))e.target.closest('dialog').close()});
// 영상
const v=$('#film'),vb=$('#filmb');if(v){if(matchMedia('(prefers-reduced-motion:reduce)').matches){v.removeAttribute('autoplay');v.pause()}const l=()=>vb.textContent=v.paused?'재생':'일시정지';vb.onclick=()=>v.paused?v.play():v.pause();v.onplay=v.onpause=l;l()}
// 후기 한 줄 롤링 멈춤
const rb=$('[data-roll]');if(rb)rb.onclick=()=>rb.textContent=rb.parentNode.classList.toggle('stop')?'재생':'멈춤';
// 사례와 후기: 분야 고르기, 더 보기
$$('[data-more]').forEach(b=>{const st=+b.dataset.more,all=[...b.children],w=b.parentNode,m=el('button',{type:'button',className:'btn line moreb'});let k='',n=st;b.after(m);
const go=()=>{const x=all.filter(a=>!k||a.dataset.k===k);all.forEach(a=>a.hidden=true);x.slice(0,n).forEach(a=>a.hidden=false);m.hidden=x.length<=n;m.textContent=`더 보기 (${Math.min(n,x.length)}/${x.length})`};
m.onclick=()=>{n+=st;go()};$$('.pickk button',w).forEach(c=>c.onclick=()=>{k=c.dataset.k;n=st;$$('.pickk button',w).forEach(o=>o.setAttribute('aria-pressed',o===c));go()});go()});
// 4단계 접수
const s=$('#steps');if(s){const fs=$$('fieldset',s),pg=$$('.prog li',s),er=$('.err',s);let n=0;const show=k=>{n=k;fs.forEach((x,i)=>x.classList.toggle('on',i===n));pg.forEach((x,i)=>x.classList.toggle('on',i<=n));s.classList.toggle('first',!n);s.classList.toggle('end',n===3);er.hidden=true;scrollTo({top:0})};
const bad=()=>{for(const x of fs[n].elements)if(!x.checkValidity()){er.textContent=n===0?'철거할 곳을 하나 골라 주세요.':n===1?'시·도와 시·군·구를 골라 주세요.':x.name==='agree'?'개인정보 동의가 필요합니다.':'이름과 휴대전화를 적어 주세요.';er.hidden=false;x.focus();return 1}if(n===3&&!phoneOk(s.elements.phone.value)){er.textContent='휴대전화 번호를 확인해 주세요.';er.hidden=false;return 1}};
s.classList.add('js');s.noValidate=true;show(s.elements.service.value?1:0);$('[data-next]',s).onclick=()=>bad()||show(n+1);$('[data-prev]',s).onclick=()=>show(n-1);$$('[name=service]',s).forEach(r=>r.addEventListener('click',e=>{if(e.detail)setTimeout(()=>n===0&&show(1),220)}));
s.addEventListener('submit',e=>{if(n<3){e.preventDefault();bad()||show(n+1);return}if(bad()){e.preventDefault();return}if(C.static){e.preventDefault();location.href=C.done}else $('[data-send]',s).disabled=true});
$('#q-ph').onchange=e=>{const p=$('#pv');p.replaceChildren(...[...e.target.files].slice(0,10).map(f=>el('img',{src:URL.createObjectURL(f),alt:f.name})))}}
// 지사 신청
const pf=$('#pf');if(pf){const box=$('#areas'),add=()=>{const[a,g]=$$('.addarea select',pf).map(x=>x.value);if(!a)return;const t=(a+' '+g).trim();if($$('input',box).some(i=>i.value===t))return;const c=el('span',{},g?t:t+' 전체',el('input',{type:'hidden',name:'areas[]',value:t}),el('button',{type:'button',textContent:'빼기',onclick:()=>c.remove()}));box.append(c)};$('[data-add]',pf).onclick=add;pf.addEventListener('submit',e=>{if(!$('input',box))add();let m='';if(!$('input',box))m='활동 지역을 한 곳 이상 추가해 주세요.';else if(!$('[name="services[]"]:checked',pf))m='가능한 분야를 하나 이상 골라 주세요.';if(m||C.static){e.preventDefault();if(!m){location.href=C.pdone;return}let er=$('.err',pf)||el('p',{className:'err'});er.textContent=m;$('button.big',pf).before(er)}})}
// 지원금 간단 확인
const aq=$('#aidq');if(aq)aq.onchange=()=>{const o=$('#aida');o.hidden=false;o.textContent={shop:'폐업 점포철거비 지원을 확인하세요. 2026년 접수는 마감됐고 새 공고를 기다리는 중입니다. 급하지 않다면 공고를 확인한 뒤 철거 날짜를 정하는 편이 좋습니다.',own:'내 소유 건물의 점포는 폐업 점포철거비 대상이 아닌 것이 원칙입니다. 슬레이트나 빈집에 해당하는지 확인해 보세요.',slate:'슬레이트 철거 지원을 확인하세요. 직접 뜯지 말고, 건물이 있는 읍·면·동 주민센터에 먼저 신청해야 합니다.',empty:'빈집 철거 지원을 확인하세요. 지자체 심사에서 선정된 뒤에 철거해야 합니다.'}[aq.elements.w.value]};
// 상담봇: 등록된 답으로만 말하고, 접수는 대화로 받는다
const talk=$('.talk'),bf=$('#bot form'),inp=$('#botq');let flow=null,greeted=0;
const say=(t,me)=>{const p=el('p',{textContent:t,className:me?'me':''});talk.append(p);p.scrollIntoView({block:'nearest'})};
const chips=a=>{const d=el('div',{className:'ch'});a.forEach(([t,fn])=>d.append(typeof fn==='string'?el('a',{href:fn,textContent:t}):el('button',{type:'button',textContent:t,onclick:()=>{d.remove();say(t,1);fn(t)}})));talk.append(d);d.scrollIntoView({block:'nearest'})};
const menu=()=>chips([['견적 받기',start],['비용이 궁금해요',()=>reply('비용 얼마')],['지원금',()=>reply('지원금 폐업')],['우리 지역 지사',()=>reply('지사 배정')],['진행 조회',C.track||'/track']]);
function hello(){if(greeted++)return;say(`안녕하세요, ${C.bot}입니다. 등록된 답을 찾아 드리고, 여기서 바로 견적도 접수합니다.`);menu()}
const norm=t=>t.toLowerCase().replace(/[\s?!.,~]/g,'');
function reply(q){const n=norm(q);let best=null,top=0;for(const f of C.faq){let p=0;for(const k of f[2].split(/\s+/))if(k&&n.includes(norm(k)))p+=k.length>2?3:2;if(norm(f[0])===n)p+=20;if(p>top){top=p;best=f}}
if(best&&top>=2){say(best[1]);const l=best[3];chips([...(l?[['자세히 보기',C.link?C.link(l):l]]:[]),['견적 받기',start],['다른 질문',()=>{say('편하게 물어보세요.');inp.focus()}]])}
else{say(`제가 가진 답에는 없는 질문입니다. 본사에 전달해 두겠습니다.${C.tel?' 급하시면 '+C.tel+'로 전화 주세요.':''}`);menu();if(!C.static){const d=new FormData;d.set('csrf',C.csrf);d.set('q',q);fetch('/bot-miss',{method:'POST',body:d}).catch(()=>{})}}}
function start(){flow={step:'service',d:{}};say('무엇을 철거하나요?');chips(Object.entries(C.services).map(([k,t])=>[t,()=>{flow.d.service=k;flow.step='sido';say('어느 시·도인가요?');chips(Object.keys(C.regions).map(r=>[r,()=>{flow.d.sido=r;flow.step='sgg';say('시·군·구를 골라 주세요.');chips(C.regions[r].map(g=>[g,()=>{flow.d.sgg=g;flow.step='area';say('몇 평 정도인가요? 숫자로 적어 주세요. 모르면 "모름"이라고 적어도 됩니다.');inp.focus()}]))}]))}]))}
async function finish(){const d=new FormData;Object.entries({csrf:C.csrf,source:'챗봇',agree:'1',ajax:'1',...flow.d}).forEach(([k,v])=>d.set(k,v));try{let j;if(C.static)j={no:'261231-0000',demo:1};else{const r=await fetch('/quote',{method:'POST',body:d});j=await r.json();if(!r.ok)throw Error(j.error)}say(`접수했습니다. 접수번호는 ${j.no}입니다.${j.demo?' (시안이라 실제 접수는 되지 않습니다)':''}\n담당 지사가 정해지면 연락드립니다.`);chips([['사진 추가하기',C.track||'/track'],['다른 질문',()=>inp.focus()]])}catch(x){say(x.message||'접수하지 못했습니다. 전화로 부탁드립니다.');menu()}flow=null}
bf.addEventListener('submit',e=>{e.preventDefault();const t=inp.value.trim();if(!t)return;inp.value='';say(t,1);
if(flow?.step==='area'){const a=parseInt(t.replace(/\D/g,''));if(!a&&!/모/.test(t)){say('숫자로만 적어 주세요. 예: 25');return}if(a)flow.d.area=a;const p=C.prices[flow.d.service];if(a&&p)say(`참고 범위는 ${man(p[0]*a)} ~ ${man(p[1]*a)}입니다. 현장을 보기 전 금액이라 달라질 수 있습니다.`);flow.step='phone';say('연락받을 휴대전화 번호를 적어 주세요.');return}
if(flow?.step==='phone'){if(!phoneOk(t)){say('번호를 다시 확인해 주세요. 예: 010-0000-0000');return}flow.d.phone=t;flow.step='agree';say('상담을 위해 연락처와 현장 정보를 받아 담당 지사에 전달합니다. 동의하시나요?');chips([['동의하고 접수',finish],['그만두기',()=>{flow=null;say('접수하지 않았습니다. 남긴 번호는 저장되지 않습니다.');menu()}]]);return}
flow=null;reply(t)});
})();
