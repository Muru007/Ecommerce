<?php require 'lib.php';
$p=q("SELECT p.*,c.name cn,c.slug cs FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.active=1",[$_GET['s']??''])->fetch();
if(!$p){http_response_code(404);top('Not found');echo '<section class="wrap sec"><h1>Product not found</h1><a class="btn" href="/shop.php">Back to shop</a></section>';bottom();exit;}
$im=q("SELECT file FROM product_images WHERE product_id=? ORDER BY id",[$p['id']])->fetchAll(PDO::FETCH_COLUMN);if(!$im)$im=[];
[$attrs,$vars]=productVariantData((int)$p['id']);
$vattrs=[];foreach($attrs as $a)if($a['for_variation']&&$a['vals'])$vattrs[]=$a;
$vr=(($p['type']??'simple')==='variable')&&$vattrs&&$vars;
$specs=array_values(array_filter($attrs,fn($a)=>$a['vals']&&(!$vr||!$a['for_variation'])));
$pr=price($p);$off=!$vr&&$pr<$p['price'];$max=(float)($p['price_max']??0);$range=$vr&&$max>$pr+0.001;$in=$p['stock']>0&&(($p['type']??'simple')!=='variable'||$vr);
$desc=trim((string)($p['meta_desc']??''))?:(trim((string)($p['short_desc']??''))?:mb_substr(strip_tags($p['description']),0,150));
$ttl=(trim((string)($p['meta_title']??''))?:$p['name']).' | Urban Source Suppliers';
$url=siteUrl().'/product/'.$p['slug'];
$ld=['@context'=>'https://schema.org','@type'=>'Product','name'=>$p['name'],'description'=>$desc,'url'=>$url];
if(!empty($p['sku']))$ld['sku']=$p['sku'];if($im)$ld['image']=array_map(fn($f)=>siteUrl().'/uploads/'.$f,$im);
$av=$in?'https://schema.org/InStock':'https://schema.org/OutOfStock';
$ld['offers']=$range?['@type'=>'AggregateOffer','priceCurrency'=>'KES','lowPrice'=>$pr,'highPrice'=>$max,'offerCount'=>count($vars),'availability'=>$av]:['@type'=>'Offer','priceCurrency'=>'KES','price'=>$pr,'availability'=>$av,'url'=>$url];
$GLOBALS['head_extra']='<link rel="canonical" href="'.h($url).'"><meta property="og:url" content="'.h($url).'"><script type="application/ld+json">'.json_encode($ld,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP).'</script>';
$ogImg=$im?siteUrl().'/uploads/'.$im[0]:'';
ob_start(function($html)use($ogImg,$pr){
 if($ogImg!==''){$html=preg_replace('~<meta property="og:image" content="[^"]*">~','<meta property="og:image" content="'.h($ogImg).'"><meta name="twitter:image" content="'.h($ogImg).'">',$html,1);}
 $html=str_replace('<meta property="og:type" content="website">','<meta property="og:type" content="product"><meta property="product:price:amount" content="'.h($pr).'"><meta property="product:price:currency" content="KES">',$html);
 return $html;});
