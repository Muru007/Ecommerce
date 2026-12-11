(function(){try{var d=document,b=d.body;
/* first-visit preloader */
var pl=d.getElementById('pl');if(pl&&!d.documentElement.classList.contains('seen')){setTimeout(function(){pl.classList.add('out');setTimeout(function(){pl.remove()},1200);try{localStorage.uss=1}catch(e){}},2500)}else if(pl)pl.remove();
/* hero slider */
var h=d.getElementById('hero');if(h&&h.querySelector('.sl')){var s=h.querySelectorAll('.sl'),dt=h.querySelector('.dots'),i=0,t;
s.forEach(function(_,k){var x=d.createElement('button');x.setAttribute('aria-label','Slide '+(k+1));x.onclick=function(){go(k)};dt.appendChild(x)});
function go(n){s[i].classList.remove('on');dt.children[i].classList.remove('on');i=(n+s.length)%s.length;s[i].classList.add('on');dt.children[i].classList.add('on');clearInterval(t);t=setInterval(function(){go(i+1)},5500)}
h.querySelector('.l').onclick=function(){go(i-1)};h.querySelector('.r').onclick=function(){go(i+1)};
var sx=0;h.addEventListener('touchstart',function(e){sx=e.touches[0].clientX},{passive:true});h.addEventListener('touchend',function(e){var dx=e.changedTouches[0].clientX-sx;if(Math.abs(dx)>40)go(i+(dx<0?1:-1))});go(0)}
/* scroll reveal with stagger */
if('IntersectionObserver'in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{threshold:0,rootMargin:'0px 0px -6% 0px'});
d.querySelectorAll('.sh,.card,.cats a,.promo .wrap,.box,.pd>div,.fg>div,.kp div,.tw').forEach(function(el){var k=Array.prototype.indexOf.call(el.parentNode.children,el);el.classList.add('rv');el.style.transitionDelay=Math.min(k,7)*70+'ms';io.observe(el)})}
/* page transitions: instant native navigation + slim progress bar (no blank screen, no artificial delay) */
var np=d.createElement('div');np.id='np';np.setAttribute('aria-hidden','true');np.innerHTML='<i></i><span>Still loading&hellip;</span>';b.appendChild(np);
var npa,npb;function npOff(){clearTimeout(npa);clearTimeout(npb);np.className=''}
function npOn(){npOff();void np.offsetWidth;np.className='on';npa=setTimeout(function(){np.className='on slow'},2500);npb=setTimeout(npOff,15000)}
d.addEventListener('click',function(e){var a=e.target.closest('a');if(!a||e.button||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||a.target||a.hasAttribute('download')||!a.href||a.hasAttribute('data-wl')||(a.hasAttribute('data-cart-open')&&!b.classList.contains('nocd'))||a.origin!==location.origin||!/^https?:/.test(a.protocol)||a.pathname===location.pathname&&a.search===location.search)return;setTimeout(function(){if(!e.defaultPrevented)npOn()},0)});
d.addEventListener('submit',function(e){var f=e.target;if(f.target==='_blank')return;setTimeout(function(){if(!e.defaultPrevented)npOn()},0)});
window.addEventListener('pageshow',function(){npOff();b.classList.remove('leaving')});
/* support widget */
var w=d.getElementById('sw');if(w){var bt=w.querySelector('.sw-b');function tg(f){var o=f===undefined?!w.classList.contains('open'):f;w.classList.toggle('open',o);bt.setAttribute('aria-expanded',o)}
bt.onclick=function(){tg()};w.querySelector('.sw-x').onclick=function(){tg(false)};d.addEventListener('keydown',function(e){if(e.key==='Escape')tg(false)});d.addEventListener('click',function(e){if(!w.contains(e.target))tg(false)})}
}catch(err){window.console&&console.error(err)}})();
(function(){try{var t=document.querySelector('#cc .ct');if(!t)return;var p=document.querySelector('#cc .p'),n=document.querySelector('#cc .n'),tm;
function st(){var m=t.scrollWidth-t.clientWidth;p.disabled=t.scrollLeft<4;n.disabled=t.scrollLeft>m-4;if(m<8){p.parentNode.style.display='none'}}
function mv(d){t.scrollBy({left:d*Math.max(220,t.clientWidth*.7),behavior:'smooth'})}
p.onclick=function(){mv(-1);rs()};n.onclick=function(){mv(1);rs()};t.addEventListener('scroll',st,{passive:true});window.addEventListener('resize',st);st();
function rs(){clearInterval(tm);if(window.matchMedia('(prefers-reduced-motion:reduce)').matches)return;tm=setInterval(function(){if(t.scrollLeft>=t.scrollWidth-t.clientWidth-4)t.scrollTo({left:0,behavior:'smooth'});else mv(1)},4500)}
['mouseenter','touchstart','focusin'].forEach(function(e){t.addEventListener(e,function(){clearInterval(tm)},{passive:true})});['mouseleave','touchend'].forEach(function(e){t.addEventListener(e,rs,{passive:true})});rs();
var dn=false,sx=0,sl=0,mvd=false;t.addEventListener('mousedown',function(e){dn=true;mvd=false;sx=e.pageX;sl=t.scrollLeft});
window.addEventListener('mouseup',function(){if(dn){dn=false;t.classList.remove('dg');setTimeout(function(){mvd=false},60)}});
t.addEventListener('mousemove',function(e){if(!dn)return;var d=e.pageX-sx;if(Math.abs(d)>8){mvd=true;t.classList.add('dg')}t.scrollLeft=sl-d});
t.addEventListener('click',function(e){if(mvd){e.preventDefault();e.stopPropagation();mvd=false}},true);
}catch(err){window.console&&console.error(err)}})();
(function(){try{var d=document,b=d.body,$=function(s){return d.querySelector(s)};
/* ---- mobile menu: ONE controller, closes only on an explicit user action ----
   Closes on: close button, tap on the dark backdrop, tapping a navigation link, Escape, or the screen growing to desktop width.
   Never closes on timers, scrolling, resizing (address-bar show/hide), focus changes, carousel/search/PWA/widget handlers or page lifecycle events.
   Anything else that strips the open state is reverted by the guard below. */
var mb=$('#mb'),dr=$('#dr');
if(mb&&dr){
 var want=false,openedAt=0,downOnBackdrop=false,lastFocus=null,GRACE=400,desk=window.matchMedia('(min-width:901px)');
 var apply=function(){b.classList.toggle('dro',want);mb.setAttribute('aria-expanded',want?'true':'false');mb.setAttribute('aria-label',want?'Close menu':'Open menu');dr.setAttribute('aria-hidden',want?'false':'true')};
 var openMenu=function(){if(want)return;want=true;openedAt=Date.now();lastFocus=d.activeElement;apply();setTimeout(function(){if(want){var x=dr.querySelector('.drx');x&&x.focus({preventScroll:true})}},60)};
 var closeMenu=function(why){if(!want)return;want=false;apply();if(why!=='nav'&&why!=='cart'&&lastFocus&&lastFocus.focus){try{lastFocus.focus({preventScroll:true})}catch(e){}}};
 window.__ussMenu={open:openMenu,close:closeMenu,isOpen:function(){return want}};
 mb.setAttribute('aria-expanded','false');mb.setAttribute('aria-controls','dr');dr.setAttribute('aria-hidden','true');
 mb.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();want?closeMenu('toggle'):openMenu()});
 /* backdrop: the press AND the release must both land on the backdrop, and not within the opening gesture */
 dr.addEventListener('pointerdown',function(e){downOnBackdrop=(e.target===dr)});
 dr.addEventListener('click',function(e){var t=e.target,a=t.closest&&t.closest('a[href]');
  if(t.closest&&t.closest('.drx')){closeMenu('x');return}
  if(t===dr){if(downOnBackdrop&&Date.now()-openedAt>GRACE)closeMenu('backdrop');downOnBackdrop=false;return}
  if(a&&!a.hasAttribute('target')){var h=a.getAttribute('href')||'';if(h&&h.charAt(0)!=='#'&&!/^javascript:/i.test(h))closeMenu(a.hasAttribute('data-cart-open')?'cart':'nav')}});
 d.addEventListener('keydown',function(e){if(!want)return;
  if(e.key==='Escape'){closeMenu('esc');return}
  if(e.key==='Tab'){var f=Array.prototype.slice.call(dr.querySelectorAll('a[href],button:not([disabled]),summary')).filter(function(x){return x.offsetParent!==null});if(!f.length)return;var a0=f[0],z=f[f.length-1];
   if(e.shiftKey&&d.activeElement===a0){e.preventDefault();z.focus()}else if(!e.shiftKey&&d.activeElement===z){e.preventDefault();a0.focus()}}});
 var onDesk=function(m){if(m.matches)closeMenu('desktop')};desk.addEventListener?desk.addEventListener('change',onDesk):desk.addListener(onDesk);
 /* guard: if any other script/extension/stale cache removes the open class while the user has not asked to close, put it back */
 if(window.MutationObserver)new MutationObserver(function(){if(want&&!b.classList.contains('dro')){b.classList.add('dro');window.console&&console.warn('[menu] an unexpected close was blocked')}}).observe(b,{attributes:true,attributeFilter:['class']});
 /* bfcache restore: never come back half-open */
 window.addEventListener('pageshow',function(e){if(e.persisted){want=false;apply()}});
}
var ax=$('#annx');if(ax)ax.onclick=function(){$('#ann').style.display='none'};
var cm=$('.cm'),cb=$('#cbt');if(cm&&cb){cb.onclick=function(e){e.stopPropagation();cm.classList.toggle('open')};d.addEventListener('click',function(e){if(!cm.contains(e.target))cm.classList.remove('open')})}
var mh=$('.mh');if(mh){var sc=function(){mh.classList.toggle('sc',window.scrollY>8)};addEventListener('scroll',sc,{passive:true});sc()}
}catch(err){window.console&&console.error(err)}})();

