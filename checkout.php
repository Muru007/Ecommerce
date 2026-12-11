<?php require 'lib.php';
[$it,$t]=cartItems();if(!$it){header('Location: /cart.php');exit;}
$M=['whatsapp'=>'Order via WhatsApp','delivery'=>'Delivery to my location','collection'=>'Store collection ('.pickup().')','cod'=>'Cash on collection (pay at the store)'];if(!waOn())unset($M['whatsapp']);
$v=['name'=>'','phone'=>'','email'=>'','method'=>array_key_first($M),'address'=>'','notes'=>''];$e=[];$cu=customer();if($cu){$v['name']=(string)$cu['name'];$v['phone']=showPhone($cu['phone']);$v['email']=(string)$cu['email'];}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();foreach($v as $k=>$_)$v[$k]=trim($_POST[$k]??'');
 if(strlen($v['name'])<3)$e[]='Please enter your full name.';
 if(!preg_match('/^\+?[0-9 ]{9,15}$/',$v['phone']))$e[]='Please enter a valid contact number.';
 if($v['email']&&!filter_var($v['email'],FILTER_VALIDATE_EMAIL))$e[]='Invalid email address.';
 if(!isset($M[$v['method']]))$e[]='Choose a checkout option.';
 if($v['method']==='delivery'&&strlen($v['address'])<5)$e[]='Enter your delivery address.';
 if(!$e){$db=db();$db->beginTransaction();
  try{$ref='USS'.date('ymd').strtoupper(bin2hex(random_bytes(2)));
   q("INSERT INTO orders(ref,name,phone,email,method,address,notes,total".($cu?",customer_id":"").") VALUES(?,?,?,?,?,?,?,?".($cu?",?":"").")",array_merge([$ref,$v['name'],$v['phone'],$v['email'],$v['method'],$v['address'],$v['notes'],$t],$cu?[(int)$cu['id']]:[]));$oid=$db->lastInsertId();
   foreach($it as $i){$na=$i['dname'];$bad=new Exception($na.' is no longer available in that quantity.');
    if($i['vid']){if($i['vstock']!==null&&!q("UPDATE product_variations SET stock=stock-? WHERE id=? AND stock>=?",[$i['qty'],$i['vid'],$i['qty']])->rowCount())throw $bad;recalcVariable((int)$i['id']);}
    elseif((int)($i['manage_stock']??1)){if(!q("UPDATE products SET stock=stock-? WHERE id=? AND stock>=?",[$i['qty'],$i['id'],$i['qty']])->rowCount())throw $bad;}
    if(setting('schema_v9')==='1')q("INSERT INTO order_items(order_id,product_id,name,price,qty,variation_id,sku) VALUES(?,?,?,?,?,?,?)",[$oid,$i['id'],$na,$i['unit'],$i['qty'],$i['vid']?:null,$i['vsku']?:null]);
    else q("INSERT INTO order_items(order_id,product_id,name,price,qty) VALUES(?,?,?,?,?)",[$oid,$i['id'],$na,$i['unit'],$i['qty']]);}
   $db->commit();}catch(Exception $x){$db->rollBack();$e[]=$x->getMessage();}
  if(!$e){$m="*New Order $ref*\nName: {$v['name']}\nPhone: {$v['phone']}\nOption: {$M[$v['method']]}\n".($v['address']?"Address: {$v['address']}\n":'').($v['notes']?"Notes: {$v['notes']}\n":'')."\n";
   foreach($it as $k=>$i)$m.=($k+1).". {$i['dname']} x{$i['qty']} @ ".money($i['unit'])." = ".money($i['line'])."\n";$m.="\n*Total: ".money($t)."*";
   $wa=waOn()?waLink($m):'';$_SESSION['cart']=[];
   if($v['method']==='whatsapp'&&$wa!==''){header('Location: '.$wa);exit;}
   top('Order received');echo '<section class="wrap sec narrow"><h1>Thank you, '.h($v['name']).'!</h1><p>Your order <b>'.h($ref).'</b> has been received. Option: <b>'.h($M[$v['method']]).'</b>. Total: <b>'.money($t).'</b>.</p><p>We will contact you on '.h($v['phone']).' shortly.</p>'.($cu?'<p><a href="/account.php?v=orders">Track this order in your account &rarr;</a></p>':'').''.($wa!==''?'<a class="btn" target="_blank" rel="noopener" href="'.h($wa).'">Also send on WhatsApp</a> ':'').'<a class="btn ghost" href="/shop.php">Continue shopping</a></section>';bottom();exit;}}}
top('Checkout | Urban Source Suppliers','Complete your Urban Source Suppliers order.','nocd');?>
<section class="wrap sec co"><form method="post" class="box cof"><div class="pgh"><span class="eb">Secure checkout</span><h1>Checkout</h1></div><?php foreach($e as $x)echo '<p class="er" role="alert">'.h($x).'</p>';?><?=tk()?>
<?php if(!$cu):?><p class="co-acc"><?=ic('user')?><span>Have an account? <a href="/login.php?next=%2Fcheckout.php">Log in</a> or <a href="/login.php?mode=register&amp;next=%2Fcheckout.php">create one</a> to track orders. Or just continue as a guest.</span></p><?php endif;?>
<h4 class="stp"><b>1</b>Your details</h4><label>Full name *<input name="name" value="<?=h($v['name'])?>" required autocomplete="name"></label><label>Contact number *<input name="phone" value="<?=h($v['phone'])?>" required placeholder="07XX XXX XXX" inputmode="tel" autocomplete="tel"></label><label>Email (optional)<input name="email" type="email" value="<?=h($v['email'])?>" autocomplete="email"></label>
<h4 class="stp"><b>2</b>How would you like to order?</h4><fieldset class="mth"><legend class="sr-only">Checkout option</legend><?php foreach($M as $k=>$l):?><label class="rd"><input type="radio" name="method" value="<?=$k?>" <?=$v['method']==$k?'checked':''?>><span><?=h($l)?></span></label><?php endforeach;?></fieldset>
<h4 class="stp"><b>3</b>Delivery &amp; notes</h4><label>Delivery address / location (required for delivery)<textarea name="address" rows="3"><?=h($v['address'])?></textarea></label><label>Order notes<textarea name="notes" rows="3"><?=h($v['notes'])?></textarea></label><button class="btn block"><?=ic('lock')?>Place order</button></form>
<aside class="box cos"><h3>Order summary</h3><?php foreach($it as $i)echo '<div class="cos-i"><span class="cos-im"><img src="'.h(thumb($i)).'" alt=""><i>'.$i['qty'].'</i></span><span class="cos-n">'.h($i['dname']).'</span><b>'.money($i['line']).'</b></div>';?><div class="row2 tt"><span>Total</span><b><?=money($t)?></b></div><a class="ln" href="/cart.php">Edit cart</a></aside></section>
<?php bottom();
