const content=document.getElementById('content'), nav=document.getElementById('nav');
const heads=[...content.querySelectorAll('h1,h2')];
heads.forEach(h=>{const a=document.createElement('a');a.href='#'+h.id;a.textContent=h.textContent;
  if(h.tagName==='H2')a.className='sub';a.dataset.id=h.id;nav.appendChild(a);});
const links=[...nav.querySelectorAll('a')], byId={}; links.forEach(l=>byId[l.dataset.id]=l);
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){
  links.forEach(l=>l.classList.remove('active'));const l=byId[e.target.id];
  if(l){l.classList.add('active');l.scrollIntoView({block:'nearest'});}}}),
  {rootMargin:'-10% 0px -80% 0px'});
heads.forEach(h=>io.observe(h));

content.querySelectorAll('pre').forEach(pre=>{
  const w=document.createElement('div');w.className='codewrap';
  pre.parentNode.insertBefore(w,pre);w.appendChild(pre);
  const b=document.createElement('button');b.className='copy';b.textContent='copy';
  b.onclick=()=>{navigator.clipboard.writeText(pre.innerText).then(()=>{
    b.textContent='copied';b.classList.add('ok');
    setTimeout(()=>{b.textContent='copy';b.classList.remove('ok');},1200);}).catch(()=>{});};
  w.appendChild(b);});

const f=document.getElementById('filter');
f.addEventListener('input',()=>{const q=f.value.trim().toLowerCase();
  links.forEach(l=>l.classList.toggle('hidden', q && !l.textContent.toLowerCase().includes(q)));});

const KEY='websec-reference-theme';
try{if(localStorage.getItem(KEY)==='light')document.body.classList.add('light');}catch(_){}
document.getElementById('theme').onclick=()=>{
  document.body.classList.toggle('light');
  try{localStorage.setItem(KEY, document.body.classList.contains('light')?'light':'dark');}catch(_){}
};

const topBtn=document.getElementById('top');
addEventListener('scroll',()=>{topBtn.style.display=scrollY>500?'block':'none';});
topBtn.onclick=()=>scrollTo({top:0,behavior:'smooth'});
const menu=document.getElementById('menu'), sb=document.getElementById('sidebar');
menu.onclick=()=>sb.classList.toggle('open');
nav.addEventListener('click',e=>{if(e.target.tagName==='A')sb.classList.remove('open');});
