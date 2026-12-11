<?php if(!defined('ADM'))exit;
/* Analytics & Integrations. Stores configuration only; the storefront reads it later through analyticsConfig() in lib.php. */
const GA_FIELDS_BOOL=['ga4_enabled','gtm_enabled','ga_anonymize_ip','ga_consent_mode','ga_ecommerce','ga_track_admin','ga_debug'];
function mod_post(){
 $err=[];
 $ga=strtoupper(trim($_POST['ga4_id']??''));$gtm=strtoupper(trim($_POST['gtm_id']??''));
 if($ga!==''&&!preg_match('/^G-[A-Z0-9]{6,12}$/',$ga))$err[]='Measurement ID must look like G-XXXXXXXXXX.';
 if($gtm!==''&&!preg_match('/^GTM-[A-Z0-9]{4,10}$/',$gtm))$err[]='Container ID must look like GTM-XXXXXXX.';
 if(isset($_POST['ga4_enabled'])&&$ga==='')$err[]='Enter a Measurement ID before enabling Google Analytics 4.';
 if(isset($_POST['gtm_enabled'])&&$gtm==='')$err[]='Enter a Container ID before enabling Google Tag Manager.';
 $secret=trim($_POST['ga_api_secret']??'');
 if($secret!==''&&!preg_match('/^[A-Za-z0-9_\-]{8,64}$/',$secret))$err[]='API secret contains unexpected characters.';
 if($err){$GLOBALS['form_err']=$err;return;}
 saveSetting('ga4_id',$ga);saveSetting('gtm_id',$gtm);
 foreach(GA_FIELDS_BOOL as $k)saveSetting($k,isset($_POST[$k])?'1':'0');
 if(isset($_POST['clear_secret']))saveSetting('ga_api_secret','');elseif($secret!=='')saveSetting('ga_api_secret',$secret);
 aflash('Analytics settings saved.');redir('?p=settings');
}
function sv($k,$d=''){return $GLOBALS['form_err']??false?($_POST[$k]??$d):setting($k,$d);}
function sb($k,$d='0'){return ($GLOBALS['form_err']??false)?isset($_POST[$k]):setting($k,$d)==='1';}
function toggle($k,$title,$help,$d='0'){return '<label class="opt"><span><b>'.h($title).'</b><small>'.h($help).'</small></span><span class="sw"><input type="checkbox" name="'.$k.'" '.(sb($k,$d)?'checked':'').'><i></i></span></label>';}
function mod_view(){
 $cfg=analyticsConfig();$hasSecret=setting('ga_api_secret')!=='';
 echo pageHead('Analytics & Integrations','Prepare Google Analytics 4 and Google Tag Manager. Nothing is added to the storefront yet.');
 foreach((array)($GLOBALS['form_err']??[]) as $e)echo '<p class="alert alert-er" role="alert">'.ai('alert').h($e).'</p>';
 echo '<div class="alert alert-info">'.ai('info').'<span><b>Phase 1: configuration only.</b> Settings saved here are stored safely and exposed to the storefront through <code>analyticsConfig()</code>, ready for the integration phase.</span></div>';
 echo '<div class="stats"><div class="stat"><small>Google Analytics 4</small><b class="sm">'.($cfg['ga4']['enabled']?badge('Enabled','green'):($cfg['ga4']['id']?badge('Configured, off','amber'):badge('Not configured','gray'))).'</b></div><div class="stat"><small>Tag Manager</small><b class="sm">'.($cfg['gtm']['enabled']?badge('Enabled','green'):($cfg['gtm']['id']?badge('Configured, off','amber'):badge('Not configured','gray'))).'</b></div><div class="stat"><small>Storefront output</small><b class="sm">'.badge('Not active yet','gray').'</b></div></div>';
 echo '<form method="post" class="od-grid">'.tk().'<div class="od-main">
 <section class="card"><header class="card-h"><div><h2>Google Analytics 4</h2><p>Find the ID under Admin &rsaquo; Data streams in Google Analytics.</p></div></header><div class="stack">'
 .toggle('ga4_enabled','Enable Google Analytics 4','Turns tracking on once the integration phase ships.')
 .'<label class="fl"><span>Measurement ID</span><input name="ga4_id" value="'.h(sv('ga4_id')).'" placeholder="G-XXXXXXXXXX" maxlength="20" autocomplete="off" spellcheck="false"></label>
 <label class="fl"><span>Measurement Protocol API secret <em class="opt-t">optional, for server-side events</em></span><input type="password" name="ga_api_secret" placeholder="'.($hasSecret?'••••••••  (saved — leave blank to keep)':'Not set').'" autocomplete="new-password">'.($hasSecret?'<label class="chk"><input type="checkbox" name="clear_secret"> Remove the saved secret</label>':'').'</label></div></section>
 <section class="card"><header class="card-h"><div><h2>Google Tag Manager</h2><p>Use GTM instead of, or alongside, direct GA4 tagging.</p></div></header><div class="stack">'
 .toggle('gtm_enabled','Enable Google Tag Manager','Loads your container on storefront pages.')
 .'<label class="fl"><span>Container ID</span><input name="gtm_id" value="'.h(sv('gtm_id')).'" placeholder="GTM-XXXXXXX" maxlength="16" autocomplete="off" spellcheck="false"></label></div></section></div>
 <aside class="od-side"><section class="card"><header class="card-h"><div><h2>Tracking options</h2></div></header><div class="stack">'
 .toggle('ga_anonymize_ip','Anonymise IP addresses','Recommended for privacy compliance.','1')
 .toggle('ga_consent_mode','Wait for cookie consent','Only fire tags after the visitor accepts.')
 .toggle('ga_ecommerce','E-commerce events','Product views, add to cart, checkout and purchase.','1')
 .toggle('ga_track_admin','Track admin pages','Off keeps staff visits out of your data.')
 .toggle('ga_debug','Debug mode','Sends events to the GA4 DebugView.')
 .'</div></section><button class="btn btn-p btn-block">'.ai('check').'Save settings</button></aside></form>';
}
