<?php require 'lib.php';
/* ---------- logout (POST) ---------- */
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['act']??'')==='logout'){chk();custLogout();flash('You have been logged out.');header('Location: /');exit;}
$cu=requireCustomer();$cid=(int)$cu['id'];
$V=['overview'=>'Overview','orders'=>'My Orders','wishlist'=>'Wishlist','profile'=>'Account Details'];
$v=$_GET['v']??'overview';if($v==='order')$v='orders';if(!isset($V[$v]))$v='overview';
$err=[];$ok='';

/* ---------- profile / password updates ---------- */
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$act=$_POST['act']??'';$v='profile';
 if($act==='profile'){
  $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$phone=trim($_POST['phone']??'');$cur=(string)($_POST['cur']??'');
  $ph=normPhone($phone);
  if(mb_strlen($name)>120)$err['name']='Name is too long.';
  if(!$ph)$err['phone']='Enter a valid phone number, e.g. 0712 345 678.';
  if($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150))$err['email']='Enter a valid email address or leave it blank.';
  if($ph&&$ph!==$cu['phone']){
   if($cur==='')$err['cur']='Enter your current password to change your phone number.';
   elseif(!password_verify($cur,$cu['pass']))$err['cur']='Current password is incorrect.';
   elseif(q("SELECT 1 FROM customers WHERE phone=? AND id<>?",[$ph,$cid])->fetchColumn())$err['phone']='This phone number is already used by another account.';}
  if($email!==''&&!isset($err['email'])&&q("SELECT 1 FROM customers WHERE email=? AND id<>?",[$email,$cid])->fetchColumn())$err['email']='This email is already used by another account.';
  if(!$err){try{q("UPDATE customers SET name=?,email=?,phone=? WHERE id=?",[$name!==''?$name:null,$email!==''?$email:null,$ph,$cid]);$ok='Your details have been updated.';$cu=q("SELECT * FROM customers WHERE id=?",[$cid])->fetch();}
   catch(Exception $x){$err['phone']='That phone number or email is already in use.';}}
  else{$cu['name']=$name;$cu['email']=$email;}
 }elseif($act==='password'){
  $cur=(string)($_POST['cur2']??'');$n1=(string)($_POST['new']??'');$n2=(string)($_POST['new2']??'');
  if(!password_verify($cur,$cu['pass']))$err['cur2']='Current password is incorrect.';
  elseif($m=pwErr($n1))$err['new']=$m;
  elseif($n1!==$n2)$err['new2']='The two passwords do not match.';
  if(!$err){$h=password_hash($n1,PASSWORD_DEFAULT);q("UPDATE customers SET pass=? WHERE id=?",[$h,$cid]);q("DELETE FROM customer_tokens WHERE customer_id=?",[$cid]);rememberClear(true);
   $cu['pass']=$h;$_SESSION['cpv']=pwv($cu);session_regenerate_id(true);$ok='Password changed. You have been signed out of other devices.';}
 }
}
function fe2($e,$k){return isset($e[$k])?'<small class="fe" role="alert">'.h($e[$k]).'</small>':'';}
function sbadge($s){$t=['pending'=>'amber','confirmed'=>'blue','out_for_delivery'=>'violet','ready_for_collection'=>'teal','completed'=>'green','cancelled'=>'red'][$s]??'gray';return '<span class="ob ob-'.$t.'">'.h(statusLabel($s)).'</span>';}
function pbadge($s){return '<span class="ob ob-'.($s==='paid'?'green':'gray').'">'.($s==='paid'?'Paid':'Unpaid').'</span>';}
function orderCard($o,$n){$u='/account.php?v=orders&ref='.rawurlencode($o['ref']);
 return '<a class="oc" href="'.h($u).'"><div class="oc-t"><b>#'.h($o['ref']).'</b>'.sbadge($o['status']).'</div><div class="oc-m"><span>'.h(date('d M Y',strtotime($o['created_at']))).'</span><span>'.(int)$n.' item'.($n==1?'':'s').'</span><span>'.h(methodLabel($o['method'])).'</span></div><div class="oc-b"><b>'.money($o['total']).'</b><span>View details '.ic('right').'</span></div></a>';}
