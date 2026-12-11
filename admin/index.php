<?php
define('ADM',1);
require '../lib.php';
require __DIR__.'/inc/core.php';

header('X-Frame-Options: SAMEORIGIN');header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');

function ahead($t){
 echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0b0b0b"><meta name="csrf" content="'.h(csrf()).'"><title>'.h($t).' | '.h(site('brand_short')).' Admin</title><link rel="icon" type="image/png" href="'.h(iconUrl(192)).'"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap"><link rel="stylesheet" href="'.asset('/admin/admin.css').'"></head>';
}

/* ---------- logout ---------- */
if(isset($_GET['out'])){unset($_SESSION['admin']);header('Location: index.php');exit;}

/* ---------- login ---------- */
$A=$_SESSION['admin']??null;
if(!$A){
 $er='';
 if($_SERVER['REQUEST_METHOD']==='POST'){
  chk();
  $u=q("SELECT * FROM admins WHERE email=?",[trim($_POST['email']??'')])->fetch();
  if($u&&password_verify($_POST['pass']??'',$u['pass'])){session_regenerate_id(true);$_SESSION['admin']=['id'=>$u['id'],'name'=>$u['name'],'role'=>$u['role']];header('Location: index.php');exit;}
  $er='Invalid email or password.';sleep(1);
 }
 ahead('Sign in');
 echo '<body class="lg-body"><main class="lg-card">'.logoTag(false,'lg-logo').'<h1>Welcome back</h1><p class="lg-sub">Sign in to manage your store.</p>'
  .($er?'<p class="lg-er" role="alert">'.ai('alert').h($er).'</p>':'')
  .'<form method="post">'.tk().'<label class="fl"><span>Email</span><input name="email" type="email" required autocomplete="username" autofocus></label><label class="fl"><span>Password</span><input name="pass" type="password" required autocomplete="current-password"></label><button class="btn btn-p btn-block">Sign in</button></form><a class="lg-back" href="/">&larr; Back to store</a></main></body></html>';
 exit;
}

/* ---------- routing & permissions ---------- */
$R=$A['role'];$all=['super','manager','staff'];$mg=['super','manager'];
$MODS=[
 'dash'     =>['Dashboard','dash',$all,'Overview'],
 'orders'   =>['Orders','orders',$all,'Sales'],
 'customers'=>['Customers','customers',$all,'Sales'],
 'reports'  =>['Reports','reports',$mg,'Sales'],
 'products' =>['Products','products',$mg,'Catalogue'],
 'cats'     =>['Categories','cats',$mg,'Catalogue'],
 'banners'  =>['Banners','banners',$mg,'Catalogue'],
 'enq'      =>['Enquiries','enq',$all,'Support'],
 'brand'    =>['Site Settings & Branding','brand',['super'],'System'],
 'contact'  =>['Contact & WhatsApp','contact',['super'],'System'],
 'settings' =>['Analytics & Integrations','settings',['super'],'System'],
 'admins'   =>['Admins','admins',['super'],'System'],
];
$P=$_GET['p']??'dash';
if(!isset($MODS[$P])||!in_array($R,$MODS[$P][2]))$P='dash';
$PO=$_SERVER['REQUEST_METHOD']==='POST';
/* POST bigger than post_max_size arrives empty: tell the admin instead of failing silently */
if($PO&&!$_POST&&!$_FILES&&(int)($_SERVER['CONTENT_LENGTH']??0)>0){aflash('The upload was too large for the server ('.ini_get('post_max_size').' limit). Try fewer or smaller images.','er');header('Location: '.back('/admin/?p=products'));exit;}
if($PO)chk();
catcol();ensureSchema();

