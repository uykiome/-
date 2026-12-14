const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
/* theme + drawers (menu on the left, login on the right) */
$('#theme')?.addEventListener('click',()=>{const t=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=t;try{localStorage.theme=t}catch(e){}});
const veil=$('#veil');
const closeD=()=>{$$('.drawer').forEach(d=>d.hidden=true);if(veil)veil.hidden=true;document.body.style.overflow='';};
const openD=el=>{if(!el)return;closeD();el.hidden=false;veil.hidden=false;document.body.style.overflow='hidden';};
$('#menu-open')?.addEventListener('click',()=>openD($('#menu')));
$('#login-open')?.addEventListener('click',e=>{e.preventDefault();openD($('#login'));$('#login input')?.focus();});
veil?.addEventListener('click',closeD);$$('[data-close]').forEach(b=>b.onclick=closeD);addEventListener('keydown',e=>{if(e.key==='Escape')closeD();});
$('#leye')?.addEventListener('click',()=>{const p=$('#lpass');p.type=p.type==='password'?'text':'password';});

/* favourite heart on cards (login drawer opens for guests) */
document.addEventListener('click',async e=>{const b=e.target.closest('.heart');if(!b)return;e.preventDefault();if(b.dataset.busy)return;b.dataset.busy=1;
 try{const f=new FormData();f.append('id',b.dataset.id);const r=await fetch('fav.php',{method:'POST',headers:{'X-Requested-With':'fetch','X-CSRF-Token':document.querySelector('meta[name=csrf-token]').content},body:f});
  if(r.status===401){const l=$('#login-open');l?l.click():location.href='auth.php';return;}
  if(!r.ok)throw new Error('Favorites request failed');const j=await r.json();b.classList.toggle('on',j.on);b.setAttribute('aria-pressed',j.on);b.setAttribute('aria-label',j.on?b.dataset.del:b.dataset.add);if(!j.on&&b.closest('#favorites')){b.closest('.tcard')?.remove();const empty=document.querySelector('#favorites-empty');if(empty)empty.hidden=!!document.querySelector('#favorites .tcard');}}
 catch(x){console.error(x);alert(document.documentElement.lang==='kk'?'Сақтау мүмкін болмады':document.documentElement.lang==='ru'?'Не удалось сохранить':'Could not save favorite');}finally{delete b.dataset.busy;}});

/* category bar: "More" popover closes on outside click / Escape */
document.addEventListener('click',e=>{$$('.catbar details[open]').forEach(d=>{if(!d.contains(e.target))d.open=false;});});
addEventListener('keydown',e=>{if(e.key==='Escape')$$('.catbar details[open]').forEach(d=>d.open=false);});

/* listing: "Show more" reveals the next page of cards */
const sm=$('#showmore');if(sm){const left=()=>$$('#res .tcard.more').length;
 sm.onclick=()=>{$$('#res .tcard.more').slice(0,+sm.dataset.step).forEach(c=>c.classList.remove('more'));const n=left();if(!n)sm.parentElement.hidden=true;else sm.firstChild.textContent=sm.dataset.label+' ('+n+') ';};}

/* filter sidebar: always open on desktop, collapsed on phones; sort applies at once */
const fs=$('#fside');if(fs){if(innerWidth<=1000)fs.open=false;fs.querySelector('summary').addEventListener('click',e=>{if(innerWidth>1000)e.preventDefault();});fs.querySelector('select[data-auto]')?.addEventListener('change',e=>e.target.form.submit());}

/* search suggestions */
$$('input[data-suggest]').forEach(inp=>{const form=inp.form;const box=document.createElement('div');box.className='sugg';box.hidden=true;box.setAttribute('role','listbox');form.style.position='relative';form.append(box);
 let t,seq=0,items=[],cur=-1;
 const mark=()=>items.forEach((a,i)=>a.classList.toggle('cur',i===cur));
 const close=()=>{box.hidden=true;cur=-1;};
 const run=async()=>{const q=inp.value.trim();if(q.length<2){close();return;}const my=++seq;
  try{const j=await(await fetch('suggest.php?q='+encodeURIComponent(q))).json();if(my!==seq)return;
   box.innerHTML=j.r.length?j.r.map(x=>`<a href="event.php?id=${x.id}" role="option"><i style="${esc(x.p)}"></i><span><b>${esc(x.t)}</b><small>${esc(x.s)}</small></span></a>`).join('')+`<a class="all" href="index.php?all=1&q=${encodeURIComponent(q)}">${esc(j.all)} →</a>`:`<p>${esc(j.none)}</p>`;
   items=[...box.querySelectorAll('a')];cur=-1;box.hidden=false;}catch(e){}};
 inp.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(run,180);});
 inp.addEventListener('focus',()=>{if(inp.value.trim().length>=2&&box.innerHTML)box.hidden=false;});
 inp.addEventListener('keydown',e=>{if(box.hidden)return;if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();cur=(cur+(e.key==='ArrowDown'?1:-1)+items.length)%items.length;mark();}
  else if(e.key==='Enter'&&cur>=0){e.preventDefault();location.href=items[cur].href;}else if(e.key==='Escape')close();});
 document.addEventListener('click',e=>{if(!form.contains(e.target))close();});});

