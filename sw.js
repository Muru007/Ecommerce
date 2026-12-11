/* Urban Source Suppliers - service worker.
   Pages always come from the network (cart, stock and prices stay live);
   static assets are cached for speed; offline shows a friendly page. */
const V='uss-v10',PRE=['/offline.html','/assets/icons/icon-192.png'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(V).then(c=>c.addAll(PRE)).then(()=>self.skipWaiting()))});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==V).map(x=>caches.delete(x)))).then(()=>self.clients.claim()))});
self.addEventListener('fetch',e=>{const r=e.request,u=new URL(r.url);
 if(r.method!=='GET'||u.origin!==location.origin)return;
 if(r.mode==='navigate'){e.respondWith(fetch(r).catch(()=>caches.match('/offline.html')));return}
 /* scripts + styles: network-first, so a fixed app.js/style.css is never shadowed by an old cached copy */
 if(/^\/assets\/.+\.(js|css)$/.test(u.pathname)){e.respondWith(fetch(r).then(res=>{if(res.ok){const cl=res.clone();caches.open(V).then(c=>c.put(r,cl))}return res}).catch(()=>caches.match(r)));return}
 if(/^\/(assets|uploads)\//.test(u.pathname)){e.respondWith(caches.open(V).then(c=>c.match(r).then(hit=>{
   const net=fetch(r).then(res=>{if(res.ok)c.put(r,res.clone());return res}).catch(()=>hit);return hit||net})))}
});
