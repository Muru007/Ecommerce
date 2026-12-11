<?php if(!defined('ADM'))exit;
/* Site Settings & Branding. Everything saved here is read by the storefront through site() / brandCss() / logoTag() in lib.php. */
const BR_IMG=['brand_logo'=>['Primary logo',900],'brand_logo_alt'=>['Alternative logo',900],'brand_og'=>['Social share image',1600]];
function bv($k){return(($GLOBALS['form_err']??false)&&isset($_POST[$k]))?(string)$_POST[$k]:(string)site($k);}
function mod_post(){
 $err=[];$in=function($k){return trim((string)($_POST[$k]??''));};
 $name=$in('brand_name');$short=$in('brand_short');$tag=$in('brand_tagline');$desc=$in('brand_desc');$about=$in('brand_about');$ann=$in('brand_ann');
 if($name===''||mb_strlen($name)>80)$err[]='Enter the site name (up to 80 characters).';
 if($short===''||mb_strlen($short)>40)$err[]='Enter a short name (up to 40 characters). It is used for the app icon label and the loading screen.';
 if(mb_strlen($tag)>120)$err[]='Tagline is too long (120 characters max).';
 if(mb_strlen($desc)>300)$err[]='Meta description is too long (300 characters max).';
 if(mb_strlen($about)>400)$err[]='Footer text is too long (400 characters max).';
 if(mb_strlen($ann)>160)$err[]='Announcement text is too long (160 characters max).';
 $reset=isset($_POST['reset_colors']);
 $p=$reset?'#D4AF37':normHex($in('brand_primary'));$s=$reset?'#0B0B0B':normHex($in('brand_secondary'));
 if(!$p)$err[]='Primary colour must be a valid hex colour such as #D4AF37.';
 if(!$s)$err[]='Secondary colour must be a valid hex colour such as #0B0B0B.';
 $up=[];
 foreach(BR_IMG+['brand_favicon'=>['App icon / favicon',0]] as $k=>$m){
  $f=$_FILES[$k]??null;if(!$f||(int)($f['error']??4)===UPLOAD_ERR_NO_FILE)continue;
  if($f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])){$err[]=$m[0].': the upload failed (code '.(int)$f['error'].'). The file may be larger than the server allows.';continue;}
  if($f['size']>8*1024*1024){$err[]=$m[0].': the file is larger than 8 MB.';continue;}
  $i=@getimagesize($f['tmp_name']);if(!$i||!in_array($i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP])){$err[]=$m[0].': please upload a JPG, PNG or WebP image.';continue;}
  $up[$k]=$f['tmp_name'];
 }
 if($err){$GLOBALS['form_err']=$err;return;}
 foreach(['brand_name'=>$name,'brand_short'=>$short,'brand_tagline'=>$tag,'brand_desc'=>$desc,'brand_about'=>$about,'brand_ann'=>$ann,'brand_primary'=>$p,'brand_secondary'=>$s] as $k=>$v)saveSetting($k,$v);
 saveSetting('brand_ann_on',isset($_POST['brand_ann_on'])?'1':'0');
 $warn=[];
 foreach(BR_IMG as $k=>$m){
  $old=site($k);
  if(isset($up[$k])){$fn=saveImg($up[$k],$m[1]);if($fn){saveSetting($k,$fn);if($old!==$fn)dropUpload($old);}else $warn[]=$m[0].' could not be saved (is the uploads folder writable?).';}
  elseif(isset($_POST['rm_'.$k])){saveSetting($k,'');dropUpload($old);}
 }
 $old=site('brand_favicon');
 if(isset($up['brand_favicon'])){$t=saveIcons($up['brand_favicon']);if($t){saveSetting('brand_favicon',$t);dropIcons($old);}else $warn[]='App icon could not be created. The PHP GD image extension is required and the uploads folder must be writable.';}
 elseif(isset($_POST['rm_brand_favicon'])){saveSetting('brand_favicon','');dropIcons($old);}
 aflash($warn?'Saved, but: '.implode(' ',$warn):'Branding saved. The whole website now uses it.',$warn?'er':'ok');redir('?p=brand');
}
function br_tile($k,$title,$help,$prev,$dark=false,$square=false){
 $cur=site($k);$has=$k==='brand_favicon'?($cur&&is_file(__DIR__.'/../../uploads/ico-'.$cur.'-192.png')):uploadOk($cur);
 $src=$k==='brand_favicon'?iconUrl(192):($has?'/uploads/'.$cur:$prev);
 return '<div class="br-tile"><div class="br-prev'.($dark?' dk':'').($square?' sq':'').'"><img src="'.h($src).'" alt="" data-prev="'.h($src).'"></div><div class="br-info"><b>'.h($title).'</b><small>'.h($help).'</small>'
  .'<input type="file" name="'.$k.'" accept="image/jpeg,image/png,image/webp" data-prevfor>'
  .($has?'<label class="chk"><input type="checkbox" name="rm_'.$k.'"> Remove and use the default</label>':'<small class="br-def">Currently using the default.</small>').'</div></div>';
}
function mod_view(){
 echo pageHead('Site Settings & Branding','Change your logo, colours and identity once. The whole storefront updates automatically.',($GLOBALS['form_err']??false)?'':'<a class="btn btn-g" href="/" target="_blank" rel="noopener">View website</a>');
 foreach((array)($GLOBALS['form_err']??[]) as $e)echo '<p class="alert alert-er" role="alert">'.ai('alert').h($e).'</p>';
 $g=normHex(bv('brand_primary'))?:'#D4AF37';$k=normHex(bv('brand_secondary'))?:'#0B0B0B';
 $annOn=($GLOBALS['form_err']??false)?isset($_POST['brand_ann_on']):site('brand_ann_on')==='1';
 echo '<form method="post" enctype="multipart/form-data" class="pf" id="brandf">'.tk().'<div class="pf-main">
 <section class="card"><header class="card-h"><div><h2>Site identity</h2><p>Used in the browser tab, search results, WhatsApp/social previews, the footer and the loading screen.</p></div></header><div class="stack">
 <div class="row2"><label class="fl"><span>Site name</span><input name="brand_name" value="'.h(bv('brand_name')).'" maxlength="80" required></label><label class="fl"><span>Short name <em class="opt-t">app label &amp; loading screen</em></span><input name="brand_short" value="'.h(bv('brand_short')).'" maxlength="40" required></label></div>
 <label class="fl"><span>Tagline</span><input name="brand_tagline" value="'.h(bv('brand_tagline')).'" maxlength="120"></label>
 <label class="fl"><span>Default meta description <em class="opt-t">shown in Google results</em></span><textarea name="brand_desc" rows="2" maxlength="300">'.h(bv('brand_desc')).'</textarea></label>
 <label class="fl"><span>Footer introduction</span><textarea name="brand_about" rows="2" maxlength="400">'.h(bv('brand_about')).'</textarea></label></div></section>
 <section class="card"><header class="card-h"><div><h2>Logos &amp; icons</h2><p>PNG, JPG or WebP. Transparent PNG logos work best. Leave a field empty to keep what you have.</p></div></header><div class="stack br-tiles">'
 .br_tile('brand_logo','Primary logo','Header, mobile menu and admin sign-in. Designed for light backgrounds.','/assets/img/logo.webp')
 .br_tile('brand_logo_alt','Alternative logo','Used on dark backgrounds: footer, mobile menu and admin sidebar. If empty, the primary logo is shown on a white chip.','/assets/img/logo.webp',true)
 .br_tile('brand_favicon','App icon / favicon','Square image, at least 512&times;512. Creates the browser tab icon, home-screen icon and installed-app icon.','/assets/icons/icon-192.png',false,true)
 .br_tile('brand_og','Social share image','Shown when links are shared on WhatsApp, Facebook, etc. Best at 1200&times;630.','/assets/img/hero1.webp')
 .'</div></section>
 <section class="card"><header class="card-h"><div><h2>Announcement bar</h2><p>The thin bar above the header. Use <code>{pickup}</code> to insert your pickup location.</p></div></header><div class="stack">
 <label class="opt"><span><b>Show the announcement bar</b><small>Visitors can still dismiss it.</small></span><span class="sw"><input type="checkbox" name="brand_ann_on" '.($annOn?'checked':'').'><i></i></span></label>
 <label class="fl"><span>Message</span><input name="brand_ann" value="'.h(bv('brand_ann')).'" maxlength="160"></label></div></section></div>
 <aside class="pf-side"><section class="card"><header class="card-h"><div><h2>Theme colours</h2><p>Buttons, highlights, badges and dark panels all follow these.</p></div></header><div class="stack">
 <div class="fl"><span>Primary colour <em class="opt-t">accent: buttons &amp; highlights</em></span><div class="clr"><input type="color" id="cp" value="'.h(strtolower($g)).'" aria-label="Pick primary colour"><input name="brand_primary" id="cph" value="'.h($g).'" maxlength="7" spellcheck="false" autocomplete="off"></div></div>
 <div class="fl"><span>Secondary colour <em class="opt-t">dark base: header bar, footer, panels</em></span><div class="clr"><input type="color" id="cs" value="'.h(strtolower($k)).'" aria-label="Pick secondary colour"><input name="brand_secondary" id="csh" value="'.h($k).'" maxlength="7" spellcheck="false" autocomplete="off"></div></div>
 <div class="bpv" id="bpv" style="--pv-g:'.h($g).';--pv-k:'.h($k).'"><div class="bpv-ann">Announcement bar</div><div class="bpv-hd"><b>Your logo</b><span class="bpv-btn">Shop now</span></div><div class="bpv-bd"><span class="bpv-tag">NEW</span><p>Product name</p><p class="bpv-ac">KES 12,900</p></div><div class="bpv-ft">Footer</div></div>
 <p class="hint" id="bpvc"></p>
 <label class="chk"><input type="checkbox" name="reset_colors"> Reset to the default black &amp; gold</label></div></section></aside>
 <div class="savebar"><a class="btn btn-g" href="?p=brand">Discard changes</a><span class="grow"></span><button class="btn btn-p">'.ai('check').'<span>Save branding</span></button></div></form>';
}