/* ===================== v5 shopping experience ===================== */
(function(){try{var d=document,b=d.body;
function $(s,r){return(r||d).querySelector(s)}function $$(s,r){return Array.prototype.slice.call((r||d).querySelectorAll(s))}
var tok=($('meta[name=csrf]')||{}).content||'',cd=$('#cd'),cdin=$('#cdin'),ts=$('#ts'),lastFocus=null,animT,
 reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion:reduce)').matches,
 mob=function(){return window.matchMedia('(max-width:900px)').matches},
 ICON={check:'<svg class="i" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>',heart:'<svg class="i" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>',x:'<svg class="i" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>'};
/* ---------- network ---------- */
function api(url,data,o){o=o||{};var fd=new FormData();Object.keys(data).forEach(function(k){fd.append(k,data[k])});fd.append('t',tok);
 var ctl=window.AbortController?new AbortController():null,tm=setTimeout(function(){if(ctl)ctl.abort()},15000);
 return fetch(url,{method:'POST',body:fd,credentials:'same-origin',cache:'no-store',signal:ctl?ctl.signal:undefined,headers:{'X-Requested-With':'fetch',Accept:'application/json'}})
 .then(function(r){clearTimeout(tm);return r.json().catch(function(){return null}).then(function(j){return j||{ok:false,msg:r.status>=500?'The shop is busy right now. Please try again in a moment.':'Something went wrong. Please try again.'}})},function(e){clearTimeout(tm);throw e})
 .then(function(r){if(r&&r.t){tok=r.t;var m=$('meta[name=csrf]');if(m)m.setAttribute('content',r.t)}
  if(r&&r.retry&&!o.retried)return api(url,data,{retried:true}); /* session was renewed: send the same request once more, silently */
  if(r&&r.reload){setTimeout(function(){location.reload()},1200)}
  return r})}
function fail(e){var t=e&&e.name==='AbortError';toast({kind:'err',title:t?'Taking too long':'Connection problem',msg:t?'The request timed out. Please try again.':'Please check your internet and try again.'})}
/* ---------- toast ---------- */
function toast(o){if(!ts)return;var t=d.createElement('div');t.className='t';t.setAttribute('role','status');
 var im=d.createElement('span');im.className='t-im';
 if(o.img){var g=d.createElement('img');g.alt='';g.src=o.img;im.appendChild(g)}else{im.classList.add(o.kind==='err'?'err':'ic2');im.innerHTML=o.kind==='err'?ICON.x:(o.kind==='heart'?ICON.heart:ICON.check)}
 var tx=d.createElement('div');tx.className='t-tx';var bb=d.createElement('b');bb.textContent=o.title||'';tx.appendChild(bb);if(o.msg){var sm=d.createElement('small');sm.textContent=o.msg;tx.appendChild(sm)}
 t.appendChild(im);t.appendChild(tx);
 if(o.action){var a=d.createElement('button');a.type='button';a.className='t-a';a.textContent=o.action.label;a.onclick=function(){kill();o.action.fn()};t.appendChild(a)}
 var dur=o.dur||(o.action?4800:3600);var p=d.createElement('i');p.className='t-p';p.style.setProperty('--d',dur+'ms');t.appendChild(p);
 var cap=mob()?1:3;while(ts.children.length>=cap)ts.removeChild(ts.firstChild);ts.appendChild(t);
 var tm=setTimeout(kill,dur);function kill(){clearTimeout(tm);if(!t.parentNode)return;t.classList.add('out');setTimeout(function(){t.parentNode&&t.parentNode.removeChild(t)},360)}
 t.addEventListener('mouseenter',function(){clearTimeout(tm);p.style.animationPlayState='paused'});t.addEventListener('mouseleave',function(){p.style.animationPlayState='running';tm=setTimeout(kill,1800)});
 return kill}
/* ---------- cart state ---------- */
function bump(){$$('[data-cart-icon]').forEach(function(e){e.classList.remove('bump');void e.offsetWidth;e.classList.add('bump');setTimeout(function(){e.classList.remove('bump')},800)})}
function sync(r){if(!r)return;
 if(r.count!==undefined)$$('[data-cart-count]').forEach(function(e){var o=+e.getAttribute('data-n');e.textContent=r.count;e.setAttribute('data-n',r.count);if(o!==r.count){e.classList.remove('pop');void e.offsetWidth;e.classList.add('pop')}});
 if(r.totalFmt)$$('[data-cart-total]').forEach(function(e){e.textContent=r.totalFmt});
 if(r.wl!==undefined)$$('[data-wl-count]').forEach(function(e){e.textContent=r.wl;e.setAttribute('data-n',r.wl)});
 if(r.html&&cdin)cdin.innerHTML=r.html}
function refresh(){return fetch('/cart.php?json=1',{credentials:'same-origin',headers:{Accept:'application/json'}}).then(function(r){return r.json()}).then(sync).catch(function(){})}
/* ---------- drawer ---------- */
function trap(e){if(e.key!=='Tab'||!b.classList.contains('cdo'))return;var f=$$('a[href],button:not([disabled])',cd).filter(function(x){return x.offsetParent!==null});if(!f.length)return;var a=f[0],z=f[f.length-1];if(e.shiftKey&&d.activeElement===a){e.preventDefault();z.focus()}else if(!e.shiftKey&&d.activeElement===z){e.preventDefault();a.focus()}}
function openCart(){if(!cd||b.classList.contains('cdo'))return;lastFocus=d.activeElement;if(window.__ussMenu)window.__ussMenu.close('cart');else b.classList.remove('dro');cd.classList.add('anim');clearTimeout(animT);animT=setTimeout(function(){cd.classList.remove('anim')},1100);
 b.classList.add('cdo');cd.setAttribute('aria-hidden','false');refresh();setTimeout(function(){var x=$('.cd-x',cd);x&&x.focus({preventScroll:true})},120)}
function closeCart(){if(!b.classList.contains('cdo'))return;b.classList.remove('cdo');cd.setAttribute('aria-hidden','true');if(lastFocus&&lastFocus.focus)try{lastFocus.focus({preventScroll:true})}catch(e){}}
d.addEventListener('keydown',function(e){if(e.key==='Escape')closeCart();trap(e)});
/* swipe-down to dismiss (mobile bottom sheet) */
(function(){if(!cd)return;var p=$('.cd-p',cd),y0=0,dy=0,on=false;
 cd.addEventListener('touchstart',function(e){if(!mob()||!e.target.closest('.cd-grip,.cd-h'))return;on=true;y0=e.touches[0].clientY;dy=0;p.classList.add('drag')},{passive:true});
 cd.addEventListener('touchmove',function(e){if(!on)return;dy=Math.max(0,e.touches[0].clientY-y0);p.style.transform='translateY('+dy+'px)'},{passive:true});
 cd.addEventListener('touchend',function(){if(!on)return;on=false;p.classList.remove('drag');p.style.transform='';if(dy>90)closeCart()})})();
/* ---------- fly to cart ---------- */
function vis(e){return e.getClientRects().length>0}
function fly(src){if(reduce)return;var t=$$('[data-cart-target]').filter(vis)[0];if(!t||!src)return;var a=src.getBoundingClientRect(),z=t.getBoundingClientRect();if(!a.width)return;
 var s=Math.min(a.width,a.height,mob()?120:150),c=d.createElement('div');c.className='fly';var u=src.currentSrc||src.src;if(u)c.style.backgroundImage='url("'+u+'")';
 var cx=a.left+a.width/2,cy=a.top+a.height/2;c.style.cssText+=';left:'+(cx-s/2)+'px;top:'+(cy-s/2)+'px;width:'+s+'px;height:'+s+'px';b.appendChild(c);
 var dx=z.left+z.width/2-cx,dy=z.top+z.height/2-cy,k=26/s;
 var an=c.animate([{transform:'translate(0,0) scale(1)',opacity:1},{transform:'translate('+dx*.55+'px,'+(dy*.35-60)+'px) scale('+Math.max(.5,k*4)+')',opacity:.95,offset:.5},{transform:'translate('+dx+'px,'+dy+'px) scale('+k+')',opacity:.35}],{duration:780,easing:'cubic-bezier(.55,.05,.7,.45)'});
 an.onfinish=function(){c.remove();bump()};an.oncancel=function(){c.remove()}}
function srcOf(f){var c=f.closest('.card'),i=c?$('.im img',c):$('#big');return i}
/* ---------- add to cart ---------- */
function say(f,t,k){var m=f.parentNode&&$('.qf-msg',f.parentNode);if(!m)return;m.textContent=t||'';m.hidden=!t;m.className='qf-msg'+(k?' '+k:'')}
d.addEventListener('submit',function(e){var f=e.target;if(!f.matches||!f.matches('form[data-add]'))return;
 if(!window.fetch||!window.FormData)return; /* very old browser: normal form POST still works */
 e.preventDefault();var btn=$('button[type=submit]',f);if(!btn||f.getAttribute('data-busy')==='1')return;
 var qi=f.elements.qty,qty=1;if(qi){var mx=parseInt(qi.getAttribute('max'),10)||999;qty=parseInt(qi.value,10);if(!qty||qty<1)qty=1;if(qty>mx)qty=mx;qi.value=qty}
 var id=f.elements.id.value;if(btn._h===undefined)btn._h=btn.innerHTML;
 function idle(){f.removeAttribute('data-busy');btn.classList.remove('ld');btn.removeAttribute('aria-busy')}
 var dd={act:'add',id:id,qty:qty};if(f.elements.vid){if(!f.elements.vid.value){var ms=$$('.vr-g:not([data-done])',f.closest('.pi')||d).map(function(g){g.classList.add('need');return g.getAttribute('data-name')});say(f,'Please choose '+ms.join(', ')+'.','err');toast({kind:'err',title:'Choose your options',msg:ms.join(', ')});return}dd.vid=f.elements.vid.value}
 f.setAttribute('data-busy','1');btn.classList.add('ld');btn.setAttribute('aria-busy','true');say(f,'');
 api('/cart.php',dd).then(function(r){idle();r=r||{ok:false,msg:'Something went wrong. Please try again.'};
  try{sync(r)}catch(x){}
  if(!r.ok){say(f,r.msg||'Could not add this item.','err');toast({kind:'err',title:'Could not add item',msg:r.msg});return}
  try{clearTimeout(btn._t);btn.classList.add('done');btn.innerHTML=ICON.check+'<span>Added</span>';btn._t=setTimeout(function(){btn.classList.remove('done');btn.innerHTML=btn._h},1600);
   fly(srcOf(f));if(reduce)bump()}catch(x){}
  try{if(navigator.vibrate)navigator.vibrate(18)}catch(x){}
  say(f,(r.item?r.item.name+' added to your cart.':'Added to your cart.')+(r.msg?' '+r.msg:''),'ok');
  toast({img:r.item&&r.item.img,title:'Added to cart',msg:r.msg||(r.item?r.item.name:''),action:{label:'View cart',fn:function(){nocd()?location.href='/cart.php':openCart()}}})
 },function(err){idle();say(f,'Could not reach the shop. Please try again.','err');fail(err)})});
function nocd(){return b.classList.contains('nocd')}
/* ---------- drawer: qty / remove / undo ---------- */
function row(el){return el.closest('.cd-it')}
function focusBack(id,sel){var r=$('.cd-it[data-id="'+id+'"] '+sel,cd);if(r&&!r.disabled)r.focus({preventScroll:true})}
if(cd)cd.addEventListener('click',function(e){
 var cl=e.target.closest('[data-cd-close]');if(cl){closeCart();return}
 var q=e.target.closest('[data-q]'),rm=e.target.closest('[data-rm]');if(!q&&!rm)return;var r=row(e.target);if(!r||r.classList.contains('busy'))return;
 var id=r.getAttribute('data-id'),cur=+r.getAttribute('data-qty'),nx=rm?0:cur+(+q.getAttribute('data-q')),name=($('.cd-nm',r)||{}).textContent||'Item';
 if(nx<1){r.classList.add('rm');var t0=Date.now();
  api('/cart.php',{act:'del',id:id}).then(function(res){setTimeout(function(){sync(res);if(res.ok===false){toast({kind:'err',title:'Could not remove',msg:res.msg});return}
   toast({kind:'check',title:'Removed from cart',msg:name,action:{label:'Undo',fn:function(){api('/cart.php',{act:'add',id:id,qty:cur}).then(function(x){sync(x);bump()}).catch(fail)}}})},Math.max(0,380-(Date.now()-t0)))}).catch(function(){r.classList.remove('rm');fail()});return}
 r.classList.add('busy');
 api('/cart.php',{act:'upd',id:id,qty:nx}).then(function(res){sync(res);focusBack(id,q?'[data-q="'+q.getAttribute('data-q')+'"]':'');if(res.msg)toast({kind:'err',title:'Stock limit',msg:res.msg})}).catch(function(){r.classList.remove('busy');fail()})});
/* ---------- open drawer triggers ---------- */
d.addEventListener('click',function(e){var a=e.target.closest('[data-cart-open]');if(!a||nocd()||e.metaKey||e.ctrlKey||e.shiftKey)return;e.preventDefault();b.classList.contains('cdo')?closeCart():openCart()});
window.addEventListener('pageshow',function(e){b.classList.remove('leaving');$$('form[data-add]').forEach(function(f){f.removeAttribute('data-busy');var bt=$('button[type=submit]',f);if(bt){bt.classList.remove('ld');bt.removeAttribute('aria-busy')}});if(e.persisted){b.classList.remove('cdo');refresh()}});
/* ---------- steppers (product page + cart page) ---------- */
d.addEventListener('click',function(e){var s=e.target.closest('[data-step]');if(!s)return;var g=s.closest('.qs'),i=g&&$('input',g);if(!i)return;
 var v=(parseInt(i.value,10)||1)+(+s.getAttribute('data-step')),mn=+(i.min||1),mx=+(i.max||999);v=Math.max(mn,Math.min(mx,v));if(v===+i.value)return;i.value=v;
 if(g.tagName==='FORM'){s.disabled=true;g.submit()}});
d.addEventListener('change',function(e){var i=e.target;if(!i.matches||!i.matches('.qf input[name=qty]'))return;var mx=parseInt(i.getAttribute('max'),10)||999,v=parseInt(i.value,10);if(!v||v<1)v=1;if(v>mx)v=mx;i.value=v});
/* ---------- wishlist ---------- */
d.addEventListener('click',function(e){var a=e.target.closest('[data-wl]');if(!a)return;e.preventDefault();if(a.classList.contains('busy'))return;a.classList.add('busy');var id=a.getAttribute('data-wl');
 api('/wishlist.php',{id:id}).then(function(r){a.classList.remove('busy');if(!r.ok){toast({kind:'err',title:'Wishlist',msg:r.msg});return}
  $$('[data-wl="'+id+'"]').forEach(function(x){x.classList.toggle('on',r.on);x.setAttribute('aria-pressed',r.on);x.classList.remove('beat');void x.offsetWidth;x.classList.add('beat');if(x.classList.contains('wl-t')){var sp=$('span',x);if(sp)sp.textContent=r.on?'Saved to wishlist':'Save to wishlist'}});
  sync({wl:r.count});
  toast({kind:r.on?'heart':'check',title:r.on?'Saved to wishlist':'Removed from wishlist',msg:r.name,action:r.on?{label:'View',fn:function(){location.href='/wishlist.php'}}:null,dur:2800});
  var g=$('#wlg');if(g&&!r.on){var c=a.closest('.card');if(c){c.style.transition='opacity .35s,transform .35s';c.style.opacity=0;c.style.transform='scale(.92)';setTimeout(function(){c.remove();if(!g.children.length){g.remove();var em=$('#wle');if(em)em.hidden=false}},360)}}
 }).catch(function(){a.classList.remove('busy');fail()})});
/* ---------- product gallery ---------- */
var big=$('#big');if(big)$$('.th img').forEach(function(t){function pick(){big.src=t.src;$$('.th img').forEach(function(x){x.classList.toggle('on',x===t)})}t.addEventListener('click',pick);t.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();pick()}})});
/* ---------- share product (product page) ---------- */
(function(){var btn=$('[data-share]'),sh=$('#shs');if(!btn||!sh)return;
 var D={url:btn.getAttribute('data-url')||location.href.split('#')[0],title:btn.getAttribute('data-title')||d.title,text:btn.getAttribute('data-text')||''},
  canNative=!!navigator.share,last=null,pnl=$('.shs-p',sh),cpy=$('[data-sh=copy]',sh),cpyT=null;
 var msg=(D.text||D.title),u=encodeURIComponent(D.url),both=encodeURIComponent(msg+'\n'+D.url);
 var L={whatsapp:'https://wa.me/?text='+both,facebook:'https://www.facebook.com/sharer/sharer.php?u='+u,x:'https://twitter.com/intent/tweet?text='+encodeURIComponent(msg)+'&url='+u,telegram:'https://t.me/share/url?url='+u+'&text='+encodeURIComponent(msg),email:'mailto:?subject='+encodeURIComponent(D.title)+'&body='+both};
 $$('a[data-sh]',sh).forEach(function(a){var k=a.getAttribute('data-sh');if(L[k])a.href=L[k]});
 var nat=$('[data-sh=native]',sh);if(nat&&!canNative)nat.hidden=true;
 function isOpen(){return sh.classList.contains('on')}
 function open(){if(isOpen())return;last=d.activeElement;sh.classList.add('on');sh.setAttribute('aria-hidden','false');b.classList.add('shs-lock');btn.setAttribute('aria-expanded','true');setTimeout(function(){var x=$('.shs-x',sh);x&&x.focus({preventScroll:true})},80)}
 function close(){if(!isOpen())return;sh.classList.remove('on');sh.setAttribute('aria-hidden','true');b.classList.remove('shs-lock');btn.setAttribute('aria-expanded','false');pnl.style.transform='';if(last&&last.focus)try{last.focus({preventScroll:true})}catch(e){}}
 function done(){if(!cpy)return;var l=$('span',cpy);clearTimeout(cpyT);cpy.classList.add('ok');if(l)l.textContent='Copied';cpyT=setTimeout(function(){cpy.classList.remove('ok');if(l)l.textContent='Copy link'},1800)}
 function manual(){var i=$('.shs-u',sh);try{i.focus();i.select();i.setSelectionRange(0,9999);if(d.execCommand&&d.execCommand('copy')){done();toast({title:'Link copied',msg:'Paste it anywhere to share.',dur:2400});return}}catch(e){}
  toast({kind:'err',title:'Press and hold to copy',msg:D.url,dur:5000})}
 function copy(){if(navigator.clipboard&&window.isSecureContext&&navigator.clipboard.writeText){navigator.clipboard.writeText(D.url).then(function(){done();toast({title:'Link copied',msg:'Paste it anywhere to share.',dur:2400})},manual)}else manual()}
 function native(){if(!navigator.share){copy();return}
  navigator.share({title:D.title,text:msg,url:D.url}).then(close,function(err){if(err&&err.name==='AbortError')return;copy()})}
 btn.addEventListener('click',function(e){e.preventDefault();isOpen()?close():open()});
 sh.addEventListener('click',function(e){var t=e.target;
  if(t.closest('[data-shs-close]')){close();return}
  var o=t.closest('[data-sh]');if(!o)return;var k=o.getAttribute('data-sh');
  if(k==='copy'){copy();return}
  if(k==='native'){native();return}
  /* web / app links open in their own tab or app; close the sheet after the tap has been handed off */
  setTimeout(close,250)});
 var ui=$('.shs-u',sh);if(ui){ui.value=D.url;ui.addEventListener('focus',function(){var el=this;setTimeout(function(){try{el.select()}catch(e){}},0)})}
 d.addEventListener('keydown',function(e){if(!isOpen())return;if(e.key==='Escape'){close();return}
  if(e.key==='Tab'){var f=$$('a[href],button:not([disabled]),input',sh).filter(function(x){return x.offsetParent!==null&&!x.hidden});if(!f.length)return;var a=f[0],z=f[f.length-1];
   if(e.shiftKey&&d.activeElement===a){e.preventDefault();z.focus()}else if(!e.shiftKey&&d.activeElement===z){e.preventDefault();a.focus()}}});
 /* swipe down to dismiss (phones) */
 (function(){var y0=0,dy=0,on=false;
  sh.addEventListener('touchstart',function(e){if(!mob()||!e.target.closest('.shs-grip,.shs-h'))return;on=true;y0=e.touches[0].clientY;dy=0;pnl.style.transition='none'},{passive:true});
  sh.addEventListener('touchmove',function(e){if(!on)return;dy=Math.max(0,e.touches[0].clientY-y0);pnl.style.transform='translateY('+dy+'px)'},{passive:true});
  sh.addEventListener('touchend',function(){if(!on)return;on=false;pnl.style.transition='';if(dy>80)close();else pnl.style.transform=''})})();
 window.addEventListener('pageshow',function(e){if(e.persisted)close()});
})();
/* ---------- misc ---------- */
$$('details.fd').forEach(function(x){x.open=!mob()});
var fl=$('#fl');if(fl)setTimeout(function(){toast({title:fl.getAttribute('data-msg')})},400);
}catch(err){window.console&&console.error(err)}})();