function tracker($o){$flow=orderFlow($o['method']);
 if($o['status']==='cancelled')return '<div class="trk-x">'.ic('x').'<span>This order was cancelled. Contact us if you have any questions.</span></div>';
 $i=array_search($o['status'],$flow,true);if($i===false)$i=0;$h='<ol class="trk" style="--n:'.count($flow).'">';
 foreach($flow as $k=>$s)$h.='<li class="'.($k<$i?'done':($k===$i?'cur':'')).'"><i>'.($k<=$i?ic('check'):'').'</i><span>'.h(statusLabel($s)).'</span></li>';
 return $h.'</ol>';}
$counts=['orders'=>0,'active'=>0];
$counts['orders']=(int)q("SELECT COUNT(*) FROM orders WHERE customer_id=?",[$cid])->fetchColumn();
$counts['active']=(int)q("SELECT COUNT(*) FROM orders WHERE customer_id=? AND status NOT IN('completed','cancelled')",[$cid])->fetchColumn();
if($v==='wishlist')wlLoad($cid);
$wlc=count($_SESSION['wl']??[]);
$label=trim((string)$cu['name'])!==''?$cu['name']:showPhone($cu['phone']);
top('My Account | Urban Source Suppliers','Manage your orders, wishlist and details.','nocd');
echo '<section class="wrap sec acct"><div class="acct-hd"><span class="eb">My account</span><h1>Hello, '.h(trim((string)$cu['name'])!==''?explode(' ',trim($cu['name']))[0]:'there').'</h1><p>'.h(showPhone($cu['phone'])).($cu['email']?' &middot; '.h($cu['email']):'').'</p></div>';
echo '<nav class="acct-nav" aria-label="Account sections">';
$ic=['overview'=>'home','orders'=>'package','wishlist'=>'heart','profile'=>'settings'];
foreach($V as $k=>$l)echo '<a class="'.($v===$k?'on':'').'" href="/account.php'.($k==='overview'?'':'?v='.$k).'"'.($v===$k?' aria-current="page"':'').'>'.ic($ic[$k]).'<span>'.h($l).'</span>'.($k==='wishlist'&&$wlc?'<em>'.$wlc.'</em>':'').($k==='orders'&&$counts['active']?'<em>'.$counts['active'].'</em>':'').'</a>';
echo '<form method="post" action="/account.php">'.tk().'<input type="hidden" name="act" value="logout"><button type="submit">'.ic('logout').'<span>Log out</span></button></form></nav><div class="acct-main">';

/* ================= overview ================= */
if($v==='overview'){
 echo '<div class="acct-kp"><a href="/account.php?v=orders"><b>'.$counts['active'].'</b><small>Current orders</small></a><a href="/account.php?v=orders&amp;tab=history"><b>'.$counts['orders'].'</b><small>Total orders</small></a><a href="/account.php?v=wishlist"><b>'.$wlc.'</b><small>Saved items</small></a></div>';
 $rec=q("SELECT o.*,(SELECT COALESCE(SUM(qty),0) FROM order_items WHERE order_id=o.id) n FROM orders o WHERE customer_id=? ORDER BY o.id DESC LIMIT 3",[$cid])->fetchAll();
 echo '<div class="sh"><div><h2>Recent orders</h2></div>'.($rec?'<a class="ln" href="/account.php?v=orders">View all &rarr;</a>':'').'</div>';
 if($rec){echo '<div class="ol">';foreach($rec as $o)echo orderCard($o,$o['n']);echo '</div>';}
 else echo '<div class="empty"><div class="cd-ei">'.ic('package').'</div><h2>No orders yet</h2><p>When you place an order while logged in, you can track it here.</p><a class="btn" href="/shop.php">Start shopping</a></div>';
}

