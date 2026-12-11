<?php require __DIR__.'/lib.php';
/* PWA manifest generated from Admin > Site Settings & Branding (name, colours, app icon). */
header('Content-Type: application/manifest+json; charset=utf-8');header('Cache-Control: no-cache');
$i=iconUrl(192);$custom=($i!=='/assets/icons/icon-192.png');
$icons=[['src'=>$i,'sizes'=>'192x192','type'=>'image/png','purpose'=>'any'],['src'=>iconUrl(512),'sizes'=>'512x512','type'=>'image/png','purpose'=>'any']];
if(!$custom)$icons[]=['src'=>'/assets/icons/icon-maskable-512.png','sizes'=>'512x512','type'=>'image/png','purpose'=>'maskable'];
$sc=[];foreach(['Shop'=>'/shop.php','Wishlist'=>'/wishlist.php','Cart'=>'/cart.php'] as $n=>$u)$sc[]=['name'=>$n,'url'=>$u,'icons'=>[['src'=>$i,'sizes'=>'192x192']]];
echo json_encode(['name'=>brandName(),'short_name'=>site('brand_short'),'description'=>site('brand_desc'),'id'=>'/','start_url'=>'/?source=pwa','scope'=>'/','display'=>'standalone','orientation'=>'portrait-primary','background_color'=>'#ffffff','theme_color'=>site('brand_secondary'),'categories'=>['shopping'],'icons'=>$icons,'shortcuts'=>$sc],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