/* ===================== PWA: service worker + install prompts ===================== */
(function(){try{var d=document,b=d.body,ev=null,KEY='uss_pwa_dismissed',pop=null;
 if('serviceWorker'in navigator&&(location.protocol==='https:'||location.hostname==='localhost'))window.addEventListener('load',function(){navigator.serviceWorker.register('/sw.js').catch(function(){})});
 var standalone=(window.matchMedia&&matchMedia('(display-mode:standalone)').matches)||navigator.standalone===true;
 var ios=/iphone|ipad|ipod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
 if(standalone)return;
 function get(){try{return +localStorage.getItem(KEY)||0}catch(e){return 0}}function set(v){try{localStorage.setItem(KEY,v)}catch(e){}}
 function btns(){return Array.prototype.slice.call(d.querySelectorAll('[data-pwa]'))}
 function showBtns(){if(ev||ios)btns().forEach(function(x){x.hidden=false})}
 function hidePop(){if(!pop)return;var p=pop;pop=null;p.classList.add('out');setTimeout(function(){p.remove()},380)}
 function install(){if(ev){var e=ev;ev=null;e.prompt();e.userChoice.then(function(c){if(c.outcome==='accepted'){btns().forEach(function(x){x.hidden=true})}else{ev=e}}).catch(function(){});hidePop()}else if(ios)popup(true)}
 var SHARE='<svg class="i" viewBox="0 0 24 24"><path d="M4 12v7a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7"/><path d="m16 6-4-4-4 4"/><path d="M12 2v14"/></svg>';
 function popup(force){if(pop||b.classList.contains('nocd')&&!force)return;if(!force&&Date.now()-get()<6048e5)return;
  pop=d.createElement('div');pop.id='pwa';pop.setAttribute('role','dialog');pop.setAttribute('aria-label','Install app');
  pop.innerHTML='<img src="/assets/icons/icon-192.png" alt="" width="48" height="48"><div><b>Install Urban Source</b><small>'+(ev?'Add our app to your home screen for faster, easier shopping.':'Tap '+SHARE+' then <b style="display:inline;font-size:inherit;color:#fff">Add to Home Screen</b>.')+'</small></div>'+(ev?'<button type="button" class="btn sm" data-go>Install</button>':'')+'<button type="button" class="pwa-x" aria-label="Dismiss"><svg class="i" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button>';
  d.body.appendChild(pop);var go=pop.querySelector('[data-go]');if(go)go.onclick=install;pop.querySelector('.pwa-x').onclick=function(){set(Date.now());hidePop()}}
 window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();ev=e;showBtns();setTimeout(function(){popup()},7000)});
 window.addEventListener('appinstalled',function(){ev=null;set(Date.now()+31536e6);btns().forEach(function(x){x.hidden=true});hidePop()});
 d.addEventListener('click',function(e){var t=e.target.closest('[data-pwa]');if(t){e.preventDefault();install()}});
 if(ios){showBtns();setTimeout(function(){popup()},9000)}
}catch(err){window.console&&console.error(err)}})();