/* ================= orders ================= */
if($v==='orders'){
 $ref=trim($_GET['ref']??'');
 if($ref!==''){
  $o=q("SELECT * FROM orders WHERE ref=? AND customer_id=?",[$ref,$cid])->fetch();
  if(!$o){echo '<div class="empty"><div class="cd-ei">'.ic('package').'</div><h2>Order not found</h2><p>We could not find that order on your account.</p><a class="btn" href="/account.php?v=orders">Back to my orders</a></div>';}
  else{$it=q("SELECT oi.*,(SELECT file FROM product_images WHERE product_id=oi.product_id ORDER BY id LIMIT 1) f,(SELECT slug FROM products WHERE id=oi.product_id) slug FROM order_items oi WHERE order_id=?",[$o['id']])->fetchAll();
   echo '<a class="ln back" href="/account.php?v=orders">&larr; All orders</a><div class="od"><div class="od-h"><div><span class="eb">Order</span><h2>#'.h($o['ref']).'</h2><p>Placed '.h(date('d M Y, H:i',strtotime($o['created_at']))).'</p></div><div class="od-bs">'.sbadge($o['status']).pbadge($o['pay_status']).'</div></div>';
   echo '<div class="box od-t"><h3>Order status</h3>'.tracker($o).'</div>';
   echo '<div class="box"><h3>Items</h3><div class="odi">';
   foreach($it as $i){$img=$i['f']?'/uploads/'.$i['f']:'/assets/img/placeholder.svg';$tag=$i['slug']?'a href="/product/'.h($i['slug']).'"':'span';$tg=$i['slug']?'a':'span';
    echo '<div class="odr"><'.$tag.' class="odr-im"><img src="'.h($img).'" alt="" loading="lazy"></'.$tg.'><div class="odr-n"><b>'.h($i['name']).'</b><small>'.money($i['price']).' &times; '.(int)$i['qty'].'</small></div><b class="odr-t">'.money($i['price']*$i['qty']).'</b></div>';}
   echo '</div><div class="row2 tt"><span>Total</span><b>'.money($o['total']).'</b></div></div>';
   echo '<div class="box"><h3>Details</h3><dl class="odd"><dt>Order option</dt><dd>'.h(methodLabel($o['method'])).'</dd><dt>Payment</dt><dd>'.pbadge($o['pay_status']).($o['method']==='cod'?' <small>Pay at the store on collection</small>':'').'</dd><dt>Contact</dt><dd>'.h($o['name']).' &middot; '.h($o['phone']).'</dd>'.($o['address']?'<dt>Address</dt><dd>'.nl2br(h($o['address'])).'</dd>':'').($o['notes']?'<dt>Notes</dt><dd>'.nl2br(h($o['notes'])).'</dd>':'').'</dl></div>';
   echo (waOn()?'<a class="btn ghost block" target="_blank" rel="noopener" href="'.h(waLink(waMsg('ct_wa_order',['ref'=>$o['ref']]))).'">'.ic('chat').'Ask about this order on WhatsApp</a>':'').'</div>';}
 }else{
  $tab=($_GET['tab']??'current')==='history'?'history':'current';
  $cond=$tab==='history'?"status IN('completed','cancelled')":"status NOT IN('completed','cancelled')";
  $rows=q("SELECT o.*,(SELECT COALESCE(SUM(qty),0) FROM order_items WHERE order_id=o.id) n FROM orders o WHERE customer_id=? AND $cond ORDER BY o.id DESC LIMIT 100",[$cid])->fetchAll();
  $hist=$counts['orders']-$counts['active'];
  echo '<div class="acct-tabs" role="tablist"><a role="tab" class="'.($tab==='current'?'on':'').'" href="/account.php?v=orders">Current <em>'.$counts['active'].'</em></a><a role="tab" class="'.($tab==='history'?'on':'').'" href="/account.php?v=orders&amp;tab=history">History <em>'.$hist.'</em></a></div>';
  if($rows){echo '<div class="ol">';foreach($rows as $o)echo orderCard($o,$o['n']);echo '</div>';}
  else echo '<div class="empty"><div class="cd-ei">'.ic('package').'</div><h2>'.($tab==='history'?'No past orders':'No current orders').'</h2><p>'.($tab==='history'?'Completed and cancelled orders will appear here.':'Orders you place while logged in will appear here so you can track them.').'</p><a class="btn" href="/shop.php">Browse products</a></div>';
 }
}