/* home hero slider: arrows, autoplay */
const hero=$('#hero');
if(hero){const slides=$$('.hslide');let idx=0,timer;
 const show=i=>{if(!slides.length)return;idx=(i+slides.length)%slides.length;slides.forEach(s=>s.classList.remove('on'));slides[idx].classList.add('on');$('#hc').textContent=String(idx+1).padStart(2,'0');$('#hn').textContent=String(slides.length).padStart(2,'0');};
 const auto=()=>{clearInterval(timer);timer=setInterval(()=>show(idx+1),7000);};
 $('#hnext').onclick=()=>{show(idx+1);auto();};$('#hprev').onclick=()=>{show(idx-1);auto();};
 hero.addEventListener('mouseenter',()=>clearInterval(timer));hero.addEventListener('mouseleave',auto);show(0);auto();}
/* city dropdown: search, close on outside click / Esc */
const cityEl=$('#city');
if(cityEl){const inp=cityEl.querySelector('.citysearch input'),its=[...cityEl.querySelectorAll('li')];
 inp.addEventListener('input',()=>{const q=inp.value.trim().toLowerCase();its.forEach(li=>li.hidden=!!q&&!(li.dataset.s||'').includes(q));});
 cityEl.addEventListener('toggle',()=>{if(cityEl.open){inp.value='';its.forEach(li=>li.hidden=false);setTimeout(()=>inp.focus(),30);}});
 document.addEventListener('click',e=>{if(cityEl.open&&!cityEl.contains(e.target))cityEl.open=false;});
 addEventListener('keydown',e=>{if(e.key==='Escape')cityEl.open=false;});}

/* carousels with round prev / next buttons */
$$('.rowc').forEach(r=>{const sc=r.querySelector('.scroller'),n=r.querySelector('.next'),p=r.querySelector('.prev');
 const upd=()=>{p.classList.toggle('off',sc.scrollLeft<8);n.classList.toggle('off',sc.scrollLeft+sc.clientWidth>=sc.scrollWidth-8);};
 n.onclick=()=>sc.scrollBy({left:sc.clientWidth*.85,behavior:'smooth'});p.onclick=()=>sc.scrollBy({left:-sc.clientWidth*.85,behavior:'smooth'});sc.addEventListener('scroll',upd,{passive:true});addEventListener('resize',upd);upd();});

/* home: session picker by day */

/* event page: selects navigate, date arrows, read more, share */
$$('select[data-go]').forEach(s=>s.addEventListener('change',()=>{location.href=s.value;}));
const dps=$('#dps');if(dps){const on=dps.querySelector('.on');if(on)dps.scrollLeft=Math.max(0,on.getBoundingClientRect().left-dps.getBoundingClientRect().left+dps.scrollLeft-dps.clientWidth/2+on.offsetWidth/2);$$('.dpn').forEach(b=>b.onclick=()=>dps.scrollBy({left:b.dataset.dir*260,behavior:'smooth'}));}
const ds=$('#desc'),rm=$('#rmore');if(ds&&rm){if(ds.scrollHeight>ds.clientHeight+2)rm.hidden=false;rm.onclick=()=>{const o=ds.classList.toggle('open');rm.querySelector('span').textContent=o?rm.dataset.less:rm.dataset.more;rm.querySelector('svg').style.transform=o?'rotate(180deg)':'';};}
$('#share')?.addEventListener('click',async()=>{const b=$('#share');try{if(navigator.share)await navigator.share({title:document.title,url:location.href});else{await navigator.clipboard.writeText(location.href);b.title='✓ '+b.dataset.ok;b.style.color='var(--acc)';setTimeout(()=>b.style.color='',1800);}}catch(e){}});