/* ===================== v7: mobile product carousels + auth UI ===================== */
(function(){try{var d=document;
function $$(s,r){return Array.prototype.slice.call((r||d).querySelectorAll(s))}
var mq=window.matchMedia('(max-width:768px)'),reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion:reduce)').matches;
function per(){var w=window.innerWidth;return w<=768?2:(w<=1024?3:5)}
var AUTO=4500;
$$('[data-car]').forEach(function(w){var t=w.querySelector('.car'),c=w.querySelector('.car-c'),pv=w.querySelector('[data-car-prev]'),nx=w.querySelector('[data-car-next]'),dt=w.querySelector('.car-d'),pages=0,cur=0,P=2,timer=null,hold=0,vis=true;
 function step(){var k=t.children[0],k2=t.children[1];return k&&k2?k2.offsetLeft-k.offsetLeft:t.clientWidth}
 function build(){var n=t.children.length;P=per();pages=Math.ceil(n/P);dt.innerHTML='';
  if(pages<2){c.hidden=true;stop();return}c.hidden=false;
  for(var i=0;i<pages;i++)(function(i){var b=d.createElement('button');b.type='button';b.setAttribute('role','tab');b.setAttribute('aria-label','Page '+(i+1)+' of '+pages);b.onclick=function(){go(i);restart()};dt.appendChild(b)})(i);upd();start()}
 function go(i){i=Math.max(0,Math.min(pages-1,i));t.scrollTo({left:i*step()*P,behavior:reduce?'auto':'smooth'})}
 function upd(){if(!pages)return;var m=t.scrollWidth-t.clientWidth,i=m>0?Math.round(t.scrollLeft/m*(pages-1)):0;cur=i;
  Array.prototype.forEach.call(dt.children,function(b,k){b.classList.toggle('on',k===i);b.setAttribute('aria-selected',k===i)});
  pv.disabled=t.scrollLeft<4;nx.disabled=t.scrollLeft>m-4}
 /* autoplay: advances one page, loops back to the start, pauses while the customer interacts */
 function tick(){if(hold||!vis||d.hidden||pages<2)return;go(cur>=pages-1?0:cur+1)}
 function start(){stop();if(reduce||pages<2)return;timer=setInterval(tick,AUTO)}
 function stop(){if(timer){clearInterval(timer);timer=null}}
 function restart(){start()}
 function pause(){hold++}function resume(){hold=Math.max(0,hold-1);restart()}
 pv.onclick=function(){go(cur-1);restart()};nx.onclick=function(){go(cur>=pages-1?0:cur+1);restart()};
 t.addEventListener('scroll',function(){window.requestAnimationFrame(upd)},{passive:true});
 t.addEventListener('keydown',function(e){if(e.key==='ArrowRight'){e.preventDefault();go(cur+1);restart()}else if(e.key==='ArrowLeft'){e.preventDefault();go(cur-1);restart()}});
 w.addEventListener('mouseenter',function(){hold=1});w.addEventListener('mouseleave',function(){hold=0;restart()});
 w.addEventListener('focusin',function(){hold=1});w.addEventListener('focusout',function(){hold=0;restart()});
 t.addEventListener('touchstart',function(){hold=1;stop()},{passive:true});
 t.addEventListener('touchend',function(){setTimeout(function(){hold=0;restart()},2500)},{passive:true});
 if('IntersectionObserver' in window)new IntersectionObserver(function(en){vis=en[0].isIntersecting},{threshold:.25}).observe(w);
 d.addEventListener('visibilitychange',function(){d.hidden?stop():restart()});
 /* mouse drag (touch uses native swipe) */
 var dn=false,sx=0,sl=0,mv=false;
 t.addEventListener('pointerdown',function(e){if(e.pointerType!=='mouse'||e.button!==0)return;dn=true;mv=false;sx=e.clientX;sl=t.scrollLeft});
 window.addEventListener('pointermove',function(e){if(!dn)return;var dx=e.clientX-sx;if(Math.abs(dx)>8&&!mv){mv=true;t.classList.add('dg')}if(mv)t.scrollLeft=sl-dx});
 window.addEventListener('pointerup',function(){if(!dn)return;dn=false;if(mv){t.classList.remove('dg');go(Math.round(t.scrollLeft/(step()*P)));setTimeout(function(){mv=false},60)}});
 t.addEventListener('click',function(e){if(mv){e.preventDefault();e.stopPropagation();mv=false}},true);
 t.addEventListener('dragstart',function(e){e.preventDefault()});
 var rt;window.addEventListener('resize',function(){clearTimeout(rt);rt=setTimeout(build,150)});build()});

/* auth page: instant tab switching + password toggle */
var a=d.querySelector('[data-auth]');
if(a){var T={login:['Welcome back','Log in to track orders and manage your wishlist.'],register:['Create your account','Just a phone number and a password. Email is optional.']};
 function sw(m,push){a.setAttribute('data-mode',m);$$('[data-pane]',a).forEach(function(p){p.classList.toggle('on',p.getAttribute('data-pane')===m)});
  $$('[data-tab]',a).forEach(function(x){var on=x.getAttribute('data-tab')===m;x.classList.toggle('on',on);x.setAttribute('aria-selected',on)});
  d.getElementById('auth-t').textContent=T[m][0];d.getElementById('auth-s').textContent=T[m][1];
  var er=$$('.auth-er,.fe',a);er.forEach(function(x){x.remove()});$$('.inp.bad',a).forEach(function(x){x.classList.remove('bad')});
  var f=a.querySelector('[data-pane="'+m+'"] input[name=phone]');if(f&&push)f.focus({preventScroll:true});
  try{var u=new URL(location.href);u.searchParams.set('mode',m);history.replaceState(null,'',u)}catch(e){}}
 $$('[data-tab],[data-go]',a).forEach(function(x){x.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();sw(x.getAttribute('data-tab')||x.getAttribute('data-go'),true)},true)})}
