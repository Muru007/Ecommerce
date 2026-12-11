(function(){'use strict';
var $=function(s,r){return(r||document).querySelector(s)},$$=function(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s))};
var csrf=($('meta[name=csrf]')||{}).content||'';
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function kes(n){return 'KES '+Math.round(n).toLocaleString('en-US')}
function num(n){return Math.round(n).toLocaleString('en-US')}
function short(n){n=Math.abs(n);return n>=1e6?(n/1e6).toFixed(1).replace(/\.0$/,'')+'M':n>=1e3?(n/1e3).toFixed(1).replace(/\.0$/,'')+'k':String(Math.round(n))}

/* toasts */
function toast(m,t){var w=$('#toasts');if(!w)return;var e=document.createElement('div');e.className='toast'+(t==='er'?' er':'');e.textContent=m;w.appendChild(e);setTimeout(function(){e.classList.add('out');setTimeout(function(){e.remove()},350)},3800)}
var af=$('#af');if(af)toast(af.dataset.m,af.dataset.t);

/* sidebar */
var side=$('#side'),scrim=$('#scrim'),burger=$('#burger');
function nav(open){side.classList.toggle('open',open);document.body.classList.toggle('nav-open',open);burger.setAttribute('aria-expanded',open);if(open){scrim.hidden=false;requestAnimationFrame(function(){scrim.classList.add('on')});var a=$('a',side);a&&a.focus()}else{scrim.classList.remove('on');setTimeout(function(){if(!side.classList.contains('open'))scrim.hidden=true},300);}}
if(burger){burger.addEventListener('click',function(){nav(!side.classList.contains('open'))});scrim.addEventListener('click',function(){nav(false)});$$('[data-nav-close]').forEach(function(b){b.addEventListener('click',function(){nav(false)})});
 document.addEventListener('keydown',function(e){if(e.key==='Escape'&&side.classList.contains('open')){nav(false);burger.focus()}});
 $$('a',side).forEach(function(a){a.addEventListener('click',function(){if(innerWidth<1024)nav(false)})});
 var sx=null;side.addEventListener('touchstart',function(e){sx=e.touches[0].clientX},{passive:true});side.addEventListener('touchend',function(e){if(sx!==null&&e.changedTouches[0].clientX-sx<-60)nav(false);sx=null});
 matchMedia('(min-width:1024px)').addEventListener('change',function(m){if(m.matches)nav(false)});}

/* confirm dialog */
var dlg=$('#cfm');
function confirmBox(msg,ok){if(!dlg||!dlg.showModal){ok(confirm(msg));return}
 $('#cfm-m').textContent=msg;dlg.returnValue='';dlg.showModal();dlg.addEventListener('close',function h(){dlg.removeEventListener('close',h);ok(dlg.returnValue==='yes')})}
document.addEventListener('click',function(e){var b=e.target.closest('[data-confirm]');if(!b||b.dataset.ok)return;e.preventDefault();
 confirmBox(b.dataset.confirm,function(y){if(!y)return;b.dataset.ok='1';if(b.form&&b.form.requestSubmit&&b.name){var f=b.form;var hid=document.createElement('input');hid.type='hidden';hid.name=b.name;hid.value=b.value;f.appendChild(hid);f.submit()}else b.click()})});

/* auto-submit filters */
$$('[data-auto]').forEach(function(el){el.addEventListener('change',function(){el.form.submit()})});

/* bulk selection */
var bf=$('#bulkf');
if(bf){var bar=$('#bulkbar'),cnt=$('#bulkn'),rows=function(){return $$('[data-row]',bf)};
 function sync(){var n=rows().filter(function(c){return c.checked}).length;cnt.textContent=n;bar.hidden=!n;var all=$('[data-all]',bf);if(all){all.checked=n&&n===rows().length;all.indeterminate=n>0&&n<rows().length}}
 bf.addEventListener('change',function(e){if(e.target.matches('[data-all]'))rows().forEach(function(c){c.checked=e.target.checked});if(e.target.matches('[data-all],[data-row]'))sync()});
 bf.addEventListener('submit',function(e){var s=e.submitter;if(s&&s.name==='del')return;var sel=$('[name=bulk]',bf);if(!sel||s&&s.name&&s.name!=='')return;
  if(!sel.value){e.preventDefault();toast('Choose a bulk action first.','er');return}
  if(sel.value==='delete'&&!bf.dataset.ok){e.preventDefault();var n=rows().filter(function(c){return c.checked}).length;confirmBox('Delete '+n+' selected product(s)? This cannot be undone.',function(y){if(y){bf.dataset.ok='1';bf.submit()}})}});}

/* inline AJAX (stock + visibility) */
function post(data){var fd=new FormData();fd.append('t',csrf);for(var k in data)fd.append(k,data[k]);return fetch(location.href,{method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'fetch'}}).then(function(r){return r.json()})}
document.addEventListener('change',function(e){var t=e.target;
 if(t.matches('[data-stock]')){var tr=t.closest('tr');t.disabled=true;post({act:'stock',id:t.dataset.stock,stock:t.value}).then(function(j){t.disabled=false;if(j.ok){t.value=j.stock;$('.stk-b',tr).innerHTML=j.badge;toast(j.msg)}else toast(j.msg||'Failed','er')}).catch(function(){t.disabled=false;toast('Network error','er')})}
 if(t.matches('[data-toggle]')){t.disabled=true;post({act:'toggle',id:t.dataset.toggle}).then(function(j){t.disabled=false;if(j.ok){t.checked=!!j.active;toast(j.msg)}else{t.checked=!t.checked;toast(j.msg||'Failed','er')}}).catch(function(){t.disabled=false;t.checked=!t.checked;toast('Network error','er')})}});

/* product form: sale price hint + image compression & previews */
var fp=$('#f-price'),fs=$('#f-sale'),fo=$('#f-off');
if(fp&&fs){var calc=function(){var p=+fp.value,s=+fs.value;fs.setCustomValidity('');fo.textContent='';if(fs.value!==''&&s>0&&p>0){if(s<p)fo.textContent='On offer: '+Math.round(100-s/p*100)+'% off — customers pay '+kes(s)+' (was '+kes(p)+')';else{fo.textContent='Sale price must be lower than the regular price';fs.setCustomValidity('Sale price must be lower than the regular price')}}};fp.addEventListener('input',calc);fs.addEventListener('input',calc);calc()}
function shrink(f){return new Promise(function(res){if(!/^image\/(jpeg|png|webp)$/.test(f.type)||!window.createImageBitmap||!window.DataTransfer){res(f);return}
 createImageBitmap(f,{imageOrientation:'from-image'}).then(function(b){var M=1400,k=Math.min(1,M/Math.max(b.width,b.height)),w=Math.round(b.width*k),h=Math.round(b.height*k),c=document.createElement('canvas');c.width=w;c.height=h;var x=c.getContext('2d');x.drawImage(b,0,0,w,h);if(b.close)b.close();
  c.toBlob(function(bl){if(!bl||bl.type!=='image/webp'||bl.size>=f.size){res(f);return}res(new File([bl],f.name.replace(/\.[^.]+$/,'')+'.webp',{type:'image/webp'}))},'image/webp',.82)}).catch(function(){res(f)})})}