/* seat map: pick up to 8 seats, zoom, price bubble above the seat */
const map=$('#map');
if(map){const box=$('#sel'),go=$('#go'),hid=$('#hid'),svg=map.querySelector('svg'),tip=$('#tip'),mb=$('.mapbox');let z=1,last=null;
 const fmt=n=>String(n).replace(/\B(?=(\d{3})+(?!\d))/g,' ');
 const original=svg.getAttribute('viewBox').split(/\s+/).map(Number);let view=original.slice(),focused=null;
 const setView=v=>{view=v;svg.setAttribute('viewBox',v.join(' '));tip.hidden=true;};
 const reset=()=>{focused=null;z=1;setView(original.slice());};
 $$('[data-zoom]').forEach(b=>b.onclick=()=>{const d=+b.dataset.zoom;if(!d){reset();return;}const factor=d>0?.7:1/.7;const w=Math.min(original[2],Math.max(original[2]/12,view[2]*factor)),h=w*original[3]/original[2];setView([view[0]+(view[2]-w)/2,view[1]+(view[3]-h)/2,w,h]);if(w>=original[2])reset();});
 map.addEventListener('dblclick',reset);
 const focusSector=g=>{const b=g.getBBox(),m=g.transform.baseVal.consolidate()?.matrix;if(!m)return;const pts=[[b.x,b.y],[b.x+b.width,b.y],[b.x,b.y+b.height],[b.x+b.width,b.y+b.height]].map(([x,y])=>new DOMPoint(x,y).matrixTransform(m));const xs=pts.map(p=>p.x),ys=pts.map(p=>p.y),w=Math.max(...xs)-Math.min(...xs)+48,h=Math.max(...ys)-Math.min(...ys)+48,ratio=original[2]/original[3],ww=Math.max(w,h*ratio),hh=ww/ratio;setView([(Math.min(...xs)+Math.max(...xs)-ww)/2,(Math.min(...ys)+Math.max(...ys)-hh)/2,ww,hh]);focused=g;};
 const place=i=>{if(!i){tip.hidden=true;return;}const r=i.getBoundingClientRect(),m=mb.getBoundingClientRect(),sel=$('#ticket-type'),rate=sel?Number(sel.value==='student'?70:sel.value==='child'?50:100):100;tip.innerHTML=`<small>${i.dataset.s} · ${i.dataset.r}${i.dataset.n}</small><b>${fmt(Math.floor((+i.dataset.p*rate)/100))} ₸</b>`;tip.hidden=false;tip.style.left=(r.left-m.left+r.width/2)+'px';tip.style.top=(r.top-m.top-8)+'px';};
 const upd=()=>{const c=[...svg.querySelectorAll('.st.on')];const sel=$('#ticket-type');const rate=sel?Number(sel.value==='student'?70:sel.value==='child'?50:100):100;const sum=c.reduce((a,i)=>a+Math.floor((+i.dataset.p*rate)/100),0);
  box.innerHTML=c.length?c.map(i=>`<span class="tk"><i class="ch"></i><span><b>${i.dataset.r}${i.dataset.n}</b><small> ${esc(i.dataset.s)}</small></span><span>${fmt(Math.floor((+i.dataset.p*rate)/100))} ₸</span><button type="button" data-x="${i.dataset.k}" aria-label="remove">×</button></span>`).join(''):`<span class="muted">${esc(box.dataset.pick)}</span>`;
  hid.innerHTML=c.map(i=>`<input type="hidden" name="seats[]" value="${i.dataset.k}">`).join('');
  $('#tot').textContent=fmt(sum);go.disabled=!c.length;go.textContent=go.dataset.l+(c.length?' ('+fmt(sum)+' ₸)':'');if(last&&!last.classList.contains('on'))last=c[c.length-1]||null;place(last);};
 svg.addEventListener('click',e=>{const i=e.target.closest('.st'),g=e.target.closest('.seat-sector');if(g&&!mb.classList.contains('map-film')&&focused!==g){focusSector(g);return;}if(!i||i.classList.contains('bk'))return;const status=$('#seat-status');if(!i.classList.contains('on')&&svg.querySelectorAll('.st.on').length>=8){if(status)status.textContent=({kk:'Ең көбі 8 орын таңдауға болады.',ru:'Можно выбрать не более 8 мест.',en:'You can select at most 8 seats.'})[document.documentElement.lang];return;}if(status)status.textContent='';i.classList.toggle('on');i.setAttribute('aria-pressed',String(i.classList.contains('on')));if(i.classList.contains('on'))last=i;upd();});
 svg.addEventListener('keydown',e=>{if((e.key==='Enter'||e.key===' ')&&e.target.matches('.st:not(.bk)')){e.preventDefault();e.target.dispatchEvent(new MouseEvent('click',{bubbles:true}));}});
 svg.addEventListener('mouseover',e=>{const i=e.target.closest('.st');if(i&&!i.classList.contains('bk'))place(i);});svg.addEventListener('mouseout',()=>place(last));map.addEventListener('scroll',()=>place(last));
 $('#ticket-type')?.addEventListener('change',upd);box.addEventListener('click',e=>{const k=e.target.dataset.x;if(k){const s=svg.querySelector('[data-k="'+k+'"]');s.classList.remove('on');s.setAttribute('aria-pressed','false');upd();}});upd();}