top($ttl,$desc);?>
<?php $wl=isset($_SESSION['wl'][$p['id']]);$lim=(int)($p['max_qty']??0);$qmax=$lim>0?min((int)$p['stock'],$lim):(int)$p['stock'];?>
<section class="wrap sec pd"><div class="gal"><div class="gm"><img id="big" src="<?=h($im?'/uploads/'.$im[0]:'/assets/img/placeholder.svg')?>" alt="<?=h($p['name'])?>"><?php if($off):?><b class="tag">On offer -<?=round(100-$pr/$p['price']*100)?>%</b><?php endif;?></div><?php if(count($im)>1):?><div class="th"><?php foreach($im as $k=>$f):?><img class="<?=$k?'':'on'?>" src="/uploads/<?=h($f)?>" alt="" tabindex="0" role="button" aria-label="View image <?=$k+1?>"><?php endforeach;?></div><?php endif;?></div>
<div class="pi"><nav class="bc" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><?php if($p['cn']):?><a href="/category/<?=h($p['cs'])?>"><?=h($p['cn'])?></a><?php else:?><a href="/shop.php">Shop</a><?php endif;?></nav><h1><?=h($p['name'])?></h1>
<?php if($off):?><p class="offer-lbl">On offer</p><?php endif;?><p class="pr big<?=$off?' on-offer':''?>" id="pprice"><?=$range?money($pr).' &ndash; '.money($max):money($pr)?> <?php if($off):?><s><?=money($p['price'])?></s><em class="sv">Save <?=money($p['price']-$pr)?></em><?php endif;?></p>
<p class="stk <?=$in?'ok':'no'?>" id="pstk"><i></i><span><?php if(!$in):?>Out of stock<?php elseif($vr):?>Choose your options to see availability<?php elseif($p['stock']>=STOCK_UNLIM):?>In stock<?php else:?>In stock (<?=(int)$p['stock']?> available)<?php endif;?></span></p>
<?php if(!empty($p['sku'])&&!$vr):?><p class="sku" id="psku">SKU: <?=h($p['sku'])?></p><?php else:?><p class="sku" id="psku" hidden></p><?php endif;?>
<?php if(trim((string)($p['short_desc']??''))!==''):?><p class="sd"><?=h($p['short_desc'])?></p><?php endif;?>
<div class="ds"><?=nl2br(h($p['description']))?></div>
<?php if($specs):?><ul class="specs"><?php foreach($specs as $a):?><li><b><?=h($a['name'])?></b><span><?=h(implode(', ',array_column($a['vals'],'v')))?></span></li><?php endforeach;?></ul><?php endif;?>
<?php if($vr):?><div class="vr" id="vr"><?php foreach($vattrs as $a):?><div class="vr-g" data-attr="<?=$a['id']?>" data-name="<?=h($a['name'])?>"><div class="vr-l"><b><?=h($a['name'])?></b><span class="vr-sel"></span></div><div class="vr-o" role="radiogroup" aria-label="<?=h($a['name'])?>"><?php foreach($a['vals'] as $x):?><button type="button" class="vr-b" role="radio" aria-checked="false" data-val="<?=$x['id']?>"><?php if($x['sw']):?><i style="background:<?=h($x['sw'])?>"></i><?php endif;?><?=h($x['v'])?></button><?php endforeach;?></div></div><?php endforeach;?></div>
<script type="application/json" id="vdata"><?=json_encode(['attrs'=>array_map(fn($a)=>['id'=>$a['id'],'name'=>$a['name'],'vals'=>$a['vals']],$vattrs),'vars'=>$vars,'max'=>$lim],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><?php endif;?>
<?php if($in):?><form method="post" action="/cart.php" class="qf" data-add novalidate><?=tk()?><input type="hidden" name="act" value="add"><input type="hidden" name="id" value="<?=$p['id']?>"><?php if($vr):?><input type="hidden" name="vid" value=""><?php endif;?><div class="qs"><button type="button" data-step="-1" aria-label="Decrease quantity"><?=ic('minus')?></button><input type="number" name="qty" value="1" min="1" max="<?=$qmax?>" aria-label="Quantity" inputmode="numeric" data-max="<?=$qmax?>"><button type="button" data-step="1" aria-label="Increase quantity"><?=ic('plus')?></button></div><button type="submit" class="btn"><?=ic('cart')?><span>Add to cart</span></button><a class="wl big<?=$wl?' on':''?>" href="/wishlist.php?add=<?=$p['id']?>" data-wl="<?=$p['id']?>" role="button" aria-pressed="<?=$wl?'true':'false'?>" aria-label="Add to wishlist" title="Wishlist"><?=ic('heart')?></a></form><p class="qf-msg" role="status" aria-live="polite" hidden></p><?php else:?><p><a class="btn ghost wl-t<?=$wl?' on':''?>" href="/wishlist.php?add=<?=$p['id']?>" data-wl="<?=$p['id']?>"><?=ic('heart')?><span>Save to wishlist</span></a></p><?php endif;?>
<?php if(waOn()):?><a class="btn ghost block" target="_blank" rel="noopener" href="<?=h(waLink(waMsg('ct_wa_product',['product'=>$p['name']])))?>"><?=ic('chat')?>Ask on WhatsApp</a><?php endif;?>
<button type="button" class="btn ghost block shr-b" data-share data-url="<?=h($url)?>" data-title="<?=h($p['name'])?>" data-text="<?=h('Check out '.$p['name'].' - '.money($pr).' at '.brandName())?>" aria-haspopup="dialog" aria-expanded="false" aria-controls="shs"><svg class="i" viewBox="0 0 24 24"><path d="M4 12v7a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7"/><path d="m16 6-4-4-4 4"/><path d="M12 2v14"/></svg><span>Share product</span></button>
<ul class="perks"><li><?=ic('home')?><span><b>Free pickup</b><?=h(pickup())?></span></li><li><?=ic('truck')?><span><b>Delivery available</b>Choose at checkout</span></li><li><?=ic('shield')?><span><b>Pay on collection</b>Order now, pay at the store</span></li></ul></div></section>
<div class="shs" id="shs" aria-hidden="true"><div class="shs-bd" data-shs-close></div><div class="shs-p" role="dialog" aria-modal="true" aria-labelledby="shs-t"><div class="shs-grip" aria-hidden="true"></div>
<div class="shs-h"><h3 id="shs-t">Share this product</h3><button type="button" class="shs-x" data-shs-close aria-label="Close"><?=ic('x')?></button></div>
<div class="shs-pv"><img src="<?=h($im?'/uploads/'.$im[0]:'/assets/img/placeholder.svg')?>" alt="" width="56" height="56"><div><b><?=h($p['name'])?></b><span><?=$range?money($pr).' &ndash; '.money($max):money($pr)?></span></div></div>
<div class="shs-g">
<button type="button" class="shs-o nat" data-sh="native"><i><svg class="i" viewBox="0 0 24 24"><path d="M4 12v7a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7"/><path d="m16 6-4-4-4 4"/><path d="M12 2v14"/></svg></i><span>More apps</span></button>
<a class="shs-o wa" data-sh="whatsapp" target="_blank" rel="noopener noreferrer"><i><svg class="i" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2z"/><path class="h" transform="translate(6.6 6.4) scale(.5)" d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11 11 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.6 3.6a1 1 0 0 1-.25 1z"/></svg></i><span>WhatsApp</span></a>
<a class="shs-o fb" data-sh="facebook" target="_blank" rel="noopener noreferrer"><i><svg class="i" viewBox="0 0 24 24"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H7v4h3v8h4v-8h3l1-4h-4V8z"/></svg></i><span>Facebook</span></a>
<a class="shs-o xx" data-sh="x" target="_blank" rel="noopener noreferrer"><i><svg class="i" viewBox="0 0 24 24"><path d="M4 4l16 16M20 4 4 20"/></svg></i><span>X</span></a>
<a class="shs-o tg" data-sh="telegram" target="_blank" rel="noopener noreferrer"><i><svg class="i" viewBox="0 0 24 24"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7z"/></svg></i><span>Telegram</span></a>
<a class="shs-o em" data-sh="email"><i><svg class="i" viewBox="0 0 24 24"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="m22 6-10 7L2 6"/></svg></i><span>Email</span></a>
</div>
<div class="shs-c"><input class="shs-u" type="text" readonly value="<?=h($url)?>" aria-label="Product link" inputmode="none" autocomplete="off"><button type="button" class="shs-cp" data-sh="copy"><svg class="i" viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg><span>Copy link</span></button></div>
</div></div>
<?php $rel=q("SELECT * FROM products WHERE active=1 AND category_id<=>? AND id<>? ORDER BY RAND() LIMIT 4",[$p['category_id'],$p['id']])->fetchAll();if($rel){echo '<section class="wrap sec"><h2>Related Products</h2><div class="grid">';foreach($rel as $x)card($x);echo '</div></section>';}bottom();