var drop=$('#drop');
if(drop){var inp=$('input',drop),prev=$('#prev'),lbl=$('b',drop),idle='Drop images here or click to browse';
 inp.addEventListener('change',function(){prev.innerHTML='';var fl=Array.prototype.slice.call(inp.files);if(!fl.length){lbl.textContent=idle;return}lbl.textContent='Optimising '+fl.length+' image(s)…';inp.disabled=false;
  Promise.all(fl.map(shrink)).then(function(out){try{var dt=new DataTransfer();out.forEach(function(f){dt.items.add(f)});inp.files=dt.files}catch(e){out=fl}
   out.forEach(function(f){var fg=document.createElement('figure'),im=document.createElement('img');im.alt='';im.src=URL.createObjectURL(f);fg.appendChild(im);var em=document.createElement('em');em.textContent='New';fg.appendChild(em);prev.appendChild(fg)});
   var before=fl.reduce(function(a,f){return a+f.size},0),after=out.reduce(function(a,f){return a+f.size},0);
   lbl.textContent=out.length+' image(s) ready · '+(after/1048576).toFixed(2)+' MB'+(after<before?' (from '+(before/1048576).toFixed(2)+' MB)':'')})});
 ['dragenter','dragover'].forEach(function(n){drop.addEventListener(n,function(){drop.classList.add('over')})});['dragleave','drop'].forEach(function(n){drop.addEventListener(n,function(){drop.classList.remove('over')})});}

/* order detail shortcuts */
var os=$('#ostat');
if(os){var adv=$('[data-advance]',os);if(adv)adv.addEventListener('click',function(){os.status.value=adv.dataset.advance;os.submit()});
 var mp=$('[data-markpaid]',os);if(mp)mp.addEventListener('click',function(){os.pay_status.value='paid';os.submit()})}
$$('[data-print]').forEach(function(b){b.addEventListener('click',function(){print()})});