d.addEventListener('click',function(e){var b=e.target.closest('[data-pw]');if(!b)return;var i=b.parentNode.querySelector('input');if(!i)return;var s=i.type==='password';i.type=s?'text':'password';b.classList.toggle('on',s);b.setAttribute('aria-label',s?'Hide password':'Show password')});
/* client-side hints (server always re-validates) */
d.addEventListener('submit',function(e){var f=e.target;if(!f.matches||!f.matches('.auth-pane'))return;var ph=f.elements.phone,pw=f.elements.pass,bad=false;
 function mark(el,msg){var w=el.closest('.inp'),l=el.closest('label');w.classList.add('bad');if(!l.querySelector('.fe')){var s=d.createElement('small');s.className='fe';s.setAttribute('role','alert');s.textContent=msg;l.appendChild(s)}bad=true}
 $$('.fe',f).forEach(function(x){x.remove()});$$('.inp.bad',f).forEach(function(x){x.classList.remove('bad')});
 if(!/^\+?[0-9 ()-]{9,17}$/.test(ph.value.trim()))mark(ph,'Enter a valid phone number, e.g. 0712 345 678.');
 if(f.getAttribute('data-pane')==='register'){if(pw.value.length<8)mark(pw,'Password must be at least 8 characters.');var em=f.elements.email;if(em.value.trim()&&!em.checkValidity())mark(em,'Enter a valid email address or leave it blank.')}
 else if(!pw.value)mark(pw,'Enter your password.');
 if(bad)e.preventDefault()});
}catch(err){window.console&&console.error(err)}})();

