<?php require 'lib.php';
/* Read-only cart state for the slide-out drawer */
if(isset($_GET['json'])){jout(cartPayload());}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$act=$_POST['act']??'';$ax=isAjax();$msg='';$ok=true;$item=null;
 [$pid,$vid]=cartParse((string)($_POST['id']??''));if($act==='add'&&(int)($_POST['vid']??0))$vid=(int)$_POST['vid'];
 $key=cartKey($pid,$vid);$r=$pid?cartLine($pid,$vid):null;
 if($act==='add'){
  if(!$r){$ok=false;$msg='Sorry, this product is no longer available.';}
  elseif(isset($r['err'])){$ok=false;$msg='Please choose all the options first.';}
  elseif($r['limit']<1){$ok=false;$msg='Sorry, this item is out of stock.';}
  else{$cur=(int)($_SESSION['cart'][$key]??0);$want=$cur+max(1,(int)($_POST['qty']??1));
   if($cur>=$r['limit']){$ok=false;$msg='You already have the maximum available ('.$r['limit'].') in your cart.';}
   else{$new=min($want,$r['limit']);$_SESSION['cart'][$key]=$new;if($new<$want)$msg='Only '.$r['limit'].' available - quantity adjusted.';$item=['id'=>$key,'name'=>$r['dname'],'img'=>thumb($r),'qty'=>$new];}}}
 elseif($act==='upd'){$n=(int)($_POST['qty']??0);
  if($n>0&&$r&&!isset($r['err'])){$m=min($n,$r['limit']);if($m<1)unset($_SESSION['cart'][$key]);else{$_SESSION['cart'][$key]=$m;if($m<$n)$msg='Only '.$r['limit'].' available.';}}else unset($_SESSION['cart'][$key]);}
 elseif($act==='del'){$item=($r&&!isset($r['err']))?['id'=>$key,'name'=>$r['dname'],'qty'=>(int)($_SESSION['cart'][$key]??1)]:null;unset($_SESSION['cart'][$key]);}
 if($ax)jout(cartPayload(['ok'=>$ok,'msg'=>$msg,'item'=>$item,'act'=>$act]));
 /* no-JS fallback: keep shoppers where they were instead of jumping to the cart */
 if($act==='add'){flash($ok?($msg?:'Added to cart.'):$msg);header('Location: '.back('/shop.php'));exit;}
 header('Location: /cart.php');exit;}
[$it,$t]=cartItems();top('Shopping Cart | Urban Source Suppliers','Review your Urban Source Suppliers cart.','nocd');
echo '<section class="wrap sec cartpg"><div class="pgh"><span class="eb">Your bag</span><h1>Shopping Cart</h1></div>';
if(!$it)echo '<div class="empty"><div class="cd-ei">'.ic('cart').'</div><h2>Your cart is empty</h2><p>Looks like you have not added anything yet.</p><a class="btn" href="/shop.php">Continue shopping</a></div>';else{
 echo '<div class="cpg"><div class="cpl">';
 foreach($it as $i){$u='/product/'.h($i['slug']);
  echo '<article class="cpi"><a class="cpi-im" href="'.$u.'"><img src="'.h(thumb($i)).'" alt="" loading="lazy"></a><div class="cpi-in"><a class="cpi-nm" href="'.$u.'">'.h($i['name']).($i['vlabel']!==''?'<small class="vl">'.h($i['vlabel']).'</small>':'').'</a><span class="cpi-pr">'.money($i['unit']).($i['unit']<$i['price']?' <s>'.money($i['price']).'</s>':'').'</span><div class="cpi-ac"><form method="post" action="/cart.php" class="qs">'.tk().'<input type="hidden" name="act" value="upd"><input type="hidden" name="id" value="'.h($i['key']).'"><button type="button" data-step="-1" aria-label="Decrease quantity"'.($i['qty']<=1?' disabled':'').'>'.ic('minus').'</button><input class="qn" type="number" name="qty" value="'.$i['qty'].'" min="1" max="'.$i['limit'].'" aria-label="Quantity" onchange="this.form.submit()"><button type="button" data-step="1" aria-label="Increase quantity"'.($i['qty']>=$i['limit']?' disabled':'').'>'.ic('plus').'</button></form><form method="post" action="/cart.php">'.tk().'<input type="hidden" name="act" value="del"><input type="hidden" name="id" value="'.h($i['key']).'"><button class="cpi-rm" aria-label="Remove '.h($i['name']).'">'.ic('trash').'<span>Remove</span></button></form></div></div><b class="cpi-sb">'.money($i['line']).'</b></article>';}
 echo '</div><aside class="box cps"><h3>Order summary</h3><div class="row2"><span>Subtotal</span><b>'.money($t).'</b></div><div class="row2"><span>Delivery</span><span>Chosen at checkout</span></div><div class="row2 tt"><span>Total</span><b>'.money($t).'</b></div><a class="btn block" href="/checkout.php">'.ic('lock').'Proceed to checkout</a><a class="btn ghost block" href="/shop.php">Continue shopping</a><p class="sec-n">'.ic('shield').'Free pickup at '.h(pickup()).' &middot; Pay on collection available</p></aside></div>';}
echo '</section>';bottom();