/* ================= slim progress bar while navigating ================= */
(function(){var np=document.createElement('div');np.id='np';np.setAttribute('aria-hidden','true');np.innerHTML='<i></i><span>Still loading&hellip;</span>';document.body.appendChild(np);
var t1,t2;function off(){clearTimeout(t1);clearTimeout(t2);np.className=''}
function on(){off();void np.offsetWidth;np.className='on';t1=setTimeout(function(){np.className='on slow'},2500);t2=setTimeout(off,15000)}
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href]');if(!a||e.button||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||a.target||a.hasAttribute('download')||a.origin!==location.origin||!/^https?:/.test(a.protocol)||(a.pathname===location.pathname&&a.search===location.search))return;setTimeout(function(){if(!e.defaultPrevented)on()},0)});
document.addEventListener('submit',function(e){var f=e.target;if(f.target==='_blank')return;setTimeout(function(){if(!e.defaultPrevented)on()},0)});
window.addEventListener('pageshow',off)})();
/* ================= branding: colour pickers, live preview, image preview ================= */
(function(){var f=$('#brandf');if(!f)return;
var cp=$('#cp'),cph=$('#cph'),cs=$('#cs'),csh=$('#csh'),pv=$('#bpv'),note=$('#bpvc');
function hex(v){v=String(v||'').trim().replace(/^#?/,'#');if(/^#[0-9a-f]{3}$/i.test(v))v='#'+v[1]+v[1]+v[2]+v[2]+v[3]+v[3];return /^#[0-9a-f]{6}$/i.test(v)?v.toUpperCase():null}
function lum(h){var c=[1,3,5].map(function(i){var x=parseInt(h.substr(i,2),16)/255;return x<=.03928?x/12.92:Math.pow((x+.055)/1.055,2.4)});return .2126*c[0]+.7152*c[1]+.0722*c[2]}
function cr(a,b){var x=lum(a),y=lum(b);if(x<y){var t=x;x=y;y=t}return(x+.05)/(y+.05)}
function upd(){var g=hex(cph.value),k=hex(csh.value);if(!g||!k){note.textContent='Enter colours like #D4AF37.';note.className='hint';return}
 pv.style.setProperty('--pv-g',g);pv.style.setProperty('--pv-k',k);pv.style.setProperty('--pv-on',cr(g,'#111111')>=cr(g,'#FFFFFF')?'#111':'#fff');pv.style.setProperty('--pv-kon',cr(k,'#111111')>=cr(k,'#FFFFFF')?'#111':'#fff');note.textContent='';note.className='hint'}
function link(pk,tx){pk.addEventListener('input',function(){tx.value=pk.value.toUpperCase();upd()});tx.addEventListener('input',function(){var h=hex(tx.value);if(h)pk.value=h.toLowerCase();upd()})}
link(cp,cph);link(cs,csh);upd();
$$('input[data-prevfor]',f).forEach(function(i){i.addEventListener('change',function(){var im=$('img',i.closest('.br-tile'));if(!im)return;var fl=i.files&&i.files[0];if(fl&&fl.type.indexOf('image/')===0){im.src=URL.createObjectURL(fl)}else im.src=im.getAttribute('data-prev')})});
var rs=$('input[name=reset_colors]',f);if(rs)rs.addEventListener('change',function(){if(rs.checked){cph.value='#D4AF37';csh.value='#0B0B0B';cp.value='#d4af37';cs.value='#0b0b0b';upd()}});
})();
/* ================= product wizard: types, attributes, variations, gallery ================= */
(function(){var form=$('#pform'),initEl=$('#pv-init');if(!form||!initEl)return;
var S=JSON.parse(initEl.textContent),F=form.elements,st=S.state,UN=S.unlim,N=6,cur=1,dirty=false,dp=null,visited={},pop=null;
var steps=$$('.wz-s',form),tabs=$$('.wz-t',form),alertBox=$('#wz-alert'),bBack=$('#wz-back'),bNext=$('#wz-next'),bPub=$('#wz-pub');
var TR='<svg class="ai" viewBox="0 0 24 24"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/></svg>';
var IMG='<svg class="ai" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>';
function on(v){return v.on}
/* ---------- server calls ---------- */
function api(data,files,retry){var fd=new FormData();fd.append('t',csrf);for(var k in data)fd.append(k,data[k]);if(files)files.forEach(function(f){fd.append('images[]',f,f.name)});
 return fetch(location.href.split('#')[0],{method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'fetch'}}).then(function(r){return r.text().then(function(t){var j;try{j=JSON.parse(t)}catch(e){j={ok:false,msg:'The server sent an unexpected reply. Please try again.'}}
  if(j.t)csrf=j.t;if(j.retry&&!retry)return api(data,files,true);return j})},function(){return{ok:false,msg:'Network error - check your connection and try again.'}})}
function ensure(){if(S.id)return Promise.resolve(S.id);if(dp)return dp;
 dp=api({act:'pv_draft',name:F.name.value,type:S.type}).then(function(j){dp=null;if(!j.ok){toast(j.msg||'Could not start the product.','er');return Promise.reject()}
  S.id=j.id;F.id.value=j.id;try{history.replaceState(null,'','?p=products&edit='+j.id+location.hash)}catch(e){}return j.id},function(e){dp=null;return Promise.reject()});return dp}
function call(act,data,files,quiet){return ensure().then(function(id){data=data||{};data.act=act;data.pid=id;return api(data,files)}).then(function(j){
  if(j.attrs)setState(j,quiet&&j.ok);if(!j.ok&&j.msg)toast(j.msg,'er');else if(j.msg)toast(j.msg);return j},function(){return{ok:false}})}
function setState(j,quiet){st=j;if(!quiet){renderAttrs();renderVars()}renderGal();renderGen();renderSum()}
/* ---------- attributes ---------- */
function renderAttrs(){var box=$('#pv-attrs');
 if(!st.attrs.length){box.innerHTML='<p class="pv-empty">No attributes yet. Add one below &ndash; for example <b>Size</b> with the values <b>S, M, L</b>.</p>';return}
 box.innerHTML=st.attrs.map(function(a){var sw=/colou?r|shade|finish/i.test(a.name)||a.vals.some(function(x){return x.sw});
  return '<article class="pv-a" data-aid="'+a.id+'"><header><input class="pv-an" value="'+esc(a.name)+'" maxlength="80" aria-label="Attribute name">'
  +'<label class="pv-fv only-var" title="Customers choose this option on the product page"><span class="sw"><input type="checkbox" class="pv-fvc"'+(a.fv?' checked':'')+'><i></i></span><small>Used for variations</small></label>'
  +'<button type="button" class="icon-b danger" data-adel aria-label="Remove attribute '+esc(a.name)+'">'+TR+'</button></header><div class="pv-vals">'
  +a.vals.map(function(x){return '<span class="pv-chip" data-vid="'+x.id+'">'+(sw?'<input type="color" class="pv-sw" data-has="'+(x.sw?1:0)+'" value="'+(x.sw||'#cccccc')+'" title="Colour swatch (double-click to clear)" aria-label="Swatch for '+esc(x.v)+'">':'')+'<input class="pv-cv" value="'+esc(x.v)+'" maxlength="100" size="'+Math.max(3,x.v.length)+'" aria-label="Value"><button type="button" data-vdel aria-label="Remove value '+esc(x.v)+'">&times;</button></span>'}).join('')
  +'<span class="pv-addv"><input class="pv-newv" placeholder="Add value + Enter" maxlength="100" aria-label="New value"><button type="button" class="btn btn-g btn-sm" data-vadd>Add</button></span></div></article>'}).join('')}
var AB=$('#pv-attrs');
function aidOf(t){return t.closest('.pv-a').getAttribute('data-aid')}
function vidOf(t){return t.closest('.pv-chip').getAttribute('data-vid')}
AB.addEventListener('change',function(e){var t=e.target;
 if(t.matches('.pv-an')){var v=t.value.trim();if(!v){toast('Attribute name cannot be empty.','er');renderAttrs();return}call('pv_attr_upd',{aid:aidOf(t),name:v})}
 else if(t.matches('.pv-fvc')){var o=t.checked,go=function(){call('pv_attr_upd',{aid:aidOf(t),fv:o?1:0})};if(st.vars.length)confirmBox('Changing which attributes create variations resets your '+st.vars.length+' existing variation(s). Continue?',function(y){if(y)go();else t.checked=!o});else go()}
 else if(t.matches('.pv-cv')){var v2=t.value.trim();if(!v2){toast('A value cannot be empty.','er');renderAttrs();return}call('pv_val_upd',{vid:vidOf(t),value:v2})}
 else if(t.matches('.pv-sw')){t.setAttribute('data-has','1');call('pv_val_upd',{vid:vidOf(t),swatch:t.value})}});
AB.addEventListener('dblclick',function(e){if(e.target.matches('.pv-sw'))call('pv_val_upd',{vid:vidOf(e.target),swatch:''})});
function addVal(w){var i=$('.pv-newv',w),v=i.value.trim(),a=aidOf(w);if(!v){i.focus();return}call('pv_val_add',{aid:a,values:v}).then(function(){var n=$('.pv-a[data-aid="'+a+'"] .pv-newv');if(n)n.focus()})}
AB.addEventListener('click',function(e){var t=e.target.closest('button');if(!t)return;
 if(t.hasAttribute('data-adel')){var a=aidOf(t);confirmBox('Remove this attribute and all of its values? Variations that use it will be deleted.',function(y){if(y)call('pv_attr_del',{aid:a})})}
 else if(t.hasAttribute('data-vdel')){var v=+vidOf(t),n=st.vars.filter(function(x){return x.vals.indexOf(v)>-1}).length,go=function(){call('pv_val_del',{vid:v})};if(n)confirmBox('Removing this value deletes the '+n+' variation(s) that use it. Continue?',function(y){if(y)go()});else go()}
 else if(t.hasAttribute('data-vadd'))addVal(t.closest('.pv-addv'))});
AB.addEventListener('keydown',function(e){if(e.key!=='Enter')return;var t=e.target;e.preventDefault();if(t.matches('.pv-newv'))addVal(t.parentNode);else if(t.matches('.pv-an,.pv-cv'))t.blur()});
function addAttr(){var n=$('#na-name').value.trim(),v=$('#na-vals').value.trim(),fv=S.type==='variable'&&$('#na-fv').checked;
 if(!n){toast('Enter an attribute name, for example Size or Colour.','er');$('#na-name').focus();return}
 var go=function(){call('pv_attr_add',{name:n,values:v,fv:fv?1:0}).then(function(j){if(j.ok){$('#na-name').value='';$('#na-vals').value='';$('#na-name').focus()}})};
 if(fv&&st.vars.length)confirmBox('Adding a variation attribute resets your '+st.vars.length+' existing variation(s). Continue?',function(y){if(y)go()});else go()}
$('#na-add').addEventListener('click',addAttr);$('#pv-newattr').addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();addAttr()}});
/* ---------- generate ---------- */
function renderGen(){var msg,exp=st.expected,have=st.vars.length,b=$('#pv-gen-btn'),miss=Math.max(0,exp-have);
 if(!st.nvar)msg='Add an attribute that is used for variations to begin.';else if(st.blocked.length)msg='Add values to: '+st.blocked.join(', ')+'.';
 else msg=exp+' possible combination'+(exp===1?'':'s')+' \u00b7 '+have+' created'+(miss?' \u00b7 '+miss+' to generate':'');
 $('#pv-gen-msg').textContent=msg;b.disabled=!(exp>0&&miss>0);b.textContent=miss>0&&have?'Generate '+miss+' missing':(exp>0&&!miss?'All variations created':'Generate variations')}
$('#pv-gen-btn').addEventListener('click',function(){call('pv_var_gen',{price:$('#g-price').value,stock:$('#g-stock').value})});
/* ---------- variation table ---------- */
function rowHtml(v){return '<tr data-vid="'+v.id+'"'+(v.on?'':' class="pv-off"')+'><td class="ck" data-label=""><input type="checkbox" data-vrow aria-label="Select '+esc(v.label)+'"></td>'
 +'<td data-label="Image"><button type="button" class="pv-img" data-vimg aria-label="Choose image for '+esc(v.label)+'">'+(v.img?'<img src="/uploads/'+esc(v.img)+'" alt="">':IMG)+'</button></td>'
 +'<td data-label="Variation"><b class="pv-lab">'+esc(v.label)+'</b></td>'
 +'<td data-label="SKU"><input class="pv-f" data-f="sku" value="'+esc(v.sku)+'" maxlength="80" placeholder="Optional" aria-label="SKU"></td>'
 +'<td data-label="Regular price"><input class="pv-f" data-f="price" type="number" min="0" step="0.01" inputmode="decimal" value="'+(v.price>0?v.price:'')+'" placeholder="0.00" aria-label="Regular price"></td>'
 +'<td data-label="Sale price"><input class="pv-f" data-f="sale_price" type="number" min="0" step="0.01" inputmode="decimal" value="'+(v.sale>0?v.sale:'')+'" placeholder="&mdash;" aria-label="Sale price"></td>'
 +'<td data-label="Stock"><input class="pv-f" data-f="stock" type="number" min="0" step="1" inputmode="numeric" value="'+(v.stock===null?'':v.stock)+'" placeholder="Untracked" aria-label="Stock"></td>'
 +'<td data-label="Active"><label class="sw"><input type="checkbox" data-f="active"'+(v.on?' checked':'')+' aria-label="Active"><i></i></label></td>'
 +'<td class="act"><button type="button" class="icon-b danger" data-vrm aria-label="Delete variation">'+TR+'</button></td></tr>'}