/* chat assistant (CineBot): quick questions + free text, answers come from contact.php */
const chat=$('#chat');
if(chat){const I=JSON.parse(chat.dataset.i);
 chat.innerHTML=`<div id="cp" hidden><div class="cph"><span class="cpb">${chat.dataset.bot}</span><div><b>${esc(I.t)}</b><small>${esc(I.on)}</small></div><button type="button" id="cx" aria-label="close">${chat.dataset.close}</button></div><div id="cm"></div><div class="qc">${I.q.map(q=>`<button type="button">${esc(q)}</button>`).join('')}</div><form id="cf"><input id="ci" required autocomplete="off" placeholder="${esc(I.ph)}"><button aria-label="send">${chat.dataset.send}</button></form></div>`;
 const cp=$('#cp');
 const draw=j=>{const m=$('#cm');m.textContent='';const add=(c,t)=>{const p=document.createElement('p');p.className=c;p.textContent=t;m.append(p);};add('ad',I.hi);j.forEach(x=>{add('me',x.text);if(x.reply)add('ad',x.reply);});m.scrollTop=1e9;};
 const call=async b=>{try{draw(await(await fetch('contact.php?ajax='+(b?'send':'list'),{method:'POST',headers:{'X-CSRF-Token':document.querySelector('meta[name=csrf-token]').content},body:b})).json());}catch(e){}};
 const toggle=()=>{cp.hidden=!cp.hidden;if(!cp.hidden){call();$('#ci').focus();}};
 $('#cb').onclick=toggle;$('#cx').onclick=toggle;
 const send=t=>{const f=new FormData();f.append('text',t);call(f);};
 $('#cf').onsubmit=e=>{e.preventDefault();const v=$('#ci').value.trim();$('#ci').value='';if(v)send(v);};
 $$('.qc button').forEach(b=>b.onclick=()=>send(b.textContent));
 setInterval(()=>{if(!cp.hidden)call();},8000);}

/* payment page countdown */
const cd=$('#cd');if(cd){let l=+cd.dataset.left;const f=()=>{cd.textContent=l>0?Math.floor(l/60)+':'+String(l%60).padStart(2,'0'):'0:00';if(l--<=0)location.href='index.php';};f();setInterval(f,1000);}


/* Snowflakes on the New Year collection: real six-armed flakes, not round dots */
const snowLayer=$('#snow-layer');
if(snowLayer && !matchMedia('(prefers-reduced-motion: reduce)').matches){
  const count=38;
  for(let i=0;i<count;i++){
    const fl=document.createElement('i');fl.className='snowflake';fl.setAttribute('aria-hidden','true');
    fl.textContent='❄';
    const size=10+Math.random()*14;
    fl.style.left=(Math.random()*100)+'%';fl.style.fontSize=size+'px';
    fl.style.opacity=(.35+Math.random()*.6).toFixed(2);
    fl.style.setProperty('--drift',((Math.random()-.5)*130)+'px');
    fl.style.animationDuration=(10+Math.random()*14)+'s';fl.style.animationDelay=(-Math.random()*22)+'s';
    snowLayer.appendChild(fl);
  }
}
const tour=document.querySelector('.tour-carousel');if(tour&&!matchMedia('(prefers-reduced-motion: reduce)').matches){const slides=[...tour.querySelectorAll('.tour-slide')];let n=0;if(slides.length>1)setInterval(()=>{n=(n+1)%slides.length;slides.forEach((s,j)=>s.classList.toggle('on',j===n));},5500);}
;(()=>{const a=[...document.querySelectorAll('.auth-artslide')];let i=0;if(a.length>1)setInterval(()=>{a[i].classList.remove('on');i=(i+1)%a.length;a[i].classList.add('on')},5000)})();