/* ---- live AJAX search ---- */
(function(){try{var d=document,b=d.body,f=d.querySelector('.sr'),inp=f&&f.querySelector('input[name=q]'),box=d.getElementById('ls');
if(!f||!inp||!box||!window.fetch)return;
var wrap=f.parentNode,sel=f.querySelector('select'),clr=f.querySelector('.sx'),bk=d.createElement('div'),
cache={},rows=[],idx=-1,seq=0,tm,ct,ctl,isOpen=false,KEY='uss_rs',mq=window.matchMedia('(max-width:900px)');
bk.className='ls-bk';b.appendChild(bk);
var ARW='<svg class="i ls-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>',
SRC='<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7.5"/><path d="m21 21-4.35-4.35"/></svg>';
function E(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function rx(s){return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')}
function hl(t,q){var w=q.split(/\s+/).filter(Boolean);if(!w.length)return E(t);var re=new RegExp('('+w.map(rx).join('|')+')','ig');return t.split(re).map(function(p,i){return i%2?'<mark>'+E(p)+'</mark>':E(p)}).join('')}
function cat(){return sel&&sel.offsetParent!==null?sel.value:''}
/* recent searches (this browser only) */
function rd(){try{return JSON.parse(localStorage.getItem(KEY))||[]}catch(e){return[]}}
function wr(a){try{localStorage.setItem(KEY,JSON.stringify(a))}catch(e){}}
function save(q){q=q.trim();if(q.length<2)return;var a=rd().filter(function(x){return x.toLowerCase()!==q.toLowerCase()});a.unshift(q);wr(a.slice(0,5))}
/* templates */
function itemH(p,q,i){var tg=!p.stock?'<span class="ls-tg out">Sold out</span>':p.off?'<span class="ls-tg off">-'+p.off+'%</span>':p.stock<=5?'<span class="ls-tg low">'+p.stock+' left</span>':'';
return '<a class="ls-it ls-nav'+(p.stock?'':' so')+'" role="option" href="'+E(p.url)+'" style="--i:'+i+'"><span class="ls-im"><img src="'+E(p.img)+'" alt="" width="64" height="64"></span><span class="ls-tx"><b class="ls-nm">'+hl(p.name,q)+'</b>'+(p.cat?'<small class="ls-ct">'+E(p.cat)+'</small>':'')+'<span class="ls-pr"><em>'+E(p.price)+'</em>'+(p.old?'<s>'+E(p.old)+'</s>':'')+'</span></span>'+tg+ARW+'</a>'}
function catsH(j,q){return '<div class="ls-cats">'+j.cats.map(function(c){return '<a class="ls-cat ls-nav" role="option" href="'+E(c.url)+'">'+hl(c.name,q)+'<small>'+c.n+'</small></a>'}).join('')+'</div>'}
function panel(j,q){var h='<div class="ls-in">',i=0,ft='';
 if(j.mode==='trending'){var rc=rd();
  if(rc.length)h+='<div class="ls-h" role="presentation"><span>Recent searches</span><button type="button" data-clr>Clear</button></div><div class="ls-cats">'+rc.map(function(r){return '<button type="button" class="ls-cat ls-nav" role="option" data-s="'+E(r)+'">'+E(r)+'</button>'}).join('')+'</div>';
  if(j.items.length)h+='<div class="ls-h" role="presentation"><span>Trending now</span></div>'+j.items.map(function(p){return itemH(p,'',i++)}).join('');
  ft='<a class="ls-all ls-nav" role="option" href="/shop.php">Browse all products'+ARW.replace(' ls-ar','')+'</a>';
 }else if(j.items.length){
  h+='<div class="ls-h" role="presentation"><span>Products</span><span>'+j.total+' found</span></div>'+j.items.map(function(p){return itemH(p,q,i++)}).join('');
  if(j.cats.length)h+='<div class="ls-h" role="presentation"><span>Categories</span></div>'+catsH(j,q);
  ft='<a class="ls-all ls-nav" role="option" href="'+E(j.all)+'">See all <b>'+j.total+'</b> result'+(j.total===1?'':'s')+' for \u201c'+E(q)+'\u201d'+ARW.replace(' ls-ar','')+'</a>';
 }else{
  h+='<div class="ls-em"><span class="ls-ei">'+SRC+'</span><h4>No matches for \u201c'+E(q)+'\u201d</h4><p>Check the spelling or try a more general term.</p></div>';
  if(j.cats.length)h+='<div class="ls-h" role="presentation"><span>Browse categories</span></div>'+catsH(j,'');
  ft='<a class="ls-all ls-nav" role="option" href="/shop.php">Browse all products'+ARW.replace(' ls-ar','')+'</a>';
 }
 return h+'</div>'+ft}
function skel(){var s='<div class="ls-in">';for(var i=0;i<4;i++)s+='<div class="ls-sk"><i class="a"></i><span><i class="b"></i><i class="c"></i><i class="d"></i></span></div>';return s+'</div>'}
function hint(t){return '<div class="ls-in"><p class="ls-hint">'+t+'</p></div>'}
/* open / close / layout */
function size(){var r=f.getBoundingClientRect(),vh=window.visualViewport?visualViewport.height:innerHeight;box.style.maxHeight=Math.max(180,Math.min(vh-r.bottom-(mq.matches?14:24),640))+'px'}
function openBox(){clearTimeout(ct);if(!isOpen){isOpen=true;box.hidden=false;inp.setAttribute('aria-expanded','true');b.classList.add('lso');bk.classList.add('on');void box.offsetWidth;box.classList.add('on')}size()}
function closeBox(){if(!isOpen)return;isOpen=false;box.classList.remove('on');bk.classList.remove('on');b.classList.remove('lso');inp.setAttribute('aria-expanded','false');inp.removeAttribute('aria-activedescendant');if(ctl)ctl.abort();seq++;wrap.classList.remove('ld');ct=setTimeout(function(){if(!isOpen)box.hidden=true},240)}
function show(h){box.innerHTML=h;rows=[].slice.call(box.querySelectorAll('.ls-nav'));rows.forEach(function(r,i){r.id='ls-o'+i;r.setAttribute('aria-selected','false')});idx=-1;inp.removeAttribute('aria-activedescendant');box.scrollTop=0;openBox()}
function act(i,sc){if(idx>-1&&rows[idx]){rows[idx].classList.remove('act');rows[idx].setAttribute('aria-selected','false')}idx=i;
 if(i>-1&&rows[i]){rows[i].classList.add('act');rows[i].setAttribute('aria-selected','true');inp.setAttribute('aria-activedescendant',rows[i].id);if(sc)rows[i].scrollIntoView({block:'nearest'})}else inp.removeAttribute('aria-activedescendant')}
/* fetch + render */
function go(q){q=q.trim();var c=cat(),key=c+'|'+q.toLowerCase();
 if(q.length===1){if(ctl)ctl.abort();seq++;wrap.classList.remove('ld');show(hint('Keep typing to see suggestions\u2026'));return}
 if(cache[key]){if(ctl)ctl.abort();seq++;wrap.classList.remove('ld');show(panel(cache[key],q));return}
 var my=++seq;if(ctl)ctl.abort();ctl=new AbortController();wrap.classList.add('ld');
 if(box.querySelector('.ls-it,.ls-em,.ls-cat,.ls-hint')){var o=box.querySelector('.ls-in');if(o)o.classList.add('busy');openBox()}else show(skel());
 fetch('/search.php?q='+encodeURIComponent(q)+(c?'&cat='+encodeURIComponent(c):''),{signal:ctl.signal,credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'fetch'}})
 .then(function(r){if(!r.ok)throw 0;return r.json()})
 .then(function(j){if(my!==seq)return;if(!j||!j.ok)throw 0;cache[key]=j;wrap.classList.remove('ld');show(panel(j,q))})
 .catch(function(e){if(e&&e.name==='AbortError')return;if(my!==seq)return;wrap.classList.remove('ld');show(hint('Search is unavailable right now. Press Enter to search the shop.'))})}
/* events */
inp.addEventListener('input',function(){var v=inp.value;f.classList.toggle('has',v.length>0);clearTimeout(tm);tm=setTimeout(function(){go(v)},v.trim()?170:0)});
inp.addEventListener('focus',function(){f.classList.toggle('has',inp.value.length>0);go(inp.value)});
inp.addEventListener('click',function(){if(!isOpen)go(inp.value)});
inp.addEventListener('keydown',function(e){var k=e.key;
 if(k==='ArrowDown'||k==='ArrowUp'){e.preventDefault();if(!isOpen){go(inp.value);return}if(!rows.length)return;
  if(k==='ArrowDown')act(idx+1>=rows.length?0:idx+1,1);else act(idx<0?rows.length-1:idx-1,1)}
 else if(k==='Enter'){if(isOpen&&idx>-1&&rows[idx]){e.preventDefault();rows[idx].click()}}
 else if(k==='Escape'){if(isOpen){e.preventDefault();closeBox()}}
 else if(k==='Tab')closeBox()});
if(clr)clr.addEventListener('click',function(){inp.value='';f.classList.remove('has');inp.focus();go('')});
f.addEventListener('submit',function(){var v=inp.value.trim();if(v)save(v);if(sel&&sel.offsetParent===null)sel.disabled=true;closeBox()});
addEventListener('pageshow',function(){if(sel)sel.disabled=false});
box.addEventListener('mousemove',function(e){var r=e.target.closest('.ls-nav');if(r){var i=rows.indexOf(r);if(i!==idx)act(i)}});
box.addEventListener('mouseleave',function(){act(-1)});
box.addEventListener('click',function(e){var t=e.target.closest('[data-clr],[data-s],.ls-it,.ls-all,.ls-cat');if(!t)return;
 if(t.hasAttribute('data-clr')){wr([]);go(inp.value);inp.focus();return}
 if(t.hasAttribute('data-s')){inp.value=t.getAttribute('data-s');f.classList.add('has');inp.focus();go(inp.value);return}
 if(inp.value.trim())save(inp.value);closeBox()});
box.addEventListener('error',function(e){var t=e.target;if(t.tagName==='IMG'&&!t.dataset.f){t.dataset.f=1;t.src='/assets/img/placeholder.svg'}},true);
d.addEventListener('pointerdown',function(e){if(isOpen&&!wrap.contains(e.target))closeBox()});
d.addEventListener('focusin',function(e){if(isOpen&&!wrap.contains(e.target))closeBox()});
d.addEventListener('keydown',function(e){if(e.key==='Escape'&&isOpen)closeBox();
 else if(e.key==='/'&&!e.ctrlKey&&!e.metaKey&&!e.altKey&&!mq.matches){var a=d.activeElement;if(a&&(/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)||a.isContentEditable))return;e.preventDefault();inp.focus()}});
addEventListener('resize',function(){if(isOpen)size()});addEventListener('scroll',function(){if(isOpen)size()},{passive:true});
if(window.visualViewport){visualViewport.addEventListener('resize',function(){if(isOpen)size()})}
}catch(err){window.console&&console.error(err)}})();