function renderVars(){var box=$('#pv-vtable');closePop();
 if(!st.vars.length){$('#pv-bulk').hidden=true;box.innerHTML='<p class="pv-empty">No variations yet. Add attributes and generate variations in step 3.</p>';return}
 $('#pv-bulk').hidden=false;
 box.innerHTML='<div class="tw"><table class="tbl pv-t"><thead><tr><th class="ck"><input type="checkbox" data-vall aria-label="Select all variations"></th><th>Image</th><th>Variation</th><th>SKU</th><th>Regular price (KES)</th><th>Sale price (KES)</th><th>Stock</th><th>Active</th><th></th></tr></thead><tbody>'+st.vars.map(rowHtml).join('')+'</tbody></table></div>'}
function bad(el,msg){el.classList.add('bad');el.setAttribute('aria-invalid','true');toast(msg,'er')}
var VT=$('#pv-vtable');
VT.addEventListener('change',function(e){var t=e.target;
 if(t.matches('[data-vall]')){$$('[data-vrow]',VT).forEach(function(c){c.checked=t.checked});return}
 if(!t.matches('[data-f]'))return;
 var tr=t.closest('tr'),id=+tr.getAttribute('data-vid'),f=t.getAttribute('data-f'),val=f==='active'?(t.checked?1:0):t.value.trim();
 t.classList.remove('bad');t.removeAttribute('aria-invalid');
 if((f==='price'||f==='sale_price')&&val!==''&&(isNaN(+val)||+val<0)){bad(t,'Enter a valid amount.');return}
 if(f==='stock'&&val!==''&&!/^\d+$/.test(String(val))){bad(t,'Stock must be a whole number (or empty for untracked).');return}
 var pi=$('[data-f=price]',tr),si=$('[data-f=sale_price]',tr);
 if((f==='price'||f==='sale_price')&&+si.value>0&&+pi.value>0&&+si.value>=+pi.value){bad(si,'The sale price must be lower than the regular price.');return}
 tr.classList.add('pv-sav');var d={id:id};d[f]=val;
 call('pv_var_upd',d,null,true).then(function(j){tr.classList.remove('pv-sav');if(j.ok){tr.classList.toggle('pv-off',!$('[data-f=active]',tr).checked);tr.classList.add('pv-ok');setTimeout(function(){tr.classList.remove('pv-ok')},900)}})});
VT.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;var tr=b.closest('tr'),id=tr&&+tr.getAttribute('data-vid');
 if(b.hasAttribute('data-vrm'))confirmBox('Delete this variation?',function(y){if(y)call('pv_var_del',{id:id})});
 else if(b.hasAttribute('data-vimg'))openPop(b,id)});
function closePop(){if(pop){pop.remove();pop=null}}
function openPop(btn,id){var had=pop&&pop.parentNode===btn.parentNode;closePop();if(had)return;if(!st.images.length){toast('Upload product images in step 2 first.','er');return}
 pop=document.createElement('div');pop.className='pv-pop';pop.innerHTML='<button type="button" class="pv-pi none" data-pi="">None</button>'+st.images.map(function(i){return '<button type="button" class="pv-pi" data-pi="'+esc(i.file)+'"><img src="/uploads/'+esc(i.file)+'" alt=""></button>'}).join('');
 btn.parentNode.appendChild(pop);pop.addEventListener('click',function(e){var b=e.target.closest('[data-pi]');if(!b)return;var f=b.getAttribute('data-pi');closePop();call('pv_var_upd',{id:id,image:f},null,true).then(function(j){if(j.ok)renderVars()})})}
document.addEventListener('click',function(e){if(pop&&!e.target.closest('.pv-pop')&&!e.target.closest('[data-vimg]'))closePop()});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closePop()});
/* bulk */
var bop=$('#pv-bop'),bval=$('#pv-bval');
function bopSync(){var o=bop.value;bval.hidden=!(o==='price'||o==='sale'||o==='stock');bval.step=o==='stock'?'1':'0.01'}bop.addEventListener('change',bopSync);bopSync();
$('#pv-bgo').addEventListener('click',function(){var ids=$$('[data-vrow]:checked',VT).map(function(c){return c.closest('tr').getAttribute('data-vid')}),op=bop.value,go=function(){call('pv_var_bulk',{op:op,value:bval.value,ids:ids.length?ids.join(','):'all'})};
 if(op==='delete')confirmBox('Delete '+(ids.length||st.vars.length)+' variation(s)?',function(y){if(y)go()});else go()});
function renderSum(){var el=$('#pv-vsum'),v=st.vars,a=v.filter(on);if(!v.length){el.textContent='';return}
 var unl=a.some(function(x){return x.stock===null}),tot=a.reduce(function(s,x){return s+(x.stock||0)},0),pr=a.map(function(x){return x.sale>0&&x.sale<x.price?x.sale:x.price}).filter(function(x){return x>0});
 el.textContent=v.length+' variation'+(v.length===1?'':'s')+' \u00b7 '+a.length+' active \u00b7 '+(unl?'untracked stock on some':tot+' in stock')+(pr.length?' \u00b7 '+(Math.min.apply(null,pr)===Math.max.apply(null,pr)?kes(pr[0]):kes(Math.min.apply(null,pr))+' \u2013 '+kes(Math.max.apply(null,pr))):'')}
/* ---------- gallery ---------- */
function renderGal(){$('#pv-gal').innerHTML=st.images.map(function(i,k){return '<figure><img src="/uploads/'+esc(i.file)+'" alt="Product image '+(k+1)+'">'+(k===0?'<em>Cover</em>':'<button type="button" class="pv-cov" data-cover="'+i.id+'">Make cover</button>')+'<button type="button" class="pv-x" data-imgdel="'+i.id+'" aria-label="Remove image '+(k+1)+'">&times;</button></figure>'}).join('')}
$('#pv-gal').addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;
 if(b.hasAttribute('data-cover'))call('pv_img_cover',{id:b.getAttribute('data-cover')});
 else if(b.hasAttribute('data-imgdel')){var id=b.getAttribute('data-imgdel');confirmBox('Remove this image?',function(y){if(y)call('pv_img_del',{id:id})})}});
