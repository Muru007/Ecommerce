<?php if(!defined('ADM'))exit;
/* Contact & WhatsApp. One source of truth for every phone, email, address and WhatsApp link on the storefront. */
function cv($k){return(($GLOBALS['form_err']??false)&&isset($_POST[$k]))?(string)$_POST[$k]:(string)site($k);}
function cleanUrl($u){$u=trim((string)$u);if($u==='')return '';if(!preg_match('#^https?://#i',$u))$u='https://'.$u;return(filter_var($u,FILTER_VALIDATE_URL)&&mb_strlen($u)<=300)?$u:null;}
function mod_post(){
 $err=[];$in=function($k){return trim((string)($_POST[$k]??''));};$o=[];
 $wa=normAnyPhone($in('ct_wa'));if($wa===null)$err[]='WhatsApp number is not valid. Use a format like 0714 526 526 or +254 714 526 526.';else $o['ct_wa']=$wa;
 foreach(['ct_phone'=>'Main phone','ct_phone2'=>'Second phone'] as $k=>$l){$v=normAnyPhone($in($k));if($v===null)$err[]=$l.' number is not valid. Use a format like 0714 256 256 or +254 714 256 256.';else $o[$k]=$v;}
 foreach(['ct_email'=>'Main email','ct_email2'=>'Second email'] as $k=>$l){$v=$in($k);if($v!==''&&(!filter_var($v,FILTER_VALIDATE_EMAIL)||mb_strlen($v)>150))$err[]=$l.' is not a valid email address.';$o[$k]=$v;}
 foreach(['ct_wa_msg'=>'WhatsApp greeting','ct_wa_product'=>'Product enquiry message','ct_wa_order'=>'Order help message'] as $k=>$l){$v=$in($k);if($v===''||mb_strlen($v)>300)$err[]=$l.' is required (300 characters max).';$o[$k]=$v;}
 foreach(['ct_addr'=>[300,'Address'],'ct_pickup'=>[80,'Pickup location'],'ct_map_q'=>[200,'Map search text'],'ct_hours'=>[300,'Opening hours']] as $k=>$m){$v=$in($k);if(mb_strlen($v)>$m[0])$err[]=$m[1].' is too long ('.$m[0].' characters max).';$o[$k]=$v;}
 foreach(['ct_map_url'=>'Directions link','ct_fb'=>'Facebook link','ct_ig'=>'Instagram link','ct_tt'=>'TikTok link','ct_x'=>'X (Twitter) link','ct_yt'=>'YouTube link'] as $k=>$l){$v=cleanUrl($in($k));if($v===null)$err[]=$l.' is not a valid web address.';else $o[$k]=$v;}
 if(($o['ct_pickup']??'')==='')$err[]='Enter a pickup location (for example "Dynamic Mall, Tom Mboya St"). It is shown in the announcement bar and at checkout.';
 if($err){$GLOBALS['form_err']=$err;return;}
 foreach($o as $k=>$v)saveSetting($k,$v);
 saveSetting('ct_widget_on',isset($_POST['ct_widget_on'])?'1':'0');
 aflash('Contact details saved. Every page, WhatsApp button and enquiry link now uses them.');redir('?p=contact');
}
function ct_in($k,$label,$ph='',$max=150,$help=''){return '<label class="fl"><span>'.h($label).($help?' <em class="opt-t">'.h($help).'</em>':'').'</span><input name="'.$k.'" value="'.h(k_show($k)).'" placeholder="'.h($ph).'" maxlength="'.$max.'" autocomplete="off"></label>';}
function k_show($k){$v=cv($k);if(in_array($k,['ct_wa','ct_phone','ct_phone2'],true)&&!($GLOBALS['form_err']??false)&&$v!=='')return phoneFmt($v);return $v;}
function mod_view(){
 echo pageHead('Contact & WhatsApp','Update a number or link once and every page, button and widget on the website follows.',($GLOBALS['form_err']??false)?'':'<a class="btn btn-g" href="/contact.php" target="_blank" rel="noopener">View contact page</a>');
 foreach((array)($GLOBALS['form_err']??[]) as $e)echo '<p class="alert alert-er" role="alert">'.ai('alert').h($e).'</p>';
 $wOn=($GLOBALS['form_err']??false)?isset($_POST['ct_widget_on']):site('ct_widget_on')==='1';
 $wa=preg_replace('/\D+/','',(string)site('ct_wa'));
 echo '<form method="post" class="pf" id="contactf">'.tk().'<div class="pf-main">
 <section class="card"><header class="card-h"><div><h2>WhatsApp</h2><p>Powers the header and menu buttons, the floating help widget, product &ldquo;Ask on WhatsApp&rdquo; links, WhatsApp checkout and order-help links. Leave the number empty to hide WhatsApp everywhere.</p></div></header><div class="stack">'
 .ct_in('ct_wa','WhatsApp number','0714 526 526 or +254 714 526 526',30,'with country code, or a Kenyan 07/01 number')
 .($wa&&!($GLOBALS['form_err']??false)?'<p class="hint">Customers will chat with <b>'.h(phoneFmt($wa)).'</b>. <a href="https://wa.me/'.h($wa).'" target="_blank" rel="noopener">Test this link</a></p>':'')
 .ct_in('ct_wa_msg','General greeting message','Hello {name}, I need help',300,'{name} = site name')
 .ct_in('ct_wa_product','Product enquiry message','Hi, I am interested in: {product}',300,'{product} = product name')
 .ct_in('ct_wa_order','Order help message','Hi, I need help with my order {ref}',300,'{ref} = order number')
 .'<label class="opt"><span><b>Show the floating help button</b><small>The round button at the bottom-right of every page (call &amp; WhatsApp).</small></span><span class="sw"><input type="checkbox" name="ct_widget_on" '.($wOn?'checked':'').'><i></i></span></label></div></section>
 <section class="card"><header class="card-h"><div><h2>Phone &amp; email</h2><p>Shown in the header, menu, footer and contact page. Phone numbers become tap-to-call links automatically.</p></div></header><div class="stack">
 <div class="row2">'.ct_in('ct_phone','Main phone','0714 256 256',30).ct_in('ct_phone2','Second phone','Optional',30).'</div>
 <div class="row2">'.ct_in('ct_email','Main email','info@yourshop.com',150).ct_in('ct_email2','Second email','Optional',150).'</div></div></section>
 <section class="card"><header class="card-h"><div><h2>Address &amp; location</h2><p>Shown in the footer, About and Contact pages, and the map.</p></div></header><div class="stack">
 <label class="fl"><span>Full address</span><textarea name="ct_addr" rows="2" maxlength="300">'.h(cv('ct_addr')).'</textarea></label>
 '.ct_in('ct_pickup','Pickup location (short)','Dynamic Mall, Tom Mboya St',80,'announcement bar, product pages, checkout').'
 '.ct_in('ct_map_q','Map search text','Dynamic Mall Tom Mboya Street Nairobi',200,'what the embedded map looks up').'
 '.ct_in('ct_map_url','Directions link','https://maps.app.goo.gl/...',300,'optional &ldquo;Get directions&rdquo; button').'
 <label class="fl"><span>Opening hours <em class="opt-t">optional</em></span><textarea name="ct_hours" rows="3" maxlength="300" placeholder="Mon–Sat 8:00am–6:00pm">'.h(cv('ct_hours')).'</textarea></label></div></section></div>
 <aside class="pf-side"><section class="card"><header class="card-h"><div><h2>Social links</h2><p>Shown in the footer when filled in.</p></div></header><div class="stack">'
 .ct_in('ct_fb','Facebook','facebook.com/yourpage',300).ct_in('ct_ig','Instagram','instagram.com/yourshop',300).ct_in('ct_tt','TikTok','tiktok.com/@yourshop',300).ct_in('ct_x','X (Twitter)','x.com/yourshop',300).ct_in('ct_yt','YouTube','youtube.com/@yourshop',300)
 .'</div></section><section class="card"><header class="card-h"><div><h2>Where this appears</h2></div></header><div class="stack"><p class="hint">Header &amp; mobile menu &middot; footer &middot; floating help button &middot; Contact, About, Product, Cart and Checkout pages &middot; order confirmation &middot; My Account &middot; admin &ldquo;WhatsApp customer&rdquo; messages.</p></div></section></aside>
 <div class="savebar"><a class="btn btn-g" href="?p=contact">Discard changes</a><span class="grow"></span><button class="btn btn-p">'.ai('check').'<span>Save contact details</span></button></div></form>';
}
