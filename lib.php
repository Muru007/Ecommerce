<?php
if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='fetch')@ini_set('display_errors','0'); /* never let a stray notice corrupt an AJAX JSON reply */
if(session_status()===PHP_SESSION_NONE){
 $sl=60*60*24*30; /* carts + CSRF token survive 30 days (was: browser session / ~24 min server GC) */
 $sp=__DIR__.'/sessions';if(!is_dir($sp))@mkdir($sp,0700,true);
 if(is_dir($sp)&&is_writable($sp)){if(!is_file($sp.'/.htaccess'))@file_put_contents($sp.'/.htaccess',"Require all denied\n");@ini_set('session.save_path',$sp);}
 @ini_set('session.gc_maxlifetime',(string)$sl);@ini_set('session.gc_probability','1');@ini_set('session.gc_divisor','200');
 session_set_cookie_params(['lifetime'=>$sl,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>((!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||(($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https'))]);session_start();}
require_once __DIR__.'/config.php';
function db(){static $p;if(!$p)$p=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);return $p;}
function q($s,$a=[]){$r=db()->prepare($s);$r->execute($a);return $r;}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
require_once __DIR__.'/auth.php';
function money($n){return 'KES '.number_format((float)$n);}
function csrf(){return $_SESSION['t']??($_SESSION['t']=bin2hex(random_bytes(16)));}
function tk(){return '<input type="hidden" name="t" value="'.csrf().'">';}
function isAjax(){return($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='fetch';}
function jout($a,$c=200){while(ob_get_level())@ob_end_clean();http_response_code($c);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($a,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function chk(){if(!hash_equals(csrf(),$_POST['t']??'')){if(isAjax())jout(['ok'=>false,'retry'=>true,'t'=>csrf(),'msg'=>'Your session was refreshed. Please try again.'],400);http_response_code(400);exit('Invalid request. Go back and retry.');}}
function back($d='/shop.php'){$r=$_SERVER['HTTP_REFERER']??'';$p=@parse_url($r);if($r&&!empty($p['host'])&&strcasecmp($p['host'],$_SERVER['HTTP_HOST']??'')===0)return'/'.ltrim(($p['path']??'/'),'/').(isset($p['query'])?'?'.$p['query']:'');return $d;}
function asset($p){$f=__DIR__.$p;return $p.'?v='.(is_file($f)?filemtime($f).filesize($f):1);}
function thumb($p){return !empty($p['thumb'])?'/uploads/'.$p['thumb']:'/assets/img/placeholder.svg';}
function price($p){$s=(float)($p['sale_price']??0);$r=(float)$p['price'];return($s>0&&$s<$r)?$s:$r;}
function slug($s){return trim(preg_replace('/[^a-z0-9]+/','-',strtolower($s)),'-')?:'item';}
function img($id){$f=q("SELECT file FROM product_images WHERE product_id=? ORDER BY id LIMIT 1",[$id])->fetchColumn();return $f?'/uploads/'.$f:'/assets/img/placeholder.svg';}
function saveImg($tmp,$max=1400){
 /* Validates, auto-rotates (EXIF), downsizes and compresses an uploaded image. Returns the stored file name or null. */
 $i=@getimagesize($tmp);if(!$i||!in_array($i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP]))return null;
 $d=__DIR__.'/uploads/';if(!is_dir($d)&&!@mkdir($d,0755,true))return null;if(!is_writable($d))return null;
 if(!is_file($d.'.htaccess'))@file_put_contents($d.'.htaccess',"php_flag engine off\nOptions -Indexes -ExecCGI\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi)$\">\nRequire all denied\n</FilesMatch>\n");
 $n=bin2hex(random_bytes(8));
 $canGd=function_exists('imagecreatefromstring');$im=null;
 if($canGd&&$i[0]*$i[1]<=40000000)$im=@imagecreatefromstring((string)file_get_contents($tmp));
 if($im){
  if($i[2]===IMAGETYPE_JPEG&&function_exists('exif_read_data')){$ex=@exif_read_data($tmp);$o=(int)($ex['Orientation']??1);
   $deg=[3=>180,6=>-90,8=>90][$o]??0;if($deg&&($r=@imagerotate($im,$deg,0)))$im=$r;}
  $w=imagesx($im);$h=imagesy($im);
  if(max($w,$h)>$max){$k=$max/max($w,$h);$r=imagescale($im,max(1,(int)round($w*$k)),max(1,(int)round($h*$k)),IMG_BICUBIC);if($r)$im=$r;}
  if(function_exists('imagewebp')){imagepalettetotruecolor($im);imagealphablending($im,true);imagesavealpha($im,true);
   if(@imagewebp($im,$d.$n.'.webp',80)&&is_file($d.$n.'.webp')&&filesize($d.$n.'.webp')>0){return $n.'.webp';}@unlink($d.$n.'.webp');}
  /* no WebP support: JPEG on a white background (PNG transparency flattened) */
  $bg=imagecreatetruecolor(imagesx($im),imagesy($im));imagefill($bg,0,0,imagecolorallocate($bg,255,255,255));imagecopy($bg,$im,0,0,0,0,imagesx($im),imagesy($im));
  if(@imagejpeg($bg,$d.$n.'.jpg',80)&&is_file($d.$n.'.jpg')&&filesize($d.$n.'.jpg')>0)return $n.'.jpg';@unlink($d.$n.'.jpg');
 }
 /* GD unavailable or failed: store the original as is */
 $e=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'][$i[2]];
 if(is_uploaded_file($tmp)?@move_uploaded_file($tmp,$d.$n.'.'.$e):@copy($tmp,$d.$n.'.'.$e))return $n.'.'.$e;
 return null;}
function cartCount(){return array_sum($_SESSION['cart']??[]);}
function cartKey($pid,$vid=0){return $vid?((int)$pid).':'.((int)$vid):(string)(int)$pid;}
function cartParse($k){$k=(string)$k;if(strpos($k,':')!==false){[$a,$b]=explode(':',$k,2);return[(int)$a,(int)$b];}return[(int)$k,0];}
/* One sellable line (simple product, or product + variation). null = gone; ['err'=>'choose'] = variable product without a variation. */
function cartLine($pid,$vid){
 $p=q("SELECT p.*,(SELECT file FROM product_images WHERE product_id=p.id ORDER BY id LIMIT 1) thumb FROM products p WHERE p.id=? AND p.active=1",[$pid])->fetch();if(!$p)return null;
 $vr=(($p['type']??'simple')==='variable');$var=null;$label='';
 if($vr){if(!$vid)return['err'=>'choose'];$var=q("SELECT * FROM product_variations WHERE id=? AND product_id=? AND active=1",[$vid,$pid])->fetch();if(!$var)return null;$label=varLabels([(int)$var['id']])[(int)$var['id']]??'';}
 elseif($vid)return null;
 $stock=$var?vStock($var):max(0,(int)$p['stock']);$mx=(int)($p['max_qty']??0);$row=$p;
 if($var){$row['price']=$var['price'];$row['sale_price']=$var['sale_price'];if($var['image']&&uploadOk($var['image']))$row['thumb']=$var['image'];}
 $row['key']=cartKey($pid,$var?(int)$var['id']:0);$row['vid']=$var?(int)$var['id']:0;$row['vlabel']=$label;$row['vsku']=$var?$var['sku']:($p['sku']??null);
 $row['vstock']=$var?($var['stock']===null?null:(int)$var['stock']):null;$row['stock']=$stock;$row['limit']=$mx>0?min($stock,$mx):$stock;
 $row['dname']=$p['name'].($label!==''?' ('.$label.')':'');return $row;}
function cartItems(){$c=$_SESSION['cart']??[];if(!$c)return[[],0];$it=[];$t=0;$keep=[];
 foreach($c as $k=>$n){[$pid,$vid]=cartParse($k);$r=cartLine($pid,$vid);if(!$r||isset($r['err'])||$r['limit']<1)continue;
  $r['qty']=max(1,min((int)$n,$r['limit']));$r['unit']=price($r);$r['line']=$r['unit']*$r['qty'];$t+=$r['line'];$it[]=$r;$keep[$k]=$r['qty'];}
 if($keep!=$c)$_SESSION['cart']=$keep;return[$it,$t];}
function cartC(){static $r;return $r??($r=cartItems());}
function cartQty($it){return(int)array_sum(array_column($it,'qty'));}
function cartDrawerBody($it,$t){$n=cartQty($it);ob_start();
 echo '<header class="cd-h"><div><span class="eb">Your bag</span><h3>Shopping Cart <em class="cd-n" data-n="'.$n.'">'.$n.'</em></h3></div><button type="button" class="cd-x" data-cd-close aria-label="Close cart">'.ic('x').'</button></header>';
 if(!$it){echo '<div class="cd-e"><div class="cd-ei">'.ic('cart').'</div><h4>Your cart is empty</h4><p>Discover premium appliances and electronics, picked for the modern home.</p><a class="btn" href="/shop.php">Browse products</a></div>';}
 else{echo '<ul class="cd-l">';
  foreach($it as $i){$u='/product/'.h($i['slug']);
   echo '<li class="cd-it" data-id="'.h($i['key']).'" data-qty="'.$i['qty'].'"><a class="cd-im" href="'.$u.'"><img src="'.h(thumb($i)).'" alt="" loading="lazy"></a><a class="cd-nm" href="'.$u.'">'.h($i['name']).($i['vlabel']!==''?'<small class="vl">'.h($i['vlabel']).'</small>':'').'</a><button type="button" class="cd-rm" data-rm aria-label="Remove '.h($i['name']).'">'.ic('trash').'</button><span class="cd-pr">'.money($i['unit']).($i['unit']<$i['price']?' <s>'.money($i['price']).'</s>':'').'</span><div class="qs" role="group" aria-label="Quantity"><button type="button" data-q="-1" aria-label="Decrease quantity">'.ic('minus').'</button><b>'.$i['qty'].'</b><button type="button" data-q="1" aria-label="Increase quantity"'.($i['qty']>=$i['limit']?' disabled':'').'>'.ic('plus').'</button></div><span class="cd-sb">'.money($i['line']).'</span></li>';}
  echo '</ul><footer class="cd-f"><div class="cd-t"><span>Subtotal</span><b>'.money($t).'</b></div><p>Delivery or pickup is chosen at checkout.</p><a class="btn block" href="/checkout.php">'.ic('lock').'Proceed to checkout</a><button type="button" class="btn ghost block" data-cd-close>Continue shopping</button></footer>';}
 return ob_get_clean();}
function cartPayload($x=[]){[$it,$t]=cartItems();return array_merge(['ok'=>true,'t'=>csrf(),'count'=>cartQty($it),'total'=>$t,'totalFmt'=>money($t),'html'=>cartDrawerBody($it,$t),'wl'=>count($_SESSION['wl']??[])],$x);}
function flash($m=null){if($m!==null){$_SESSION['flash']=$m;return;}if(!empty($_SESSION['flash'])){$f=$_SESSION['flash'];unset($_SESSION['flash']);return $f;}return '';}
function card($p){$pr=price($p);$off=$pr<$p['price']?round(100-$pr/$p['price']*100):0;$in=$p['stock']>0;$vr=(($p['type']??'simple')==='variable');$lo=max(1,(int)($p['low_stock']??5));$from=$vr&&(float)($p['price_max']??0)>$pr+0.001;$u='/product/'.h($p['slug']);$on=isset($_SESSION['wl'][$p['id']]);
 echo '<article class="card"><a class="im" href="'.$u.'"><img loading="lazy" src="'.h(img($p['id'])).'" alt="'.h($p['name']).'">'.($off?'<b class="tag">On offer -'.$off.'%</b>':'').(!$in?'<b class="so">Sold out</b>':'').'</a><a class="wl'.($on?' on':'').'" href="/wishlist.php?add='.$p['id'].'" data-wl="'.$p['id'].'" role="button" aria-pressed="'.($on?'true':'false').'" title="Wishlist" aria-label="Add to wishlist">'.ic('heart').'</a><div class="bd"><h3><a href="'.$u.'">'.h($p['name']).'</a></h3><p class="pr'.($off?' on-offer':'').'">'.($from?'<em class="from">From</em> ':'').money($pr).($off&&!$vr?' <s>'.money($p['price']).'</s>':'').'</p><small class="'.($in?'ok':'no').'">'.($in?(($p['stock']<=$lo&&$p['stock']<STOCK_UNLIM)?'Only '.$p['stock'].' left':'In stock'):'Out of stock').'</small>';
 if($in&&$vr)echo '<a class="btn sm" href="'.$u.'">'.ic('cart').'<span>Select options</span></a>';elseif($in)echo '<form method="post" action="/cart.php" data-add novalidate>'.tk().'<input type="hidden" name="act" value="add"><input type="hidden" name="id" value="'.$p['id'].'"><button type="submit" class="btn sm">'.ic('cart').'<span>Add to cart</span></button></form>';
 echo '</div></article>';}
function row($title,$flag,$sub=''){$r=q("SELECT * FROM products WHERE active=1 AND $flag=1 ORDER BY id DESC LIMIT 15")->fetchAll();if(!$r)return;
 echo '<section class="wrap sec"><div class="sh"><div><span class="eb">'.h($sub).'</span><h2>'.h($title).'</h2></div><a class="ln" href="/shop.php?flag='.$flag.'">View all &rarr;</a></div><div class="car-w" data-car><div class="grid car" tabindex="0" role="region" aria-roledescription="carousel" aria-label="'.h($title).'">';foreach($r as $p)card($p);echo '</div><div class="car-c" hidden><button type="button" class="car-b" data-car-prev aria-label="Previous products">'.ic('left').'</button><div class="car-d" role="tablist" aria-label="'.h($title).' pages"></div><button type="button" class="car-b" data-car-next aria-label="Next products">'.ic('right').'</button></div></div></section>';}
function top($t,$d='',$bc=''){
 $bn=brandName();if($d==='')$d=site('brand_desc');$t=str_replace('Urban Source Suppliers',$bn,$t);$d=str_replace('Urban Source Suppliers',$bn,$d);
 $c=q("SELECT * FROM categories ORDER BY name")->fetchAll();$w=count($_SESSION['wl']??[]);
 $og=site('brand_og');$ogu=siteUrl().(($og&&is_file(__DIR__.'/uploads/'.$og))?'/uploads/'.$og:'/assets/img/hero1.webp');
 $sh=mb_strtoupper(site('brand_short'));$sw=preg_split('/\s+/',$sh,-1,PREG_SPLIT_NO_EMPTY);$w1=$sw?array_shift($sw):'';$w2=implode(' ',$sw);$nm=mb_strtoupper($bn);$suf=(mb_strpos($nm,$sh)===0)?trim(mb_substr($nm,mb_strlen($sh))):'';
 echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title>'.h($t).'</title><meta name="description" content="'.h($d).'"><meta property="og:title" content="'.h($t).'"><meta property="og:description" content="'.h($d).'"><meta property="og:type" content="website"><meta property="og:site_name" content="'.h($bn).'"><meta property="og:image" content="'.h($ogu).'"><meta name="twitter:card" content="summary_large_image"><meta name="theme-color" content="'.h(site('brand_secondary')).'"><meta name="csrf" content="'.h(csrf()).'"><link rel="manifest" href="/manifest.webmanifest"><link rel="apple-touch-icon" href="'.h(iconUrl(180)).'"><link rel="icon" type="image/png" href="'.h(iconUrl(192)).'"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="'.h(site('brand_short')).'"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><script>try{if(localStorage.uss)document.documentElement.className="seen"}catch(e){}</script><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@200;300;400;500;600;700;800&display=swap"><link rel="stylesheet" href="'.asset('/assets/style.css').'">'.brandCss().($GLOBALS['head_extra']??'').'</head><body class="'.h($bc).'"><div id="pl"><div class="pl-in"><svg viewBox="0 0 120 120" class="pl-hex"><polygon points="60,6 107,33 107,87 60,114 13,87 13,33"/><path d="M34 44h9l9 28h28l7-20H47"/><circle cx="56" cy="86" r="4"/><circle cx="77" cy="86" r="4"/></svg><div class="pl-w"><span>'.h($w1).'</span>'.($w2!==''?'<span>'.h($w2).'</span>':'').'</div>'.($suf!==''?'<em>'.h($suf).'</em>':'').'<i class="pl-bar"></i></div></div>
'.hdr($c,$w).'<main>';}
function bottom(){$c=q("SELECT * FROM categories ORDER BY name LIMIT 6")->fetchAll();$bn=brandName();
 $ph=[];foreach(['ct_phone','ct_phone2'] as $k){if($n=site($k))$ph[]='<a href="'.h(telHref($n)).'">'.h(phoneFmt($n)).'</a>';}
 $em=[];foreach(['ct_email','ct_email2'] as $k){if($e=site($k))$em[]='<a href="mailto:'.h($e).'">'.h($e).'</a>';}
 $so=[];foreach(['ct_fb'=>'Facebook','ct_ig'=>'Instagram','ct_tt'=>'TikTok','ct_x'=>'X','ct_yt'=>'YouTube'] as $k=>$l){if($u=site($k))$so[]='<a href="'.h($u).'" target="_blank" rel="noopener">'.$l.'</a>';}
 echo '</main><footer><div class="wrap fg"><div>'.logoTag(true,'fl').'<p>'.h(site('brand_about')).'</p><button type="button" class="pwa-b" data-pwa hidden>'.ic('download').'Install app</button></div><div><h4>Quick links</h4><a href="/shop.php">Shop</a><a href="/cart.php">Cart</a><a href="/wishlist.php">Wishlist</a><a href="/about.php">About Us</a><a href="/contact.php">Contact</a></div><div><h4>Categories</h4>';
 foreach($c as $x)echo '<a href="/category/'.h($x['slug']).'">'.h($x['name']).'</a>';
 echo '</div><div><h4>Contact</h4>'.implode('',$ph).implode('',$em).(waOn()?'<a href="'.h(waLink(waMsg('ct_wa_msg'))).'" target="_blank" rel="noopener">WhatsApp us</a>':'').(site('ct_addr')!==''?'<span>'.nl2br(h(site('ct_addr'))).'</span>':'').(site('ct_hours')!==''?'<span class="fh">'.nl2br(h(site('ct_hours'))).'</span>':'').($so?'<div class="fsoc">'.implode('',$so).'</div>':'').'</div></div><div class="cp">&copy; '.date('Y').' '.h($bn).'. All rights reserved.</div></footer>';
 $call=site('ct_phone');
 if(site('ct_widget_on')==='1'&&($call||waOn())){
  echo '<div id="sw"><div class="sw-p" role="dialog" aria-label="Customer support"><div class="sw-h"><div><b>Need help?</b><small>We usually reply within minutes</small></div><button class="sw-x" aria-label="Close">&times;</button></div>';
  if($call)echo '<a class="sw-o" href="'.h(telHref($call)).'"><i><svg viewBox="0 0 24 24"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11 11 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.6 3.6a1 1 0 0 1-.25 1z"/></svg></i><span><b>Call us</b><small>'.h(phoneFmt($call)).'</small></span></a>';
  if(waOn())echo '<a class="sw-o wa" target="_blank" rel="noopener" href="'.h(waLink(waMsg('ct_wa_msg'))).'"><i><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2z"/><path class="h" transform="translate(6.6 6.4) scale(.5)" d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11 11 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.6 3.6a1 1 0 0 1-.25 1z"/></svg></i><span><b>WhatsApp</b><small>Chat with our team</small></span></a>';
  echo '</div><button class="sw-b" aria-label="Customer support" aria-expanded="false"><svg class="o" viewBox="0 0 24 24"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg><svg class="c" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18" stroke-width="2.5" stroke-linecap="round" fill="none"/></svg></button></div>';}
 echo bnav().cdrawer().'<div id="ts" aria-live="polite"></div>'.(($f=flash())?'<div id="fl" hidden data-msg="'.h($f).'"></div>':'').'<script src="'.asset('/assets/app.js').'"></script></body></html>';}
function bnav(){$u=strtok($_SERVER['REQUEST_URI'],'?');[$ci]=cartC();$n=cartQty($ci);$w=count($_SESSION['wl']??[]);
 $on=function($x)use($u){return $x?' class="on" aria-current="page"':'';};
 return '<nav class="bn" aria-label="Mobile navigation"><a'.$on(preg_match('#^/(shop\.php|category/|product/|index\.php)#',$u)&&$u!=='/').' href="/shop.php">'.ic('store').'<span>Shop</span></a><a'.$on($u==='/wishlist.php').' href="/wishlist.php">'.ic('heart').'<span>Wishlist</span><i class="bdg" data-wl-count data-n="'.$w.'">'.$w.'</i></a><a'.$on($u==='/cart.php').' href="/cart.php" data-cart-open data-cart-target data-cart-icon>'.ic('cart').'<span>Cart</span><i class="bdg" data-cart-count data-n="'.$n.'">'.$n.'</i></a><a'.$on(strpos($u,'/account')===0||$u==='/login.php').' href="'.(loggedIn()?'/account.php':'/login.php').'">'.ic('user').'<span>Account</span></a></nav>';}
function cdrawer(){[$it,$t]=cartC();return '<div class="cd" id="cd" aria-hidden="true"><div class="cd-bd" data-cd-close></div><aside class="cd-p" role="dialog" aria-modal="true" aria-label="Shopping cart"><div class="cd-grip" aria-hidden="true"></div><div class="cd-in" id="cdin">'.cartDrawerBody($it,$t).'</div></aside></div>';}


function setting($k,$d=''){static $c;if($c===null){$c=[];try{foreach(q("SELECT k,v FROM settings") as $r)$c[$r['k']]=$r['v'];}catch(Exception $e){}}return array_key_exists($k,$c)?$c[$k]:$d;}
function analyticsConfig(){$on=fn($k,$d='0')=>setting($k,$d)==='1';$ga=trim(setting('ga4_id'));$gt=trim(setting('gtm_id'));
 return['ga4'=>['enabled'=>$on('ga4_enabled')&&$ga!=='','id'=>$ga],'gtm'=>['enabled'=>$on('gtm_enabled')&&$gt!=='','id'=>$gt],
  'anonymize_ip'=>$on('ga_anonymize_ip','1'),'consent_mode'=>$on('ga_consent_mode'),'ecommerce'=>$on('ga_ecommerce','1'),'track_admin'=>$on('ga_track_admin'),'debug'=>$on('ga_debug')];}
function catcol(){try{q("SELECT image FROM categories LIMIT 1");}catch(Exception $e){try{db()->exec("ALTER TABLE categories ADD image VARCHAR(150) NULL");}catch(Exception $x){}}}
function saveCat($tmp){$i=@getimagesize($tmp);if(!$i||!in_array($i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP]))return null;
 if(!function_exists('imagewebp')||!function_exists('imagecrop'))return saveImg($tmp);$im=@imagecreatefromstring(file_get_contents($tmp));if(!$im)return null;imagepalettetotruecolor($im);
 $w=imagesx($im);$h=imagesy($im);$m=min($w,$h);$sq=imagecrop($im,['x'=>(int)(($w-$m)/2),'y'=>(int)(($h-$m)/2),'width'=>$m,'height'=>$m]);if(!$sq)return saveImg($tmp);
 $sq=imagescale($sq,600,600);$n=bin2hex(random_bytes(8)).'.webp';imagewebp($sq,__DIR__.'/uploads/'.$n,84);return $n;}

function ic($n,$c=''){static $P=[
'search'=>'<circle cx="11" cy="11" r="7.5"/><path d="m21 21-4.35-4.35"/>',
'bag'=>'<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
'heart'=>'<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
'user'=>'<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
'menu'=>'<path d="M4 6h16M4 12h16M4 18h10"/>','x'=>'<path d="M18 6 6 18M6 6l12 12"/>',
'phone'=>'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
'chev'=>'<path d="m6 9 6 6 6-6"/>','right'=>'<path d="m9 18 6-6-6-6"/>','left'=>'<path d="m15 18-6-6 6-6"/>',
'grid'=>'<rect width="7" height="7" x="3" y="3" rx="1.5"/><rect width="7" height="7" x="14" y="3" rx="1.5"/><rect width="7" height="7" x="14" y="14" rx="1.5"/><rect width="7" height="7" x="3" y="14" rx="1.5"/>',
'truck'=>'<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
'home'=>'<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
'flame'=>'<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.07-2.14-.22-4.05 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.15.43-2.29 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
'info'=>'<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
'store'=>'<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/><path d="M22 7v3a2 2 0 0 1-2 2 2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12a2 2 0 0 1-2-2V7"/>',
'cart'=>'<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
'plus'=>'<path d="M5 12h14M12 5v14"/>','minus'=>'<path d="M5 12h14"/>',
'trash'=>'<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6M14 11v6"/>',
'check'=>'<path d="M20 6 9 17l-5-5"/>','download'=>'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>','arrow'=>'<path d="M5 12h14M12 5l7 7-7 7"/>',
'lock'=>'<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
'chat'=>'<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>','shield'=>'<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
'logout'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>','userplus'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>','package'=>'<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>','eye'=>'<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>','settings'=>'<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>','mail'=>'<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>'];
return '<svg class="i '.$c.'" viewBox="0 0 24 24" aria-hidden="true">'.$P[$n].'</svg>';}
function hdr($c,$w){[$ci,$ct]=cartC();$n=cartQty($ci);$u=strtok($_SERVER['REQUEST_URI'],'?');$sq=h($_GET['q']??'');$cs=$_GET['cat']??'';
$cc=q("SELECT c.name,c.slug,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.active=1) n FROM categories c ORDER BY name")->fetchAll();ob_start();?>
<?php if(site('brand_ann_on')==='1'&&trim(annText())!==''):?><div class="ann" id="ann"><div class="wrap"><span><?=ic('truck')?><?=h(annText())?></span><button id="annx" aria-label="Close"><?=ic('x')?></button></div></div><?php endif;?>
<header class="mh"><div class="wrap hr1">
<a class="mcart" href="/cart.php" data-cart-open data-cart-target data-cart-icon aria-label="Open cart"><?=ic('cart')?><i class="bdg" data-cart-count data-n="<?=$n?>"><?=$n?></i></a>
<a class="lg" href="/" aria-label="<?=h(brandName())?> - home"><?=logoTag(false)?></a>
<div class="srw" id="srw"><form class="sr" action="/shop.php" role="search"><input name="q" value="<?=$sq?>" placeholder="Search for products" aria-label="Search" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" role="combobox" aria-expanded="false" aria-controls="ls" aria-autocomplete="list"><button type="button" class="sx" aria-label="Clear search"><?=ic('x')?></button><select name="cat" aria-label="Category"><option value="">All</option><?php foreach($cc as $x):?><option value="<?=h($x['slug'])?>" <?=$cs===$x['slug']?'selected':''?>><?=h($x['name'])?></option><?php endforeach;?></select><button aria-label="Search"><?=ic('search')?></button><div class="ls" id="ls" role="listbox" aria-label="Search suggestions" hidden></div></form></div>
<div class="ac"><a class="ab" href="/wishlist.php" aria-label="Wishlist"><?=ic('heart')?><i class="bdg" data-wl-count data-n="<?=$w?>"><?=$w?></i></a><a class="ab cartp" href="/cart.php" data-cart-open data-cart-target data-cart-icon aria-label="Open cart"><?=ic('cart')?><i class="bdg" data-cart-count data-n="<?=$n?>"><?=$n?></i><span><small>Cart</small><b data-cart-total><?=money($ct)?></b></span></a><?php if(loggedIn()):?><a class="ab acc<?=strpos($u,'/account')===0?' on':''?>" href="/account.php"><?=ic('user')?><span>My Account</span></a><?php else:?><a class="ab acc" href="/login.php"><?=ic('user')?><span>Login</span></a><a class="btn sm acc-su" href="/login.php?mode=register">Sign up</a><?php endif;?></div>
<button class="hb" id="mb" aria-label="Open menu" aria-haspopup="dialog"><?=ic('menu')?></button></div>
<div class="mn2"><div class="wrap hr2"><div class="cm"><button class="cbt" id="cbt"><?=ic('grid')?>Categories<?=ic('chev')?></button><div class="cdm"><?php foreach($cc as $x):?><a href="/category/<?=h($x['slug'])?>"><?=h($x['name'])?><small><?=$x['n']?></small></a><?php endforeach;?></div></div>
<nav class="nl"><a <?=($u==='/'||$u==='/index.php')?'class="on"':''?> href="/">Home</a><a <?=$u==='/shop.php'&&empty($_GET['flag'])?'class="on"':''?> href="/shop.php">Shop</a><a href="/shop.php?flag=hot_deal">Hot Deals</a><a href="/shop.php?flag=new_arrival">New</a><a <?=$u==='/about.php'?'class="on"':''?> href="/about.php">About</a><a <?=$u==='/contact.php'?'class="on"':''?> href="/contact.php">Contact</a></nav>
<div class="rt"><?php if(site('ct_phone')):?><a class="pill" href="<?=h(telHref(site('ct_phone')))?>"><?=ic('phone')?><?=h(phoneFmt(site('ct_phone')))?></a><?php endif;?><?php if(waOn()):?><a class="btn sm" target="_blank" rel="noopener" href="<?=h(waLink(waMsg('ct_wa_msg')))?>">WhatsApp us</a><?php endif;?></div></div></div></header>
<div class="dr" id="dr"><div class="drp" role="dialog" aria-label="Menu"><div class="drh"><?=logoTag(true)?><button class="drx" aria-label="Close menu"><?=ic('x')?></button></div><div class="drl">
<a href="/"><?=ic('home')?>Home</a><a href="/shop.php"><?=ic('store')?>Shop all</a><a href="/shop.php?flag=hot_deal"><?=ic('flame')?>Hot Deals</a>
<details><summary><?=ic('grid')?>Categories<?=ic('chev')?></summary><?php foreach($cc as $x):?><a href="/category/<?=h($x['slug'])?>"><?=h($x['name'])?><small><?=$x['n']?></small></a><?php endforeach;?></details>
<a href="/wishlist.php"><?=ic('heart')?>Wishlist<small data-wl-count data-n="<?=$w?>"><?=$w?></small></a><a href="/cart.php" data-cart-open><?=ic('cart')?>Cart<small data-cart-count data-n="<?=$n?>"><?=$n?></small></a><?php if(loggedIn()):?><a href="/account.php"><?=ic('user')?>My account</a><a href="/account.php?v=orders"><?=ic('package')?>My orders</a><form method="post" action="/account.php" class="drl-f"><?=tk()?><input type="hidden" name="act" value="logout"><button type="submit"><?=ic('logout')?>Log out</button></form><?php else:?><a href="/login.php"><?=ic('user')?>Login</a><a href="/login.php?mode=register"><?=ic('userplus')?>Create account</a><?php endif;?><a href="/about.php"><?=ic('info')?>About us</a><a href="/contact.php"><?=ic('mail')?>Contact us</a></div>
<div class="drf"><button type="button" class="pwa-b" data-pwa hidden><?=ic('download')?>Install app</button><?php if(site('ct_phone')):?><a class="pill" href="<?=h(telHref(site('ct_phone')))?>"><?=ic('phone')?><?=h(phoneFmt(site('ct_phone')))?></a><?php endif;?><?php if(waOn()):?><a class="btn" target="_blank" rel="noopener" href="<?=h(waLink(waMsg('ct_wa_msg')))?>">Chat on WhatsApp</a><?php endif;?></div></div></div>
<?php return ob_get_clean();}


/* =====================================================================
   v8: Site settings, branding & contact details (managed in Admin).
   Defaults below match the previous hardcoded values, so the site looks
   identical until an admin saves something. config.php constants are
   only used as first-run defaults.
   ===================================================================== */
function siteDef(){static $d;if($d)return $d;
 $ph=normAnyPhone(defined('PHONE')?PHONE:'')?:'254714256256';$wa=normAnyPhone(defined('WA')?WA:'')?:'254714526526';
 return $d=['brand_name'=>'Urban Source Suppliers','brand_short'=>'Urban Source','brand_tagline'=>'Home Appliances & Electronics Nairobi',
  'brand_desc'=>'Home appliances and electronics from Urban Source Suppliers, Dynamic Mall, Tom Mboya Street, Nairobi.',
  'brand_about'=>'Quality home appliances and electronics, sourced for the modern Kenyan home. Visit us at Dynamic Mall or order online.',
  'brand_logo'=>'','brand_logo_alt'=>'','brand_favicon'=>'','brand_og'=>'','brand_primary'=>'#D4AF37','brand_secondary'=>'#0B0B0B',
  'brand_ann_on'=>'1','brand_ann'=>'Free pickup at {pickup} · Delivery available',
  'ct_wa'=>$wa,'ct_wa_msg'=>'Hello {name}, I need help','ct_wa_product'=>'Hi, I am interested in: {product}','ct_wa_order'=>'Hi, I need help with my order {ref}','ct_widget_on'=>'1',
  'ct_phone'=>$ph,'ct_phone2'=>'','ct_email'=>defined('EMAIL')?EMAIL:'info@urbansourcesuppliers.com','ct_email2'=>'',
  'ct_addr'=>defined('ADDR')?ADDR:'Dynamic Mall, Tom Mboya Street, Nairobi, Kenya','ct_pickup'=>'Dynamic Mall, Tom Mboya St','ct_map_q'=>'Dynamic Mall Tom Mboya Street Nairobi','ct_map_url'=>'','ct_hours'=>'',
  'ct_fb'=>'','ct_ig'=>'','ct_tt'=>'','ct_x'=>'','ct_yt'=>''];}
/* A stored value wins (even when emptied on purpose, e.g. no second phone); required branding fields fall back to the default when blank. */
function site($k){$d=siteDef();$v=setting($k,null);if($v===null)return $d[$k]??'';if($v===''&&in_array($k,['brand_name','brand_short','brand_tagline','brand_primary','brand_secondary','brand_ann','brand_desc','brand_about'],true))return $d[$k]??'';return $v;}
function brandName(){return site('brand_name');}
function pickup(){return site('ct_pickup')?:'our store';}
function annText(){return str_replace('{pickup}',pickup(),site('brand_ann'));}
function siteUrl(){$h=preg_replace('/[^a-z0-9.\-:]/i','',(string)($_SERVER['HTTP_HOST']??''));return(isHttps()?'https':'http').'://'.$h;}
/* phones: store digits only (international, no +). '' = empty, null = invalid */
function normAnyPhone($p){$p=trim((string)$p);if($p==='')return '';$plus=strpos($p,'+')===0;$d=preg_replace('/\D+/','',$p);if($d==='')return null;
 if(!$plus&&strpos($d,'00')===0){$d=substr($d,2);$plus=true;}
 if(!$plus){if($d[0]==='0')$d='254'.substr($d,1);elseif(strlen($d)===9&&in_array($d[0],['1','2','7'],true))$d='254'.$d;}
 return preg_match('/^[1-9]\d{7,14}$/',$d)?$d:null;}
function phoneFmt($d){$d=(string)$d;if(preg_match('/^254(\d{3})(\d{3})(\d{3})$/',$d,$m))return '+254 '.$m[1].' '.$m[2].' '.$m[3];return $d!==''?'+'.$d:'';}
function telHref($d){return 'tel:+'.preg_replace('/\D+/','',(string)$d);}
/* WhatsApp: every button/link on the site goes through these three functions */
function waNum(){return preg_replace('/\D+/','',(string)site('ct_wa'));}
function waOn(){return strlen(waNum())>=8;}
function waLink($text=''){if(!waOn())return '#';return 'https://wa.me/'.waNum().($text!==''?'?text='.rawurlencode($text):'');}
function waMsg($key,$v=[]){$m=(string)site($key);$v+=['name'=>brandName()];foreach($v as $a=>$b)$m=str_replace('{'.$a.'}',(string)$b,$m);return $m;}
/* logos & icons */
function uploadOk($f){return $f!==''&&preg_match('/^[A-Za-z0-9._-]+$/',(string)$f)&&is_file(__DIR__.'/uploads/'.$f);}
function logoUrl($dark=false){$a=site('brand_logo_alt');$m=site('brand_logo');if($dark&&uploadOk($a))return['/uploads/'.$a,true];if(uploadOk($m))return['/uploads/'.$m,false];return['/assets/img/logo.webp',false];}
function logoTag($dark=false,$cls=''){[$u,$alt]=logoUrl($dark);return '<img src="'.h($u).'" alt="'.h(brandName()).'"'.(($c=trim($cls.($alt?' alt':'')))!==''?' class="'.h($c).'"':'').'>';}
function iconUrl($sz){$t=site('brand_favicon');if($t&&preg_match('/^[a-f0-9]{10}$/',$t)&&is_file(__DIR__.'/uploads/ico-'.$t.'-'.$sz.'.png'))return '/uploads/ico-'.$t.'-'.$sz.'.png';return[192=>'/assets/icons/icon-192.png',512=>'/assets/icons/icon-512.png',180=>'/assets/icons/apple-touch-icon.png'][$sz]??'/assets/icons/icon-192.png';}
/* square PNG icons (192/512/180) from one upload. Returns the token or null (needs GD). */
function saveIcons($tmp){$i=@getimagesize($tmp);if(!$i||!in_array($i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP]))return null;
 if(!function_exists('imagecreatefromstring')||!function_exists('imagepng'))return null;$d=__DIR__.'/uploads/';if(!is_dir($d)&&!@mkdir($d,0755,true))return null;
 $im=@imagecreatefromstring((string)file_get_contents($tmp));if(!$im)return null;$w=imagesx($im);$h=imagesy($im);$m=min($w,$h);$sx=(int)(($w-$m)/2);$sy=(int)(($h-$m)/2);$tok=bin2hex(random_bytes(5));
 foreach([192,512,180] as $z){$c=imagecreatetruecolor($z,$z);
  if($z===180){imagefill($c,0,0,imagecolorallocate($c,255,255,255));imagealphablending($c,true);}else{imagealphablending($c,false);imagesavealpha($c,true);imagefill($c,0,0,imagecolorallocatealpha($c,0,0,0,127));}
  imagecopyresampled($c,$im,0,0,$sx,$sy,$z,$z,$m,$m);if(!@imagepng($c,$d.'ico-'.$tok.'-'.$z.'.png'))return null;}
 return $tok;}
function dropIcons($t){if($t&&preg_match('/^[a-f0-9]{10}$/',$t))foreach([192,512,180] as $z)@unlink(__DIR__.'/uploads/ico-'.$t.'-'.$z.'.png');}
function dropUpload($f){if(uploadOk($f)&&strpos($f,'ico-')!==0)@unlink(__DIR__.'/uploads/'.$f);}
/* colour maths for the theme (hex in, hex out) */
function normHex($s){$s=ltrim(trim((string)$s),'#');if(preg_match('/^[0-9a-f]{3}$/i',$s))$s=$s[0].$s[0].$s[1].$s[1].$s[2].$s[2];return preg_match('/^[0-9a-f]{6}$/i',$s)?'#'.strtoupper($s):null;}
function hexRgb($h){$h=ltrim($h,'#');return[hexdec(substr($h,0,2)),hexdec(substr($h,2,2)),hexdec(substr($h,4,2))];}
function rgbHex($r){return sprintf('#%02X%02X%02X',max(0,min(255,(int)round($r[0]))),max(0,min(255,(int)round($r[1]))),max(0,min(255,(int)round($r[2]))));}
function mixHex($a,$b,$t){$x=hexRgb($a);$y=hexRgb($b);return rgbHex([$x[0]+($y[0]-$x[0])*$t,$x[1]+($y[1]-$x[1])*$t,$x[2]+($y[2]-$x[2])*$t]);}
function lumHex($h){$c=array_map(function($v){$v/=255;return $v<=.03928?$v/12.92:pow(($v+.055)/1.055,2.4);},hexRgb($h));return .2126*$c[0]+.7152*$c[1]+.0722*$c[2];}
function contrastHex($a,$b){$l1=lumHex($a);$l2=lumHex($b);if($l1<$l2)[$l1,$l2]=[$l2,$l1];return($l1+.05)/($l2+.05);}
function darkenTo($h,$bg,$min){for($t=.05;$t<=.95;$t+=.05){$c=mixHex($h,'#000000',$t);if(contrastHex($c,$bg)>=$min)return $c;}return '#000000';}
/* <style> override for the CSS variables in style.css. Empty (no output) while the default gold/black theme is in use. */
function brandCss(){$g=normHex(site('brand_primary'))?:'#D4AF37';$k=normHex(site('brand_secondary'))?:'#0B0B0B';if($g==='#D4AF37'&&$k==='#0B0B0B')return '';
 $rgb=fn($h)=>implode(',',hexRgb($h));$lt=mixHex($g,'#FFFFFF',.35);$k0=mixHex($k,'#000000',.45);
 $v=['--g'=>$g,'--g-rgb'=>$rgb($g),'--g2'=>darkenTo($g,'#FFFFFF',3.2),'--g-lt'=>$lt,'--g-lt-rgb'=>$rgb($lt),'--g-lt2'=>mixHex($g,'#FFFFFF',.5),'--g-dk'=>mixHex($g,'#000000',.35),'--g-ink'=>darkenTo($g,'#FFFFFF',4.5),'--g-ink2'=>darkenTo($g,'#FFFFFF',3.4),
  '--g-soft'=>mixHex($g,'#FFFFFF',.9),'--g-wash'=>mixHex($g,'#FFFFFF',.95),'--g-line'=>mixHex($g,'#FFFFFF',.6),'--on-g'=>(contrastHex($g,'#111111')>=contrastHex($g,'#FFFFFF')?'#111111':'#FFFFFF'),
  '--k'=>$k,'--k0'=>$k0,'--k0-rgb'=>$rgb($k0),'--k-hover'=>mixHex($k,'#FFFFFF',.1),'--k-glow'=>mixHex($k0,$g,.17),'--k-glow2'=>mixHex($k0,$g,.25),'--k-glow3'=>mixHex($k0,$g,.08)];
 $o='';foreach($v as $a=>$b)$o.=$a.':'.$b.';';return '<style id="brand-css">:root{'.$o.'}</style>';}

/* =====================================================================
   v9: product types (simple / variable), attributes & variations
   Tables/columns are created automatically on the first request (flag settings.schema_v9).
   Stock convention: products.stock is always "sellable units" (0 = sold out). Untracked stock is STOCK_UNLIM.
   Variable products: products.price / sale_price / price_max / stock are summaries kept in sync by recalcVariable().
   ===================================================================== */
const STOCK_UNLIM=9999;
function ensureV9(){static $d=false;if($d)return;$d=true;
 try{if(setting('schema_v9')==='1')return;q("SELECT 1 FROM products LIMIT 1");}catch(Throwable $e){return;}
 migrateV9();}
function migrateV9(){$db=db();
 $try=function($sql)use($db){try{$db->exec($sql);return true;}catch(Throwable $e){return false;}};
 $has=function($t,$c){try{q("SELECT `$c` FROM `$t` LIMIT 0");return true;}catch(Throwable $e){return false;}};
 $pc=['type'=>"VARCHAR(10) NOT NULL DEFAULT 'simple'",'sku'=>"VARCHAR(80) NULL",'short_desc'=>"VARCHAR(500) NULL",'manage_stock'=>"TINYINT NOT NULL DEFAULT 1",'stock_status'=>"VARCHAR(12) NOT NULL DEFAULT 'instock'",'low_stock'=>"INT NOT NULL DEFAULT 5",'max_qty'=>"INT NOT NULL DEFAULT 0",'meta_title'=>"VARCHAR(255) NULL",'meta_desc'=>"VARCHAR(320) NULL",'price_max'=>"DECIMAL(12,2) NULL"];
 foreach($pc as $c=>$def)if(!$has('products',$c))$try("ALTER TABLE products ADD `$c` $def");
 $e=' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
 $T=[
 ['product_attributes',"id INT AUTO_INCREMENT PRIMARY KEY,product_id INT NOT NULL,name VARCHAR(80) NOT NULL,for_variation TINYINT NOT NULL DEFAULT 1,sort INT NOT NULL DEFAULT 0,INDEX(product_id)","FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE"],
 ['product_attr_values',"id INT AUTO_INCREMENT PRIMARY KEY,attribute_id INT NOT NULL,value VARCHAR(100) NOT NULL,swatch VARCHAR(7) NULL,sort INT NOT NULL DEFAULT 0,INDEX(attribute_id)","FOREIGN KEY(attribute_id) REFERENCES product_attributes(id) ON DELETE CASCADE"],
 ['product_variations',"id INT AUTO_INCREMENT PRIMARY KEY,product_id INT NOT NULL,combo VARCHAR(255) NOT NULL,sku VARCHAR(80) NULL,price DECIMAL(12,2) NOT NULL DEFAULT 0,sale_price DECIMAL(12,2) NOT NULL DEFAULT 0,stock INT NULL,image VARCHAR(100) NULL,active TINYINT NOT NULL DEFAULT 1,sort INT NOT NULL DEFAULT 0,UNIQUE KEY pc(product_id,combo)","FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE"],
 ['product_variation_values',"variation_id INT NOT NULL,value_id INT NOT NULL,PRIMARY KEY(variation_id,value_id),INDEX(value_id)","FOREIGN KEY(variation_id) REFERENCES product_variations(id) ON DELETE CASCADE,FOREIGN KEY(value_id) REFERENCES product_attr_values(id) ON DELETE CASCADE"]];
 foreach($T as [$n,$cols,$fk]){if(!$try("CREATE TABLE IF NOT EXISTS $n($cols,$fk)$e"))$try("CREATE TABLE IF NOT EXISTS $n($cols)$e");}
 foreach(['variation_id'=>'INT NULL','sku'=>'VARCHAR(80) NULL'] as $c=>$def)if(!$has('order_items',$c))$try("ALTER TABLE order_items ADD `$c` $def");
 $ok=$has('products','price_max')&&$has('product_variations','combo')&&$has('product_variation_values','value_id')&&$has('product_attr_values','swatch')&&$has('order_items','variation_id');
 if($ok){try{$db->exec("CREATE TABLE IF NOT EXISTS settings(k VARCHAR(80) PRIMARY KEY,v TEXT)");q("DELETE FROM settings WHERE k='schema_v9'");q("INSERT INTO settings(k,v) VALUES('schema_v9','1')");}catch(Throwable $x){}}}
function vPrice($v){$s=(float)$v['sale_price'];$r=(float)$v['price'];return($s>0&&$s<$r)?$s:$r;}
function vStock($v){return $v['stock']===null?STOCK_UNLIM:max(0,(int)$v['stock']);}
/* [variation id => "Size: L, Colour: Red"] */
function varLabels(array $ids){if(!$ids)return[];$in=implode(',',array_fill(0,count($ids),'?'));
 $r=q("SELECT x.variation_id vid,a.name an,v.value val FROM product_variation_values x JOIN product_attr_values v ON v.id=x.value_id JOIN product_attributes a ON a.id=v.attribute_id WHERE x.variation_id IN($in) ORDER BY a.sort,a.id",array_values($ids))->fetchAll();
 $o=[];foreach($r as $x)$o[(int)$x['vid']][]=$x['an'].': '.$x['val'];return array_map(fn($a)=>implode(', ',$a),$o);}
/* keep the product row in step with its variations (cheapest in-stock price, price range, total stock) */
function recalcVariable($pid){
 $vs=q("SELECT * FROM product_variations WHERE product_id=? AND active=1",[$pid])->fetchAll();
 $pool=array_values(array_filter($vs,fn($v)=>(float)$v['price']>0&&vStock($v)>0));if(!$pool)$pool=array_values(array_filter($vs,fn($v)=>(float)$v['price']>0));
 if(!$pool){q("UPDATE products SET price=0,sale_price=0,price_max=NULL,stock=? WHERE id=?",[0,$pid]);return;}
 $best=null;$max=0;foreach($pool as $v){$e=vPrice($v);if($best===null||$e<vPrice($best))$best=$v;if($e>$max)$max=$e;}
 $stock=0;$unl=false;foreach($vs as $v){if($v['stock']===null)$unl=true;else $stock+=max(0,(int)$v['stock']);}
 $sale=((float)$best['sale_price']>0&&(float)$best['sale_price']<(float)$best['price'])?(float)$best['sale_price']:0;
 q("UPDATE products SET price=?,sale_price=?,price_max=?,stock=? WHERE id=?",[(float)$best['price'],$sale,$max,$unl?STOCK_UNLIM:min($stock,STOCK_UNLIM-1),$pid]);}
/* storefront data: [attributes with values, active variations] */
function productVariantData($pid){
 $attrs=q("SELECT id,name,for_variation FROM product_attributes WHERE product_id=? ORDER BY sort,id",[$pid])->fetchAll();
 foreach($attrs as &$a){$a['id']=(int)$a['id'];$a['for_variation']=(int)$a['for_variation'];$a['vals']=q("SELECT id,value v,swatch sw FROM product_attr_values WHERE attribute_id=? ORDER BY sort,id",[$a['id']])->fetchAll();foreach($a['vals'] as &$x){$x['id']=(int)$x['id'];if(!preg_match('/^#[0-9a-f]{6}$/i',(string)$x['sw']))$x['sw']='';}unset($x);}unset($a);
 $vars=q("SELECT * FROM product_variations WHERE product_id=? AND active=1 ORDER BY sort,id",[$pid])->fetchAll();$map=[];$out=[];
 if($vars){$ids=array_map(fn($v)=>(int)$v['id'],$vars);$in=implode(',',array_fill(0,count($ids),'?'));foreach(q("SELECT variation_id,value_id FROM product_variation_values WHERE variation_id IN($in)",$ids)->fetchAll() as $r)$map[(int)$r['variation_id']][]=(int)$r['value_id'];}
 foreach($vars as $v)$out[]=['id'=>(int)$v['id'],'vals'=>$map[(int)$v['id']]??[],'price'=>(float)$v['price'],'sale'=>(float)$v['sale_price'],'stock'=>$v['stock']===null?null:(int)$v['stock'],'img'=>(string)($v['image']&&uploadOk($v['image'])?$v['image']:''),'sku'=>(string)$v['sku']];
 return[$attrs,$out];}
ensureV9();