var fin=$('#pv-file'),dz=$('#pv-drop'),dl=$('b',dz),dIdle=dl.textContent;
function upload(list){var fl=Array.prototype.slice.call(list).filter(function(f){return /^image\//.test(f.type)});if(!fl.length){toast('Choose JPG, PNG or WebP images.','er');return}
 dl.textContent='Optimising '+fl.length+' image(s)\u2026';dz.classList.add('busy');
 Promise.all(fl.map(shrink)).then(function(o){dl.textContent='Uploading '+o.length+' image(s)\u2026';return call('pv_img_up',{},o)}).then(function(){dl.textContent=dIdle;dz.classList.remove('busy');fin.value=''})}
fin.addEventListener('change',function(){if(fin.files.length)upload(fin.files)});
['dragenter','dragover'].forEach(function(n){dz.addEventListener(n,function(e){e.preventDefault();dz.classList.add('over')})});
['dragleave','drop'].forEach(function(n){dz.addEventListener(n,function(e){e.preventDefault();dz.classList.remove('over')})});
dz.addEventListener('drop',function(e){if(e.dataTransfer&&e.dataTransfer.files.length)upload(e.dataTransfer.files)});
/* ---------- type, stock, SEO ---------- */
function setType(t){S.type=t;form.setAttribute('data-type',t);$$('.wz-type',form).forEach(function(l){l.classList.toggle('on',l.querySelector('input').checked)});
 $('#wz-t4').textContent=t==='variable'?'Variation pricing & stock':'Pricing';$('#s4-h').textContent=t==='variable'?'Variation-Specific Pricing and Stock':'Pricing';
 $('#s4-p').textContent=t==='variable'?'Set the price, SKU and stock for each variation. Edits save when you leave a field.':'Set the regular price and, optionally, a sale price.'}
$$('input[name=type]',form).forEach(function(r){r.addEventListener('change',function(){if(r.checked)setType(r.value)})});setType(S.type);
function syncStock(){var m=F.manage_stock.checked;$('#st-qty').hidden=!m;$('#st-status').hidden=m}F.manage_stock.addEventListener('change',syncStock);syncStock();
function slugify(s){return s.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'')}
var slugTouched=!!F.slug.value;
F.slug.addEventListener('input',function(){slugTouched=true});
F.slug.addEventListener('blur',function(){var v=F.slug.value.trim();if(!v)return;api({act:'pv_slug_check',slug:v,pid:S.id||0}).then(function(j){if(j.ok){F.slug.value=j.slug;if(j.taken)toast('That address was taken - using '+j.slug+'.','er');serp()}})});
function serp(){var t=F.meta_title.value.trim()||F.name.value.trim()||'Product name',d=F.meta_desc.value.trim()||F.short_desc.value.trim()||F.description.value.trim().replace(/\s+/g,' ');
 $('#serp-t').textContent=t.length>65?t.slice(0,62)+'\u2026':t;$('#serp-d').textContent=d.length>165?d.slice(0,162)+'\u2026':(d||'Add a meta description to control how this product appears in search results.');
 $('#serp-u').textContent=location.origin+'/product/'+(F.slug.value.trim()||slugify(F.name.value)||'your-product');$('#c-mt').textContent=F.meta_title.value.length;$('#c-md').textContent=F.meta_desc.value.length;
 $('#c-mt').parentNode.classList.toggle('warn',F.meta_title.value.length>60);$('#c-md').parentNode.classList.toggle('warn',F.meta_desc.value.length>160)}
F.name.addEventListener('input',function(){if(!slugTouched)F.slug.value=slugify(F.name.value);serp()});
['meta_title','meta_desc','short_desc','description'].forEach(function(n){F[n].addEventListener('input',serp)});serp();
function pubLabel(){var d=F.status.value==='draft';bPub.textContent=d?'Save draft':(S.id&&bPub.getAttribute('data-live')?'Save changes':'Publish product')}
bPub.setAttribute('data-live',/Save changes/.test(bPub.textContent)?'1':'');F.status.addEventListener('change',pubLabel);pubLabel();
function renderCheck(){var rows=[],nm=F.name.value.trim().length>=2,imgs=st.images.length,pr;
 if(S.type==='simple')pr=+F.price.value>0;else pr=st.vars.some(on)&&st.vars.filter(on).every(function(v){return v.price>0});
 rows.push([nm?'ok':'bad','Product name',nm?'':'Required']);rows.push([imgs?'ok':'warn','Images',imgs?imgs+' uploaded':'Add at least one image so customers can see the product']);
 rows.push([pr?'ok':'bad',S.type==='simple'?'Price':'Variation prices',pr?'':(S.type==='simple'?'Enter a regular price':'Generate variations and price every active one')]);
 rows.push([F.meta_desc.value.trim()?'ok':'warn','Meta description',F.meta_desc.value.trim()?'':'Recommended for search results']);
 $('#pv-check').innerHTML='<h3>Before you publish</h3><ul>'+rows.map(function(r){return '<li class="'+r[0]+'"><i>'+(r[0]==='ok'?'\u2713':r[0]==='warn'?'!':'\u2715')+'</i><span><b>'+r[1]+'</b>'+(r[2]?' \u2013 '+esc(r[2]):'')+'</span></li>'}).join('')+'</ul>'}
/* ---------- validation ---------- */
function clearErr(){$$('.fe',form).forEach(function(x){x.remove()});$$('[aria-invalid]',form).forEach(function(x){x.removeAttribute('aria-invalid');x.classList.remove('bad')});alertBox.hidden=true}
function showErr(l){clearErr();if(!l.length)return;l.forEach(function(x){var el=x[0];if(!el)return;el.setAttribute('aria-invalid','true');el.classList.add('bad');var w=el.closest('.fl')||el.parentNode;if(!$('.fe',w)){var s=document.createElement('small');s.className='fe';s.setAttribute('role','alert');s.textContent=x[1];w.appendChild(s)}});
 alertBox.textContent=l[0][1];alertBox.hidden=false;var f=l[0][0];if(f&&f.focus)try{f.focus()}catch(e){}}
var V={1:function(){var e=[];if(F.name.value.trim().length<2)e.push([F.name,'Enter a product name (at least 2 characters).']);return e},
 2:function(){return[]},
 3:function(){var e=[];if(S.type!=='variable')return e;
  if(!st.nvar)e.push([$('#na-name'),'Add at least one attribute that is used for variations, e.g. Size or Colour.']);
  else if(st.blocked.length)e.push([$('#na-name'),'Add values to: '+st.blocked.join(', ')+'.']);
  else if(!st.vars.length)e.push([$('#pv-gen-btn'),'Generate the variations before continuing.']);
  else if(!st.vars.some(on))e.push([$('#pv-gen-btn'),'Turn on at least one variation.']);return e},
 4:function(){var e=[];
  if(S.type==='simple'){var p=+F.price.value,s=+F.sale_price.value;if(!(p>0))e.push([F.price,'Enter a regular price above zero.']);
   if(F.sale_price.value!==''&&(s<0||(s>0&&p>0&&s>=p)))e.push([F.sale_price,'The sale price must be lower than the regular price.'])}
  else $$('tbody tr',VT).forEach(function(tr){if(!$('[data-f=active]',tr).checked)return;var pi=$('[data-f=price]',tr),si=$('[data-f=sale_price]',tr),lb=$('.pv-lab',tr).textContent;
   if(!(+pi.value>0))e.push([pi,'Enter a price for \u201c'+lb+'\u201d.']);else if(+si.value>0&&+si.value>=+pi.value)e.push([si,'Sale price must be lower than the regular price for \u201c'+lb+'\u201d.'])});return e},
 5:function(){var e=[],k=F.sku.value.trim();if(k&&!/^[A-Za-z0-9._\/-]{1,80}$/.test(k))e.push([F.sku,'The SKU may use letters, numbers, dots, dashes, slashes and underscores.']);
  if(S.type==='simple'&&F.manage_stock.checked&&!/^\d*$/.test(F.stock.value.trim()))e.push([F.stock,'Stock must be a whole number (0 or more).']);
  ['low_stock','max_qty'].forEach(function(n){if(!/^\d*$/.test(F[n].value.trim()))e.push([F[n],'Enter a whole number (0 or more).'])});return e},
 6:function(){var e=[],s=F.slug.value.trim();if(s&&!/^[a-z0-9]+(-[a-z0-9]+)*$/.test(s))e.push([F.slug,'Use lowercase letters, numbers and single dashes only.']);return e}};
/* ---------- navigation ---------- */
function markTabs(){tabs.forEach(function(t,i){t.classList.toggle('done',!!visited[i+1]&&V[i+1]().length===0)})}
function show(n,quiet){cur=n;steps.forEach(function(s,i){s.hidden=(i+1!==n)});tabs.forEach(function(t,i){var o=i+1===n;t.classList.toggle('on',o);if(o)t.setAttribute('aria-current','step');else t.removeAttribute('aria-current')});
 F.step.value=n;bBack.hidden=n===1;bNext.hidden=n===N;bPub.hidden=n!==N;try{history.replaceState(null,'',location.href.split('#')[0]+'#s'+n)}catch(e){}
 if(n===6){serp();renderCheck()}if(!quiet){var y=$('#wz-nav').getBoundingClientRect().top+window.pageYOffset-70;window.scrollTo({top:Math.max(0,y),behavior:'smooth'})}}
function go(n){if(n<1||n>N||n===cur)return;
 if(n>cur){for(var k=cur;k<n;k++){var er=V[k]();if(er.length){if(k!==cur)show(k);showErr(er);markTabs();return}visited[k]=1}}
 clearErr();show(n);markTabs()}
tabs.forEach(function(t){t.addEventListener('click',function(){go(+t.getAttribute('data-go'))})});
bBack.addEventListener('click',function(){go(cur-1)});bNext.addEventListener('click',function(){go(cur+1)});
form.addEventListener('submit',function(e){var sb=e.submitter,draft=sb&&sb.name==='publish'&&sb.value==='0';
 if(!draft){for(var k=1;k<=N;k++){var er=V[k]();if(er.length){e.preventDefault();show(k,true);showErr(er);return}}}
 dirty=false});
form.addEventListener('keydown',function(e){if(e.key==='Enter'&&e.target.matches('input:not([type=submit]):not([type=button]):not([type=checkbox]):not([type=radio]),select'))e.preventDefault()});
form.addEventListener('input',function(e){var t=e.target;if(t.classList&&t.classList.contains('bad')){t.classList.remove('bad');t.removeAttribute('aria-invalid');var f=$('.fe',t.closest('.fl')||t.parentNode);if(f)f.remove()}
 if(!t.closest('[data-nodirty]')&&!t.closest('#pv-drop'))dirty=true});
window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue=''}});
/* ---------- boot ---------- */
setState(st);
var m=/^#s([1-6])$/.exec(location.hash),start=+form.getAttribute('data-start')||(m?+m[1]:1);
if(S.id)for(var i=1;i<=N;i++)visited[i]=1;
show(start,true);markTabs();
if(+form.getAttribute('data-start')){var er0=V[start]();if(er0.length)showErr(er0)}
})();

