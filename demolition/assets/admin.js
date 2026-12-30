(()=>{const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
$$('[data-auto]').forEach(i=>i.onchange=()=>{if(!i.files.length)return;i.parentNode.firstChild.textContent='올리는 중';Promise.resolve(i.ready).then(()=>i.form.submit())});
const num=v=>+String(v).replace(/\D/g,'')||0;const sum=()=>{const f=$('#qf');if(!f)return;const s=$$('[name="qv[]"]',f).reduce((a,i)=>a+num(i.value),0);$('#qsum').textContent=Math.round(s*1.1).toLocaleString()+'원'};
document.addEventListener('input',e=>{if(e.target.matches('[data-won]')){const n=num(e.target.value);e.target.value=n?n.toLocaleString():'';sum()}});sum();
const ar=$('[data-addrow]');if(ar)ar.onclick=()=>{const b=$('.qt tbody'),r=b.lastElementChild.cloneNode(true);$$('input',r).forEach(i=>i.value='');b.append(r);$('input',r).focus()};
const sd=$('[data-sido]'),sg=$('[data-sgg]');if(sd&&sg)fetch('assets/regions.json').then(r=>r.json()).then(R=>{sd.onchange=()=>sg.replaceChildren(...['',...(R[sd.value]||[])].map(x=>new Option(x||'시·군·구',x)))}).catch(()=>{});
})();
