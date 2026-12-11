<?php require 'lib.php';$ok=isset($_GET['sent']);$e='';
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$n=trim((string)($_POST['name']??''));$m=trim((string)($_POST['message']??''));$em=trim((string)($_POST['email']??''));$ph=trim((string)($_POST['phone']??''));
 if(trim((string)($_POST['website']??''))!==''){header('Location: /contact.php?sent=1');exit;} /* honeypot: bots fill this hidden field */
 if(time()-(int)($_SESSION['enq_t']??0)<15)$e='Please wait a few seconds before sending another message.';
 elseif(mb_strlen($n)<2||mb_strlen($m)<5||!filter_var($em,FILTER_VALIDATE_EMAIL))$e='Please complete name, a valid email and your message.';
 else{q("INSERT INTO enquiries(name,email,phone,message) VALUES(?,?,?,?)",[mb_substr($n,0,120),mb_substr($em,0,150),mb_substr($ph,0,30),mb_substr($m,0,4000)]);$_SESSION['enq_t']=time();header('Location: /contact.php?sent=1');exit;}}
top('Contact Us | '.brandName());
$mapq=trim(site('ct_map_q'))?:site('ct_addr');?>
<section class="wrap sec cg"><div><span class="eb">Get in touch</span><h1>Contact Us</h1>
<?php foreach(['ct_phone'=>'Office','ct_phone2'=>'Phone'] as $k=>$l):if($n=site($k)):?><p><b><?=$l?>:</b> <a href="<?=h(telHref($n))?>"><?=h(phoneFmt($n))?></a></p><?php endif;endforeach;
foreach(['ct_email'=>'Email','ct_email2'=>'Email'] as $k=>$l):if($n=site($k)):?><p><b><?=$l?>:</b> <a href="mailto:<?=h($n)?>"><?=h($n)?></a></p><?php endif;endforeach;
if(site('ct_addr')!==''):?><p><b>Location:</b> <?=nl2br(h(site('ct_addr')))?></p><?php endif;
if(site('ct_hours')!==''):?><p><b>Opening hours:</b><br><?=nl2br(h(site('ct_hours')))?></p><?php endif;?>
<p class="cta-row"><?php if(waOn()):?><a class="btn" target="_blank" rel="noopener" href="<?=h(waLink(waMsg('ct_wa_msg')))?>">Chat on WhatsApp</a> <?php endif;if(site('ct_map_url')!==''):?><a class="btn ghost" target="_blank" rel="noopener" href="<?=h(site('ct_map_url'))?>">Get directions</a><?php endif;?></p>
<?php if($mapq!==''):?><iframe class="map" loading="lazy" title="Map" src="https://maps.google.com/maps?q=<?=h(urlencode($mapq))?>&amp;output=embed"></iframe><?php endif;?></div>
<form method="post" class="box"><?php if($ok)echo '<p class="ok">Thanks! We received your enquiry.</p>';if($e)echo '<p class="er">'.h($e).'</p>';?><?=tk()?><div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div><label>Name<input name="name" required maxlength="120"></label><label>Email<input name="email" type="email" required maxlength="150"></label><label>Phone<input name="phone" maxlength="30"></label><label>Message<textarea name="message" rows="5" required maxlength="4000"></textarea></label><button class="btn">Send enquiry</button></form></section><?php bottom();