/* ================= wishlist ================= */
if($v==='wishlist'){
 $ids=array_keys($_SESSION['wl']??[]);$shown=0;$out='';
 foreach($ids as $i){$p=q("SELECT * FROM products WHERE id=? AND active=1",[$i])->fetch();if($p){ob_start();card($p);$out.=ob_get_clean();$shown++;}}
 echo '<div class="sh"><div><h2>Your wishlist</h2></div><span class="cnt">'.$shown.' saved</span></div><div id="wlp">';
 if($shown)echo '<div class="grid" id="wlg">'.$out.'</div>';
 echo '<div class="empty" id="wle"'.($shown?' hidden':'').'><div class="cd-ei">'.ic('heart').'</div><h2>Nothing saved yet</h2><p>Tap the heart on any product to keep it here. Your wishlist is saved to your account.</p><a class="btn" href="/shop.php">Discover products</a></div></div>';
}

/* ================= profile ================= */
if($v==='profile'){
 if($ok)echo '<p class="ok-b" role="status">'.ic('check').h($ok).'</p>';
 echo '<div class="pf"><form method="post" action="/account.php?v=profile" class="box" novalidate>'.tk().'<input type="hidden" name="act" value="profile"><h3>Account details</h3>';
 echo '<label class="af">Name <em class="op">Optional</em><span class="inp'.(isset($err['name'])?' bad':'').'">'.ic('user').'<input name="name" value="'.h($cu['name']).'" autocomplete="name" placeholder="Your name"></span>'.fe2($err,'name').'</label>';
 echo '<label class="af">Phone number <em class="rq">Required</em><span class="inp'.(isset($err['phone'])?' bad':'').'">'.ic('phone').'<input name="phone" type="tel" inputmode="tel" value="'.h(isset($_POST['phone'])?$_POST['phone']:showPhone($cu['phone'])).'" autocomplete="tel" required></span>'.fe2($err,'phone').'<small class="hint">You log in with this number. Changing it needs your current password.</small></label>';
 echo '<label class="af">Email address <em class="op">Optional</em><span class="inp'.(isset($err['email'])?' bad':'').'">'.ic('mail').'<input name="email" type="email" inputmode="email" value="'.h($cu['email']).'" autocomplete="email" placeholder="you@example.com"></span>'.fe2($err,'email').'</label>';
 echo '<label class="af">Current password <em class="op">Only if changing phone</em><span class="inp'.(isset($err['cur'])?' bad':'').'">'.ic('lock').'<input name="cur" type="password" autocomplete="current-password"><button type="button" class="pw-t" data-pw aria-label="Show password">'.ic('eye').'</button></span>'.fe2($err,'cur').'</label>';
 echo '<button class="btn" type="submit">Save changes</button></form>';
 echo '<form method="post" action="/account.php?v=profile" class="box" novalidate>'.tk().'<input type="hidden" name="act" value="password"><h3>Change password</h3>';
 foreach([['cur2','Current password','current-password'],['new','New password (8+ characters)','new-password'],['new2','Confirm new password','new-password']] as [$k,$l,$ac])
  echo '<label class="af">'.$l.' <em class="rq">Required</em><span class="inp'.(isset($err[$k])?' bad':'').'">'.ic('lock').'<input name="'.$k.'" type="password" autocomplete="'.$ac.'" required><button type="button" class="pw-t" data-pw aria-label="Show password">'.ic('eye').'</button></span>'.fe2($err,$k).'</label>';
 echo '<button class="btn" type="submit">Update password</button></form></div>';
}
echo '</div></section>';bottom();