/* ================= dashboard ================= */
var dash=$('#dash');if(!dash)return;
var C={cur:'#257de0',prev:'#8b8878',grid:'#ece9de'};
var STC={pending:'#f2a600',confirmed:'#257de0',out_for_delivery:'#6a4ce2',ready_for_collection:'#00b894',completed:'#0b8a3a',cancelled:'#ec4647'};
var state=JSON.parse($('#dash-init').textContent),qs=new URLSearchParams(location.search);
function delta(c,p,inv){if(!p&&!c)return '<span class="dl2 fl0">— <span class="vs">no change</span></span>';if(!p)return '<span class="dl2 up">'+ico('up')+'New<span class="vs">vs previous</span></span>';var d=(c-p)/p*100,good=inv?d<=0:d>=0,z=Math.abs(d)<.05;return '<span class="dl2 '+(z?'fl0':good?'up':'dn')+'">'+(z?'':ico(d>0?'up':'down'))+Math.abs(d).toFixed(1)+'%<span class="vs">vs previous</span></span>'}
function ico(n){return {up:'<svg class="ai" viewBox="0 0 24 24"><path d="m5 12 7-7 7 7M12 19V5"/></svg>',down:'<svg class="ai" viewBox="0 0 24 24"><path d="m19 12-7 7-7-7M12 5v14"/></svg>'}[n]}
function render(d){state=d;dash.dataset.state='ready';
 $('#drange span').textContent=d.range.label;
 $$('#grp button').forEach(function(b){b.classList.toggle('on',b.dataset.g===d.range.g)});
 $('#trend-sub').textContent='Revenue, '+d.range.days+' day'+(d.range.days>1?'s':'')+' vs the '+d.range.days+' before';
 var k=d.kpi;
 var cards=[['Revenue',kes(k.revenue),delta(k.revenue,k.p_revenue)],['Total orders',num(k.orders),delta(k.orders,k.p_orders)],['Pending',num(k.pending),delta(k.pending,k.p_pending,1)],['Completed',num(k.completed),delta(k.completed,k.p_completed)],['Cancelled',num(k.cancelled),delta(k.cancelled,k.p_cancelled,1)],['Avg. order value',kes(k.aov),delta(k.aov,k.p_aov)],['Paid revenue',kes(k.paid),delta(k.paid,k.p_paid)]];
 var hrefs=[null,'?p=orders','?p=orders&s=pending','?p=orders&s=completed','?p=orders&s=cancelled',null,'?p=orders&pay=paid'];
 $('#kpis').innerHTML=cards.map(function(c,i){var t=hrefs[i]?'a href="'+hrefs[i]+(hrefs[i].indexOf('?')>-1&&d.range.from?'&from='+d.range.from+'&to='+d.range.to:'')+'"':'div';return '<'+t+' class="kpi" style="animation-delay:'+i*40+'ms"><small>'+c[0]+'</small><b>'+c[1]+'</b>'+c[2]+'</'+t.split(' ')[0]+'>'}).join('');
 var s=d.series;
 $('#lg-trend').innerHTML='<span><i style="background:'+C.cur+'"></i>This period</span><span><i class="dash"></i>Previous period</span>';
 $('#lg-ord').innerHTML='<span><i style="background:'+C.cur+'"></i>This period</span><span><i style="background:'+C.prev+'"></i>Previous period</span>';
 line($('#ch-trend'),s.labels,s.revenue,s.prev_revenue,kes);
 bars($('#ch-orders'),s.labels,s.orders,s.prev_orders);
 donut($('#ch-status'),d.status);
 var cm=$('#cmp');cm.innerHTML=d.compare.map(function(r){return '<div class="cmp-r"><div><b>'+esc(r.label)+'</b><small>'+kes(r.cur.revenue)+' · '+r.cur.orders+' orders</small><small>vs '+kes(r.prev.revenue)+' · '+r.prev.orders+' orders</small></div>'+delta(r.cur.revenue,r.prev.revenue).replace('<span class="vs">vs previous</span>','')+'</div>'}).join('');
 hb($('#top-p'),d.top_products,'No sales in this period.');hb($('#top-c'),d.top_categories,'No sales in this period.');
 var iv=d.inventory;$('#inv-sub').textContent=iv.total+' products, '+iv.active+' visible';
 $('#inv').innerHTML='<div class="invs"><div><small>In stock</small><b>'+(iv.total-iv.low-iv.out)+'</b></div><div><small>Low</small><b style="color:#b87503">'+iv.low+'</b></div><div><small>Out</small><b style="color:#c7332f">'+iv.out+'</b></div></div>'+(iv.low_list.length?'<div class="mini-list">'+iv.low_list.map(function(p){return '<div class="ml"><img class="tn" src="'+esc(p.img)+'" alt="" loading="lazy"><div><b>'+esc(p.name)+'</b><small>'+(p.stock<=0?'Out of stock':p.stock+' left')+'</small></div><a class="btn btn-g btn-sm" href="?p=products&edit='+p.id+'">Restock</a></div>'}).join('')+'</div>':'<p class="mute">All products are well stocked.</p>');
 var tot=d.methods.reduce(function(a,m){return a+m.rev},0),mc=['#257de0','#f47230','#00b894','#6a4ce2'];
 $('#mix').innerHTML=tot?'<div class="mixbar" role="img" aria-label="Revenue share by checkout option">'+d.methods.map(function(m,i){return '<i style="width:'+m.rev/tot*100+'%;background:'+mc[i%4]+'"></i>'}).join('')+'</div><div class="dleg">'+d.methods.map(function(m,i){return '<a><i style="background:'+mc[i%4]+'"></i>'+esc(m.label)+'<b>'+kes(m.rev)+' · '+m.n+'</b></a>'}).join('')+'</div><div class="cmp-r" style="margin-top:8px"><div><b>Paid</b><small>'+kes(d.pay.paid)+'</small></div><div class="r"><b>Unpaid</b><small>'+kes(d.pay.unpaid)+'</small></div></div>':'<p class="mute">No orders in this period.</p>';
 $('#recent').innerHTML=d.recent_orders.length?'<div class="mini-list">'+d.recent_orders.map(function(o){return '<div class="ml"><div><b><a href="?p=orders&id='+o.id+'">'+esc(o.ref)+'</a> · '+esc(o.name)+'</b><small>'+o.ago+' · '+kes(o.total)+'</small></div><span class="bd bd-'+tone(o.status)+'"><i></i>'+esc(o.status_label)+'</span></div>'}).join('')+'</div>':'<p class="mute">No orders yet.</p>';
 $('#cust-sub').textContent='In selected range';
 $('#cust').innerHTML='<div class="cust2"><div><small>New customers</small><b>'+k.new_customers+'</b></div><div><small>Returning</small><b>'+k.returning_customers+'</b></div></div>'+(d.recent_enquiries.length?'<div class="mini-list">'+d.recent_enquiries.map(function(e){return '<div class="ml"><div><b>'+esc(e.name)+'</b><small>'+esc(e.message)+'</small></div><small>'+e.ago+'</small></div>'}).join('')+'</div>':'<p class="mute">No enquiries yet.</p>')}