/* shared image helpers used by modules */
function unlinkImg($pid){foreach(q("SELECT file FROM product_images WHERE product_id=?",[$pid])->fetchAll() as $r)@unlink(dirname(__DIR__).'/uploads/'.$r['file']);}
function upl($pid){
 /* Saves every valid uploaded image for the product (adds to existing images, never removes them). Returns [saved,failed]. */
 $ok=0;$bad=0;$f=$_FILES['images']??null;if(!$f||!is_array($f['tmp_name']))return[0,0];
 foreach($f['tmp_name'] as $k=>$t){$er=$f['error'][$k]??UPLOAD_ERR_NO_FILE;if($er===UPLOAD_ERR_NO_FILE)continue;
  if($er!==UPLOAD_ERR_OK||!is_uploaded_file($t)||$f['size'][$k]>12e6){$bad++;continue;}
  $n=saveImg($t);if($n){q("INSERT INTO product_images(product_id,file) VALUES(?,?)",[$pid,$n]);$ok++;}else $bad++;}
 return[$ok,$bad];}

require __DIR__.'/inc/'.$P.'.php';

if($PO&&function_exists('mod_post'))mod_post();
if(function_exists('mod_raw'))mod_raw();   // exports / JSON endpoints: must exit

/* ---------- layout ---------- */
$pendingOrders=(int)q("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$openEnq=(int)q("SELECT COUNT(*) FROM enquiries WHERE handled=0")->fetchColumn();
$badges=['orders'=>$pendingOrders,'enq'=>$openEnq];
$title=$MODS[$P][0];
$fl=aflashGet();
ahead($title);
echo '<body class="adm"><a class="skip" href="#main">Skip to content</a>';
echo '<div class="shell"><div class="scrim" id="scrim" hidden></div><aside class="side" id="side" aria-label="Admin navigation"><div class="side-h"><a href="?p=dash" class="side-logo">'.logoTag(true).'</a><button type="button" class="icon-b side-x" data-nav-close aria-label="Close menu">'.ai('x').'</button></div><nav class="side-n">';
$grp='';
foreach($MODS as $k=>$m){
 if(!in_array($R,$m[2]))continue;
 if($m[3]!==$grp){$grp=$m[3];echo '<span class="side-g">'.h($grp).'</span>';}
 echo '<a class="'.($k===$P?'on':'').'" href="?p='.$k.'"'.($k===$P?' aria-current="page"':'').'>'.ai($m[1]).'<span>'.h($m[0]).'</span>'.(!empty($badges[$k])?'<em class="nb">'.$badges[$k].'</em>':'').'</a>';
}
echo '</nav><div class="side-f"><a href="/" target="_blank" rel="noopener">'.ai('store').'<span>View store</span></a><div class="me"><span class="av">'.h(mb_strtoupper(mb_substr($A['name'],0,1))).'</span><div><b>'.h($A['name']).'</b><small>'.h(ucfirst($R)).'</small></div><a class="icon-b" href="?out=1" title="Sign out" aria-label="Sign out">'.ai('logout').'</a></div></div></aside>';
echo '<div class="main"><header class="top"><button type="button" class="icon-b" id="burger" aria-label="Open menu" aria-controls="side" aria-expanded="false">'.ai('menu').'</button><div class="top-t">'.h($title).'</div><div class="top-a"><a class="btn btn-g btn-sm" href="/" target="_blank" rel="noopener">'.ai('store').'<span>Store</span></a></div></header><main id="main" class="page">';
mod_view();
echo '</main></div></div><dialog id="cfm" class="cfm"><form method="dialog"><h3 id="cfm-t">Are you sure?</h3><p id="cfm-m"></p><div class="cfm-a"><button value="no" class="btn btn-g">Cancel</button><button value="yes" class="btn btn-d" id="cfm-y">Confirm</button></div></form></dialog><div id="toasts" aria-live="polite"></div>';
if($fl)echo '<div id="af" hidden data-t="'.h($fl[1]).'" data-m="'.h($fl[0]).'"></div>';
echo '<script src="'.asset('/admin/admin.js').'"></script></body></html>';