/* ===================== v9: product variations (product page) ===================== */
(function(){try{var d=document,el=d.getElementById('vdata'),root=d.getElementById('vr');if(!el||!root)return;
var D=JSON.parse(el.textContent),A=D.attrs,V=D.vars,form=d.querySelector('form.qf'),pp=d.getElementById('pprice'),ps=d.getElementById('pstk'),sk=d.getElementById('psku'),big=d.getElementById('big'),sel={},UN=9999,
 defP=pp?pp.innerHTML:'',defS=ps?ps.querySelector('span').textContent:'',vid=form&&form.elements.vid;
function $$(s,r){return Array.prototype.slice.call((r||d).querySelectorAll(s))}
function kes(n){return 'KES '+Math.round(n).toLocaleString('en-US')}
function eff(v){return v.sale>0&&v.sale<v.price?v.sale:v.price}
function st(v){return v.stock===null?UN:v.stock}
function fits(v,skip){for(var a in sel){if(+a===skip)continue;if(v.vals.indexOf(sel[a])<0)return false}return true}
function apply(m){
 if(vid)vid.value=m?m.id:'';
 if(pp){if(m){var e=eff(m);pp.classList.toggle('on-offer',e<m.price);pp.innerHTML=kes(e)+(e<m.price?' <s>'+kes(m.price)+'</s><em class="sv">Save '+kes(m.price-e)+'</em>':'')}else{pp.classList.remove('on-offer');pp.innerHTML=defP}}
 if(ps){var n=m?st(m):null,t=ps.querySelector('span');if(m){t.textContent=n>=UN?'In stock':(n>0?'In stock ('+n+' available)':'Out of stock');ps.className='stk '+(n>0?'ok':'no')}else{t.textContent=defS;ps.className='stk ok'}}
 if(sk){if(m&&m.sku){sk.textContent='SKU: '+m.sku;sk.hidden=false}else sk.hidden=true}
 if(m&&m.img&&big){var u='/uploads/'+m.img;big.src=u;$$('.th img').forEach(function(t){t.classList.toggle('on',t.getAttribute('src')===u)})}
 if(form){var q=form.elements.qty,b=form.querySelector('button[type=submit]'),mx=m?st(m):UN;if(D.max>0)mx=Math.min(mx,D.max);
  if(q&&m){q.max=mx;q.setAttribute('data-max',mx);if(+q.value>mx)q.value=Math.max(1,mx)}if(b)b.disabled=!!(m&&st(m)<1)}}
function refresh(){A.forEach(function(a){var g=root.querySelector('.vr-g[data-attr="'+a.id+'"]');
  $$('.vr-b',g).forEach(function(b){var v0=+b.getAttribute('data-val'),ex=false,ins=false;
   V.forEach(function(v){if(v.vals.indexOf(v0)>-1&&fits(v,a.id)){ex=true;if(st(v)>0)ins=true}});
   b.disabled=!ex;b.classList.toggle('so',ex&&!ins);b.classList.toggle('on',sel[a.id]===v0);b.setAttribute('aria-checked',sel[a.id]===v0?'true':'false')});
  var cur=a.vals.filter(function(x){return x.id===sel[a.id]})[0];g.querySelector('.vr-sel').textContent=cur?cur.v:'';
  if(cur){g.setAttribute('data-done','1');g.classList.remove('need')}else g.removeAttribute('data-done')});
 var full=A.every(function(a){return sel[a.id]}),m=null;
 if(full)V.forEach(function(v){if(v.vals.length===A.length&&fits(v,0))m=v});
 apply(m)}
root.addEventListener('click',function(e){var b=e.target.closest('.vr-b');if(!b||b.disabled)return;var g=b.closest('.vr-g'),a=+g.getAttribute('data-attr'),v0=+b.getAttribute('data-val');
 if(sel[a]===v0)delete sel[a];else sel[a]=v0;
 A.forEach(function(o){if(o.id===a||!sel[o.id])return;if(!V.some(function(v){return v.vals.indexOf(sel[o.id])>-1&&fits(v,o.id)}))delete sel[o.id]});refresh()});
A.forEach(function(a){if(a.vals.length===1)sel[a.id]=a.vals[0].id});refresh();
}catch(err){window.console&&console.error(err)}})();