function tone(s){return{pending:'amber',confirmed:'blue',out_for_delivery:'violet',ready_for_collection:'teal',completed:'green',cancelled:'red'}[s]||'gray'}

var NS='http://www.w3.org/2000/svg';
function tipEl(host){var t=host.querySelector('.tip');if(!t){t=document.createElement('div');t.className='tip';host.appendChild(t)}return t}
function nice(max){if(max<=0)return 1;var p=Math.pow(10,Math.floor(Math.log10(max))),f=max/p;return(f<=1?1:f<=2?2:f<=2.5?2.5:f<=5?5:10)*p}
function frame(host,W,H,m,max,fmt){var h='',n=4,ih=H-m.t-m.b;for(var i=0;i<=n;i++){var y=m.t+ih-ih*i/n;h+='<line x1="'+m.l+'" x2="'+(W-m.r)+'" y1="'+y+'" y2="'+y+'" stroke="'+C.grid+'"/><text x="'+(m.l-8)+'" y="'+(y+4)+'" text-anchor="end">'+fmt(max*i/n)+'</text>'}return h}
function xlabels(labels,W,m,x){var step=Math.ceil(labels.length/(W<500?4:8)),h='';labels.forEach(function(l,i){if(i%step===0)h+='<text x="'+x(i)+'" y="'+(m.t_h)+'" text-anchor="middle">'+esc(l)+'</text>'});return h}
function line(host,labels,cur,prev,fmt){
 host.innerHTML='';var W=host.clientWidth||600,H=host.clientHeight||300,m={l:46,r:12,t:12,b:28};m.t_h=H-8;
 var all=cur.concat(prev.filter(function(v){return v!=null})),max=nice(Math.max.apply(null,all.concat([1]))),n=labels.length,iw=W-m.l-m.r,ih=H-m.t-m.b;
 var x=function(i){return m.l+(n>1?iw*i/(n-1):iw/2)},y=function(v){return m.t+ih-ih*v/max};
 var path=function(a){var d='',on=false;a.forEach(function(v,i){if(v==null){on=false;return}d+=(on?'L':'M')+x(i).toFixed(1)+' '+y(v).toFixed(1);on=true});return d};
 var area=n>1?path(cur)+'L'+x(n-1)+' '+y(0)+'L'+x(0)+' '+y(0)+'Z':'';
 var svg='<svg viewBox="0 0 '+W+' '+H+'" role="img" aria-label="Revenue over time. Total '+kes(cur.reduce(function(a,b){return a+b},0))+'"><defs><linearGradient id="ga" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="'+C.cur+'" stop-opacity=".22"/><stop offset="1" stop-color="'+C.cur+'" stop-opacity="0"/></linearGradient></defs>'+frame(host,W,H,m,max,short)+xlabels(labels,W,m,x)
  +(area?'<path d="'+area+'" fill="url(#ga)"/>':'')+'<path d="'+path(prev)+'" fill="none" stroke="'+C.prev+'" stroke-width="2" stroke-dasharray="5 4" stroke-linejoin="round"/><path d="'+path(cur)+'" fill="none" stroke="'+C.cur+'" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" id="lp"/>'
  +(n<=45?cur.map(function(v,i){return '<circle cx="'+x(i)+'" cy="'+y(v)+'" r="3.5" fill="'+C.cur+'" stroke="#fff" stroke-width="2"/>'}).join(''):'')+'<line id="xh" y1="'+m.t+'" y2="'+(m.t+ih)+'" stroke="#999" stroke-dasharray="3 3" opacity="0"/><circle id="xc" r="5.5" fill="'+C.cur+'" stroke="#fff" stroke-width="2.5" opacity="0"/></svg>';
 host.insertAdjacentHTML('afterbegin',svg);var t=tipEl(host),sv=host.querySelector('svg'),xh=sv.querySelector('#xh'),xc=sv.querySelector('#xc'),lp=sv.querySelector('#lp');
 if(lp){var L=lp.getTotalLength?lp.getTotalLength():0;if(L){lp.style.strokeDasharray=L;lp.style.strokeDashoffset=L;lp.getBoundingClientRect();lp.style.transition='stroke-dashoffset .9s cubic-bezier(.22,.8,.2,1)';lp.style.strokeDashoffset=0;setTimeout(function(){lp.style.strokeDasharray='none'},950)}}
 function mv(e){var r=sv.getBoundingClientRect(),px=((e.touches?e.touches[0].clientX:e.clientX)-r.left)*(W/r.width),i=n>1?Math.round((px-m.l)/iw*(n-1)):0;i=Math.max(0,Math.min(n-1,i));
  xh.setAttribute('x1',x(i));xh.setAttribute('x2',x(i));xh.setAttribute('opacity',1);xc.setAttribute('cx',x(i));xc.setAttribute('cy',y(cur[i]));xc.setAttribute('opacity',1);
  t.innerHTML='<b>'+esc(labels[i])+'</b><span>This period <b style="margin:0">'+fmt(cur[i])+'</b></span><span>Previous <b style="margin:0">'+(prev[i]==null?'—':fmt(prev[i]))+'</b></span>';
  var tx=x(i)*(r.width/W);t.style.left=Math.max(70,Math.min(r.width-70,tx))+'px';t.style.top=Math.max(40,y(cur[i])*(r.height/H)-12)+'px';t.classList.add('on')}
 function lv(){xh.setAttribute('opacity',0);xc.setAttribute('opacity',0);t.classList.remove('on')}
 sv.addEventListener('mousemove',mv);sv.addEventListener('touchmove',mv,{passive:true});sv.addEventListener('touchstart',mv,{passive:true});sv.addEventListener('mouseleave',lv);sv.addEventListener('touchend',lv)}
