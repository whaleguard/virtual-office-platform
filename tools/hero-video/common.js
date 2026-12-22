// 장면 파일들이 같이 쓰는 움직임 도구. 브라우저로 장면을 열면 그대로 재생됩니다 (#still 은 정지).
const $=i=>document.getElementById(i);
const cl=x=>Math.min(1,Math.max(0,x)),io=x=>{x=cl(x);return x<.5?8*x**4:1-(-2*x+2)**4/2},out=x=>1-(1-cl(x))**4;
const p=(t,a,d)=>out((t-a)/d),pi=(t,a,d)=>io((t-a)/d),mix=(a,b,k)=>a+(b-a)*k;
const tr=(e,s)=>e.style.transform=s,op=(e,v)=>{e.style.opacity=v;e.style.visibility=v>0?'visible':'hidden'};
const press=(t,a)=>1-.04*Math.sin(Math.PI*cl((t-a)/.28));
const draw=(e,k)=>{e.style.strokeDasharray='1 1.1';e.style.strokeDashoffset=1-k;op(e,k>0?1:0)};
function play(){render(0);if(!location.hash)(function f(n){render(n/1000);requestAnimationFrame(f)})(0)}