/* ===================== v10: shop page - live filters, AJAX search + autocomplete ===================== */
(function(){try{var d=document,b=d.body,f=d.getElementById('shf'),res=d.getElementById('shr');
if(!f||!res||!window.fetch||!window.FormData)return;
function $(s,r){return(r||d).querySelector(s)}function $$(s,r){return Array.prototype.slice.call((r||d).querySelectorAll(s))}
var q=f.elements.q,sf=$('.shf-s',f),clr=$('.shf-x',f),ac=d.getElementById('shAc'),tg=d.getElementById('shTg'),bd=d.getElementById('shBd'),
 act=d.getElementById('shAct'),ttl=d.getElementById('shT'),cnt=d.getElementById('shC'),pn=d.getElementById('shPn'),
 mq=window.matchMedia('(max-width:900px)'),reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion:reduce)').matches,
 seq=0,ctl=null,skT=null,loadT=null,acSeq=0,acCtl=null,acT=null,acRows=[],acIdx=-1,acOpen=false,acCache={},page=1;
var CLOSE='<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
f.classList.add('shf-js');
var bk=d.createElement('div');bk.className='shf-bk';b.appendChild(bk);
function E(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function rx(s){return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')}
function hl(t,v){var w=v.split(/\s+/).filter(Boolean);if(!w.length)return E(t);var re=new RegExp('('+w.map(rx).join('|')+')','ig');return t.split(re).map(function(p,i){return i%2?'<mark>'+E(p)+'</mark>':E(p)}).join('')}
function val(n){var e=f.elements[n];if(!e)return'';if(e.length!==undefined&&!e.tagName){for(var i=0;i<e.length;i++)if(e[i].checked)return e[i].value;return''}
 if(e.type==='checkbox')return e.checked?e.value:'';return e.value}
function qstr(){var o=[];['q','cat','flag','min','max','stock','sort'].forEach(function(n){var v=val(n);v=String(v).replace(/^\s+|\s+$/g,'');if(n==='sort'&&v==='new')v='';if(v!=='')o.push(encodeURIComponent(n)+'='+encodeURIComponent(v))});return o.join('&')}
/* ---------- filter state UI ---------- */
function panelCount(){var c=0;if(val('flag'))c++;if(val('min')||val('max'))c++;if(val('stock'))c++;return c}
function pills(){var h=[],s=q.value.trim(),fl=f.elements.flag,min=val('min'),max=val('max');
 function p(k,t){h.push('<button type="button" class="shf-ap" data-clr="'+k+'" aria-label="Remove filter: '+E(t)+'"><span>'+E(t)+'</span>'+CLOSE+'</button>')}
 if(s)p('q','\u201c'+s+'\u201d');
 if(val('flag')){var lb=$('input[name=flag]:checked',f).parentNode.textContent.trim();p('flag',lb)}
 if(min||max)p('price',min&&max?'KES '+min+' - '+max:(min?'From KES '+min:'Up to KES '+max));
 if(val('stock'))p('stock','In stock');
 if(val('cat')){var c=$('input[name=cat]:checked',f),t=c&&c.nextSibling?c.nextSibling.firstChild.textContent:'';p('cat',t)}
 if(h.length>1)h.push('<button type="button" class="shf-ca" data-shop-reset>Clear all</button>');
 act.innerHTML=h.join('');act.hidden=!h.length}
function badge(){var n=panelCount();bd.textContent=n;bd.hidden=!n}
function syncSearch(){var has=q.value.length>0;sf.classList.toggle('has',has)}
/* ---------- results loading ---------- */
function skeleton(){var s='<div class="grid shr-grid">';for(var i=0;i<8;i++)s+='<div class="sk-card" aria-hidden="true"><i class="a"></i><i class="b"></i><i class="c"></i><i class="d"></i></div>';return s+'</div>'}
function busy(on){res.classList.toggle('is-ld',on);res.setAttribute('aria-busy',on?'true':'false');sf.classList.toggle('ld',on)}
function load(pg,keepScroll){var my=++seq,qs=qstr(),url='/shop.php?'+qs+(qs?'&':'')+'ajax=1'+(pg>1?'&page='+pg:'');
 if(ctl)ctl.abort();ctl=window.AbortController?new AbortController():null;clearTimeout(skT);busy(true);
 skT=setTimeout(function(){if(my===seq)res.innerHTML=skeleton()},220);
 fetch(url,{credentials:'same-origin',signal:ctl?ctl.signal:undefined,headers:{Accept:'application/json','X-Requested-With':'fetch'}})
 .then(function(r){if(!r.ok)throw 0;return r.json()})
 .then(function(j){if(my!==seq)return;if(!j||!j.ok)throw 0;clearTimeout(skT);busy(false);page=j.page||1;
  res.innerHTML=j.html;var g=$('.shr-grid',res);if(g&&!reduce){g.classList.add('fresh')}
  if(ttl)ttl.textContent=j.title;if(cnt)cnt.textContent=j.count;
  try{d.title=j.title+' | '+(d.title.split(' | ')[1]||'Urban Source Suppliers')}catch(e){}
  try{var u='/shop.php'+(j.qs?'?'+j.qs:'')+(j.page>1?(j.qs?'&':'?')+'page='+j.page:'');history.replaceState(null,'',u)}catch(e){}
  pills();badge();
  if(!keepScroll){var r=res.getBoundingClientRect();if(r.top<0||r.top>window.innerHeight*.6){var y=window.pageYOffset+r.top-(mq.matches?130:150);window.scrollTo({top:Math.max(0,y),behavior:reduce?'auto':'smooth'})}}})
 .catch(function(e){if(e&&e.name==='AbortError')return;if(my!==seq)return;clearTimeout(skT);busy(false);
  res.innerHTML='<div class="shr-err"><p>We could not load the products. Please check your connection.</p><button type="button" class="btn sm" data-retry>Try again</button></div>'})}
function reload(){load(1,true)}
/* ---------- panel / bottom sheet ---------- */
function setPanel(o){f.classList.toggle('open',o);tg.setAttribute('aria-expanded',o?'true':'false');
 if(mq.matches){bk.classList.toggle('on',o);b.classList.toggle('shf-lock',o);if(o){var x=$('.shf-pc',f);x&&setTimeout(function(){x.focus({preventScroll:true})},60)}else{b.classList.remove('shf-lock');bk.classList.remove('on')}}}
tg.addEventListener('click',function(){setPanel(!f.classList.contains('open'))});
$('.shf-pc',f).addEventListener('click',function(){setPanel(false);tg.focus()});
bk.addEventListener('click',function(){setPanel(false)});
d.addEventListener('keydown',function(e){if(e.key==='Escape'&&f.classList.contains('open')&&mq.matches)setPanel(false)});
function onMq(){if(!mq.matches){bk.classList.remove('on');b.classList.remove('shf-lock')}else if(f.classList.contains('open')){bk.classList.add('on');b.classList.add('shf-lock')}}
mq.addEventListener?mq.addEventListener('change',onMq):mq.addListener(onMq);
if(!mq.matches&&panelCount()>0)f.classList.add('open'),tg.setAttribute('aria-expanded','true');
/* ---------- reset helpers ---------- */
function resetAll(){q.value='';f.elements.sort.value='new';var c=$('input[name=cat][value=""]',f);if(c)c.checked=true;var fl=$('input[name=flag][value=""]',f);if(fl)fl.checked=true;f.elements.min.value='';f.elements.max.value='';f.elements.stock.checked=false;syncSearch();closeAc()}
function clearOne(k){if(k==='q'){q.value='';syncSearch();closeAc()}else if(k==='flag'){$('input[name=flag][value=""]',f).checked=true}else if(k==='price'){f.elements.min.value='';f.elements.max.value=''}else if(k==='stock'){f.elements.stock.checked=false}else if(k==='cat'){$('input[name=cat][value=""]',f).checked=true}}
d.addEventListener('click',function(e){var r=e.target.closest&&e.target.closest('[data-shop-reset]');if(!r||!d.getElementById('shf'))return;e.preventDefault();resetAll();reload();pills();badge()});
act.addEventListener('click',function(e){var p=e.target.closest('[data-clr]');if(!p)return;clearOne(p.getAttribute('data-clr'));reload()});
res.addEventListener('click',function(e){var rt=e.target.closest('[data-retry]');if(rt){reload();return}
 var a=e.target.closest('a[data-pg]');if(!a||e.metaKey||e.ctrlKey||e.shiftKey||e.button)return;e.preventDefault();load(+a.getAttribute('data-pg')||1,false)});
/* ---------- live filter events ---------- */
f.addEventListener('submit',function(e){e.preventDefault();closeAc();clearTimeout(loadT);reload();if(mq.matches)setPanel(false)});
f.addEventListener('change',function(e){var t=e.target;if(t===q)return;clearTimeout(loadT);if(t.type==='number')loadT=setTimeout(reload,350);else reload();badge()});
f.addEventListener('input',function(e){var t=e.target;if(t.type==='number'){clearTimeout(loadT);loadT=setTimeout(reload,500);badge()}});
/* ---------- search box: live results + autocomplete ---------- */
q.addEventListener('input',function(){syncSearch();clearTimeout(loadT);loadT=setTimeout(reload,320);var v=q.value.trim();clearTimeout(acT);
 if(v.length<2){closeAc();return}acT=setTimeout(function(){suggest(v)},180)});
clr.addEventListener('click',function(){q.value='';syncSearch();closeAc();clearTimeout(loadT);reload();q.focus()});
q.addEventListener('focus',function(){var v=q.value.trim();if(v.length>=2&&acCache[key(v)])renderAc(acCache[key(v)],v)});
function key(v){return val('cat')+'|'+v.toLowerCase()}
function openAc(){if(acOpen)return;acOpen=true;ac.hidden=false;q.setAttribute('aria-expanded','true')}
function closeAc(){acSeq++;if(acCtl)acCtl.abort();clearTimeout(acT);acOpen=false;ac.hidden=true;ac.innerHTML='';acRows=[];acIdx=-1;q.setAttribute('aria-expanded','false');q.removeAttribute('aria-activedescendant')}
function setAct(i){if(acIdx>-1&&acRows[acIdx])acRows[acIdx].classList.remove('act');acIdx=i;
 if(i>-1&&acRows[i]){acRows[i].classList.add('act');q.setAttribute('aria-activedescendant',acRows[i].id);acRows[i].scrollIntoView({block:'nearest'})}else q.removeAttribute('aria-activedescendant')}
function renderAc(j,v){var h='';
 if(j.items.length){h+='<div class="shf-ah" role="presentation">Suggestions</div>'+j.items.map(function(p){
  return '<a class="shf-ai'+(p.stock?'':' so')+'" role="option" href="'+E(p.url)+'"><img src="'+E(p.img)+'" alt="" width="46" height="46"><span><b>'+hl(p.name,v)+'</b><small><em>'+E(p.price)+'</em>'+(p.old?'<s>'+E(p.old)+'</s>':'')+(p.stock?'':' &middot; Sold out')+'</small></span></a>'}).join('')+
  '<button type="button" class="shf-all" role="option" data-all>Show all '+j.total+' result'+(j.total===1?'':'s')+' for \u201c'+E(v)+'\u201d</button>'}
 else h='<div class="shf-am"><b>No suggestions for \u201c'+E(v)+'\u201d</b>Try a different word or check the spelling.</div>';
 ac.innerHTML=h;acRows=$$('.shf-ai,.shf-all',ac);acRows.forEach(function(r,i){r.id='shao'+i});acIdx=-1;openAc()}
function suggest(v){var k=key(v);if(acCache[k]){renderAc(acCache[k],v);return}
 var my=++acSeq;if(acCtl)acCtl.abort();acCtl=window.AbortController?new AbortController():null;
 fetch('/search.php?q='+encodeURIComponent(v)+(val('cat')?'&cat='+encodeURIComponent(val('cat')):''),{credentials:'same-origin',signal:acCtl?acCtl.signal:undefined,headers:{Accept:'application/json','X-Requested-With':'fetch'}})
 .then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){if(my!==acSeq||!j||!j.ok)return;acCache[k]=j;if(q.value.trim()===v)renderAc(j,v)}).catch(function(){})}
q.addEventListener('keydown',function(e){var k=e.key;
 if((k==='ArrowDown'||k==='ArrowUp')&&acOpen&&acRows.length){e.preventDefault();if(k==='ArrowDown')setAct(acIdx+1>=acRows.length?0:acIdx+1);else setAct(acIdx<=0?acRows.length-1:acIdx-1)}
 else if(k==='Enter'){if(acOpen&&acIdx>-1&&acRows[acIdx]){var r=acRows[acIdx];if(r.hasAttribute('data-all')){e.preventDefault();closeAc();reload()}else{e.preventDefault();location.href=r.getAttribute('href')}}}
 else if(k==='Escape'&&acOpen){e.preventDefault();closeAc()}else if(k==='Tab')closeAc()});
ac.addEventListener('mousemove',function(e){var r=e.target.closest('.shf-ai,.shf-all');if(r){var i=acRows.indexOf(r);if(i!==acIdx)setAct(i)}});
ac.addEventListener('mousedown',function(e){e.preventDefault()}); /* keep focus in the input */
ac.addEventListener('click',function(e){if(e.target.closest('[data-all]')){closeAc();clearTimeout(loadT);reload()}});
ac.addEventListener('error',function(e){var t=e.target;if(t.tagName==='IMG'&&!t.getAttribute('data-f')){t.setAttribute('data-f','1');t.src='/assets/img/placeholder.svg'}},true);
d.addEventListener('pointerdown',function(e){if(acOpen&&!sf.contains(e.target))closeAc()});
/* initial state */
syncSearch();pills();badge();
var on=$('.shf-chip input:checked',f);if(on&&mq.matches&&on.value){var l=on.parentNode,c=l.parentNode;c.scrollLeft=Math.max(0,l.offsetLeft-16)}
window.addEventListener('pageshow',function(e){if(e.persisted){syncSearch();pills();badge()}});
}catch(err){window.console&&console.error(err)}})();