function bars(host,labels,cur,prev){
 host.innerHTML='';var W=host.clientWidth||600,H=host.clientHeight||220,m={l:36,r:8,t:10,b:26};m.t_h=H-8;var n=labels.length,max=nice(Math.max.apply(null,cur.concat(prev.filter(function(v){return v!=null})).concat([1])));
 var iw=W-m.l-m.r,ih=H-m.t-m.b,gw=iw/n,bw=Math.max(2,Math.min(22,gw*.34)),x=function(i){return m.l+gw*i+gw/2},y=function(v){return m.t+ih-ih*v/max};
 var b='';for(var i=0;i<n;i++){var pv=prev[i]||0;b+='<g data-i="'+i+'"><rect x="'+(x(i)-bw-1)+'" y="'+y(pv)+'" width="'+bw+'" height="'+Math.max(0,m.t+ih-y(pv))+'" rx="3" fill="'+C.prev+'" opacity=".55"/><rect x="'+(x(i)+1)+'" y="'+y(cur[i])+'" width="'+bw+'" height="'+Math.max(0,m.t+ih-y(cur[i]))+'" rx="3" fill="'+C.cur+'"/><rect x="'+(m.l+gw*i)+'" y="'+m.t+'" width="'+gw+'" height="'+ih+'" fill="transparent"/></g>'}
 host.insertAdjacentHTML('afterbegin','<svg viewBox="0 0 '+W+' '+H+'" role="img" aria-label="Orders over time">'+frame(host,W,H,m,max,function(v){return Math.round(v)})+xlabels(labels,W,m,x)+b+'</svg>');
 var t=tipEl(host),sv=host.querySelector('svg');$$('g[data-i]',sv).forEach(function(g){g.addEventListener('mouseenter',function(){var i=+g.dataset.i,r=sv.getBoundingClientRect();t.innerHTML='<b>'+esc(labels[i])+'</b><span>This period <b style="margin:0">'+cur[i]+'</b></span><span>Previous <b style="margin:0">'+(prev[i]==null?'—':prev[i])+'</b></span>';t.style.left=Math.max(60,Math.min(r.width-60,x(i)*r.width/W))+'px';t.style.top=Math.max(40,y(Math.max(cur[i],prev[i]||0))*r.height/H-6)+'px';t.classList.add('on')});g.addEventListener('mouseleave',function(){t.classList.remove('on')})})}
function donut(host,data){
 var tot=data.reduce(function(a,d){return a+d.n},0);if(!tot){host.innerHTML='<p class="mute">No orders in this period.</p>';return}
 var R=70,r=48,cx=95,a0=-Math.PI/2,h='<svg viewBox="0 0 190 190" role="img" aria-label="Orders by status">';
 data.forEach(function(d){if(!d.n)return;var a1=a0+d.n/tot*Math.PI*2-(data.filter(function(x){return x.n}).length>1?.03:0),lg=a1-a0>Math.PI?1:0;
  if(d.n===tot){h+='<circle cx="'+cx+'" cy="'+cx+'" r="'+(R+r)/2+'" fill="none" stroke="'+STC[d.key]+'" stroke-width="'+(R-r)+'"/>'}
  else h+='<path d="M'+(cx+R*Math.cos(a0))+' '+(cx+R*Math.sin(a0))+'A'+R+' '+R+' 0 '+lg+' 1 '+(cx+R*Math.cos(a1))+' '+(cx+R*Math.sin(a1))+'L'+(cx+r*Math.cos(a1))+' '+(cx+r*Math.sin(a1))+'A'+r+' '+r+' 0 '+lg+' 0 '+(cx+r*Math.cos(a0))+' '+(cx+r*Math.sin(a0))+'Z" fill="'+STC[d.key]+'"><title>'+esc(d.label)+': '+d.n+'</title></path>';a0+=d.n/tot*Math.PI*2});
 h+='<text x="95" y="93" text-anchor="middle" style="font:700 24px Montserrat;fill:#1a1a1a">'+tot+'</text><text x="95" y="111" text-anchor="middle">orders</text></svg>';
 var from=state.range.from,to=state.range.to;
 h+='<div class="dleg">'+data.map(function(d){return '<a href="?p=orders&s='+d.key+'&from='+from+'&to='+to+'"><i style="background:'+STC[d.key]+'"></i>'+esc(d.label)+'<b>'+d.n+'</b></a>'}).join('')+'</div>';host.innerHTML=h}
function hb(host,rows,empty){if(!rows.length){host.innerHTML='<p class="mute">'+empty+'</p>';return}var mx=Math.max.apply(null,rows.map(function(r){return r.rev}));
 host.innerHTML=rows.map(function(r){return '<div class="hb"><div class="hb-t"><span title="'+esc(r.name)+'">'+esc(r.name)+'</span><span>'+kes(r.rev)+' <small>· '+r.qty+' sold</small></span></div><div class="hb-b"><i style="width:0" data-w="'+(mx?r.rev/mx*100:0)+'%"></i></div></div>'}).join('');
 requestAnimationFrame(function(){$$('i[data-w]',host).forEach(function(i){i.style.width=i.dataset.w})})}

function load(params){dash.dataset.state='loading';var u=new URLSearchParams(params);u.set('p','dash');u.set('json','1');
 history.replaceState(null,'','?'+(function(){var x=new URLSearchParams(params);x.set('p','dash');return x})().toString());
 fetch('?'+u.toString(),{credentials:'same-origin',headers:{'X-Requested-With':'fetch'}}).then(function(r){if(!r.ok)throw 0;return r.json()}).then(render).catch(function(){toast('Could not load dashboard data.','er')})}
function cur(){var p={r:state.range.r};if(p.r==='custom'){p.from=state.range.from;p.to=state.range.to}return p}
$$('#dfilters [data-r]').forEach(function(b){b.addEventListener('click',function(){$$('#dfilters [data-r]').forEach(function(x){x.classList.toggle('on',x===b)});if(b.dataset.r==='custom'){$('#dcustom').hidden=false;state.range.r='custom';return}$('#dcustom').hidden=true;state.range.r=b.dataset.r;load({r:b.dataset.r})})});
$('#dcustom').addEventListener('submit',function(e){e.preventDefault();var f=this.from.value,t=this.to.value;if(!f||!t){toast('Choose both dates.','er');return}load({r:'custom',from:f,to:t})});
$$('#grp button').forEach(function(b){b.addEventListener('click',function(){var p=cur();p.g=b.dataset.g;load(p)})});
var rt;addEventListener('resize',function(){clearTimeout(rt);rt=setTimeout(function(){if(dash.dataset.state==='ready'){var s=state.series;line($('#ch-trend'),s.labels,s.revenue,s.prev_revenue,kes);bars($('#ch-orders'),s.labels,s.orders,s.prev_orders)}},150)});
render(state);
})();
