<?php if(!defined('ADM'))exit;

/* Fulfilment workflow per checkout method (the "happy path" shown as a stepper) */
function order_flow($method){
 switch($method){
  case 'delivery':return ['pending','confirmed','out_for_delivery','completed'];
  case 'collection':case 'cod':return ['pending','confirmed','ready_for_collection','completed'];
  default:return ['pending','confirmed','completed'];
 }
}
function order_next($o){
 if(in_array($o['status'],['completed','cancelled']))return null;
 $f=order_flow($o['method']);$i=array_search($o['status'],$f,true);
 if($i===false)return $f[1]??null;
 return $f[$i+1]??null;
}
function order_filters(){
 $w=[];$a=[];
 if(($s=gstr('s'))&&in_array($s,STATUSES,true)){$w[]='status=?';$a[]=$s;}
 if(($s=gstr('pay'))&&in_array($s,PAY_STATUSES,true)){$w[]='pay_status=?';$a[]=$s;}
 if(($s=gstr('m'))&&isset(METHOD_LABEL[$s])){$w[]='method=?';$a[]=$s;}
 if($f=gdate('from')){$w[]='created_at>=?';$a[]=$f.' 00:00:00';}
 if($t=gdate('to')){$w[]='created_at<?';$a[]=date('Y-m-d',strtotime($t.' +1 day')).' 00:00:00';}
 if($q=gstr('q')){$like='%'.str_replace(['%','_'],['\\%','\\_'],$q).'%';$w[]='(ref LIKE ? OR name LIKE ? OR phone LIKE ? OR email LIKE ?)';array_push($a,$like,$like,$like,$like);}
 return [$w?' WHERE '.implode(' AND ',$w):'',$a];
}
function order_sort(){
 $m=['new'=>'id DESC','old'=>'id ASC','high'=>'total DESC,id DESC','low'=>'total ASC,id DESC','name'=>'name ASC,id DESC'];
 $k=$_GET['sort']??'new';return [isset($m[$k])?$k:'new',$m[$k]??$m['new']];
}

function mod_post(){
 global $A;
 /* single order update (status + payment) */
 if(isset($_POST['oid'])){
  $id=(int)$_POST['oid'];$s=$_POST['status']??'';$p=$_POST['pay_status']??'';
  $o=q("SELECT * FROM orders WHERE id=?",[$id])->fetch();
  if(!$o||!in_array($s,STATUSES,true)||!in_array($p,PAY_STATUSES,true)){
   if(isAjax())jout(['ok'=>false,'msg'=>'Invalid order update.'],422);aflash('Invalid order update.','er');redir(qs());}
  q("UPDATE orders SET status=?,pay_status=? WHERE id=?",[$s,$p,$id]);
  if(isAjax())jout(['ok'=>true,'msg'=>'Order '.$o['ref'].' updated.']);
  aflash('Order '.$o['ref'].' updated.');redir('?p=orders&id='.$id);
 }
 /* bulk update from the list */
 if(isset($_POST['bulk'])){
  $ids=array_values(array_filter(array_map('intval',$_POST['ids']??[])));$op=$_POST['bulk'];
  if(!$ids){aflash('Select at least one order.','er');redir(back('?p=orders'));}
  $in=implode(',',array_fill(0,count($ids),'?'));
  if(str_starts_with($op,'status:')&&in_array($v=substr($op,7),STATUSES,true)){q("UPDATE orders SET status=? WHERE id IN($in)",array_merge([$v],$ids));aflash(count($ids).' order(s) set to '.STATUS_LABEL[$v].'.');}
  elseif($op==='pay:paid'||$op==='pay:unpaid'){q("UPDATE orders SET pay_status=? WHERE id IN($in)",array_merge([substr($op,4)],$ids));aflash(count($ids).' order(s) marked '.substr($op,4).'.');}
  else aflash('Choose an action.','er');
  redir(back('?p=orders'));
 }
}

function mod_raw(){
 if(!isset($_GET['export']))return;
 [$w,$a]=order_filters();[,$ord]=order_sort();
 $rows=[];
 foreach(q("SELECT * FROM orders$w ORDER BY $ord LIMIT 20000",$a)->fetchAll() as $r){
  $it=q("SELECT name,qty FROM order_items WHERE order_id=?",[$r['id']])->fetchAll();
  $rows[]=[$r['ref'],$r['created_at'],$r['name'],$r['phone'],$r['email'],METHOD_LABEL[$r['method']]??$r['method'],$r['address'],STATUS_LABEL[$r['status']]??$r['status'],$r['pay_status'],$r['total'],implode('; ',array_map(fn($i)=>$i['name'].' x'.$i['qty'],$it)),$r['notes']];
 }
 csvOut('orders',['Reference','Date','Customer','Phone','Email','Fulfilment','Address','Status','Payment','Total (KES)','Items','Notes'],$rows);
}

function mod_view(){
 if(isset($_GET['id'])&&($o=q("SELECT * FROM orders WHERE id=?",[(int)$_GET['id']])->fetch()))return order_detail($o);
 order_list();
}

function order_list(){
 [$w,$a]=order_filters();[$sk,$ord]=order_sort();
 $per=25;$pg=max(1,gint('pg',1));
 $total=(int)q("SELECT COUNT(*) FROM orders$w",$a)->fetchColumn();
 $rows=q("SELECT * FROM orders$w ORDER BY $ord LIMIT $per OFFSET ".(($pg-1)*$per),$a)->fetchAll();
 $counts=[];foreach(q("SELECT status,COUNT(*) n FROM orders GROUP BY status") as $r)$counts[$r['status']]=(int)$r['n'];
 $all=array_sum($counts);$cur=gstr('s');
 echo pageHead('Orders','Track, filter and fulfil customer orders.','<a class="btn btn-g" href="'.h(qs(['export'=>1],['pg'])).'">'.ai('download').'<span>Export CSV</span></a>');
 echo '<div class="tabs" role="tablist" aria-label="Order status">';
 echo '<a class="tab'.($cur===''?' on':'').'" href="'.h(qs([],['s','pg'])).'">All <em>'.$all.'</em></a>';
 foreach(STATUSES as $s)echo '<a class="tab'.($cur===$s?' on':'').'" href="'.h(qs(['s'=>$s],['pg'])).'">'.h(STATUS_LABEL[$s]).' <em>'.($counts[$s]??0).'</em></a>';
 echo '</div>';
 echo '<form class="card toolbar" method="get" id="ofilter"><input type="hidden" name="p" value="orders">'.($cur?'<input type="hidden" name="s" value="'.h($cur).'">':'').'
 <label class="srch">'.ai('search').'<input type="search" name="q" value="'.h(gstr('q')).'" placeholder="Search ref, name, phone or email" aria-label="Search orders"></label>
 <select name="pay" aria-label="Payment status" data-auto><option value="">Any payment</option>'.opts(['unpaid'=>'Unpaid','paid'=>'Paid'],gstr('pay')).'</select>
 <select name="m" aria-label="Fulfilment method" data-auto><option value="">Any fulfilment</option>'.opts(METHOD_LABEL,gstr('m')).'</select>
 <label class="fl-i fl-i-inline"><span>From</span><input type="date" name="from" value="'.h(gdate('from')).'" data-auto></label>
 <label class="fl-i fl-i-inline"><span>To</span><input type="date" name="to" value="'.h(gdate('to')).'" data-auto></label>
 <select name="sort" aria-label="Sort" data-auto>'.opts(['new'=>'Newest first','old'=>'Oldest first','high'=>'Highest total','low'=>'Lowest total','name'=>'Customer A–Z'],$sk).'</select>
 <button class="btn btn-p btn-sm">Apply</button><a class="btn btn-g btn-sm" href="?p=orders">Reset</a></form>';
 if(!$rows){echo empty_state('No orders found','Try a different search or clear the filters.');return;}
 echo '<form method="post" id="bulkf" class="card tcard">'.tk().'<div class="bulk" id="bulkbar" hidden><b><span id="bulkn">0</span> selected</b><select name="bulk" aria-label="Bulk action"><option value="">Bulk action…</option><optgroup label="Set status">';
 foreach(STATUSES as $s)echo '<option value="status:'.$s.'">'.h(STATUS_LABEL[$s]).'</option>';
 echo '</optgroup><optgroup label="Payment"><option value="pay:paid">Mark as paid</option><option value="pay:unpaid">Mark as unpaid</option></optgroup></select><button class="btn btn-p btn-sm">Apply</button></div>
 <div class="tw"><table class="tbl"><thead><tr><th class="ck"><input type="checkbox" data-all aria-label="Select all"></th><th>Order</th><th>Customer</th><th>Fulfilment</th><th class="r">Total</th><th>Status</th><th>Payment</th><th></th></tr></thead><tbody>';
 foreach($rows as $r){
  $u='?p=orders&id='.$r['id'];
  echo '<tr><td class="ck" data-label=""><input type="checkbox" name="ids[]" value="'.$r['id'].'" data-row aria-label="Select '.h($r['ref']).'"></td>
  <td data-label="Order"><a class="strong" href="'.$u.'">'.h($r['ref']).'</a><small>'.h(fdate($r['created_at'])).'</small></td>
  <td data-label="Customer"><b>'.h($r['name']).'</b><small><a href="tel:'.h($r['phone']).'">'.h($r['phone']).'</a></small></td>
  <td data-label="Fulfilment">'.h(METHOD_LABEL[$r['method']]??$r['method']).'</td>
  <td data-label="Total" class="r"><b>'.money($r['total']).'</b></td>
  <td data-label="Status">'.statusBadge($r['status']).'</td><td data-label="Payment">'.payBadge($r['pay_status']).'</td>
  <td class="act"><a class="btn btn-g btn-sm" href="'.$u.'">'.ai('eye').'<span>View</span></a></td></tr>';
 }
 echo '</tbody></table></div>'.pager($total,$per,$pg).'</form>';
}


function order_detail($o){
 $items=q("SELECT * FROM order_items WHERE order_id=?",[$o['id']])->fetchAll();
 $flow=order_flow($o['method']);$cancelled=$o['status']==='cancelled';$next=order_next($o);
 $idx=array_search($o['status'],$flow,true);
 echo '<div class="crumbs"><a href="?p=orders">'.ai('left').'Orders</a></div>';
 echo pageHead($o['ref'],'Placed '.fdate($o['created_at']),'<button type="button" class="btn btn-g" data-print>'.ai('print').'<span>Print</span></button>');
 echo '<div class="od-head card"><div class="od-b">'.statusBadge($o['status']).payBadge($o['pay_status']).badge(METHOD_LABEL[$o['method']]??$o['method'],'gray',false).'</div>';
 if($cancelled){echo '<p class="od-note">This order was cancelled.</p>';}
 else{echo '<ol class="steps" aria-label="Fulfilment progress">';foreach($flow as $i=>$s){$cl=$idx!==false&&$i<$idx?'done':($i===$idx?'now':'');echo '<li class="'.$cl.'"><i>'.($cl==='done'?ai('check'):($i+1)).'</i><span>'.h(STATUS_LABEL[$s]).'</span></li>';}echo '</ol>';}
 echo '</div><div class="od-grid"><div class="od-main">';
 echo '<section class="card"><header class="card-h"><div><h2>Items</h2></div></header><div class="tw"><table class="tbl tbl-i"><thead><tr><th>Product</th><th class="r">Price</th><th class="r">Qty</th><th class="r">Subtotal</th></tr></thead><tbody>';
 foreach($items as $i)echo '<tr><td data-label="Product"><span class="pcell"><img class="tn" src="'.h(img($i['product_id'])).'" alt="" loading="lazy"><b>'.h($i['name']).'</b></span></td><td data-label="Price" class="r">'.money($i['price']).'</td><td data-label="Qty" class="r">&times;'.(int)$i['qty'].'</td><td data-label="Subtotal" class="r"><b>'.money($i['price']*$i['qty']).'</b></td></tr>';
 echo '</tbody><tfoot><tr><td colspan="3" class="r">Total</td><td class="r tot">'.money($o['total']).'</td></tr></tfoot></table></div></section>';
 if(trim($o['notes'])!=='')echo '<section class="card"><header class="card-h"><div><h2>Customer notes</h2></div></header><p class="pre">'.nl2br(h($o['notes'])).'</p></section>';
 echo '</div><aside class="od-side">';
 echo '<section class="card no-print"><header class="card-h"><div><h2>Manage order</h2></div></header><form method="post" class="stack" id="ostat">'.tk().'<input type="hidden" name="oid" value="'.$o['id'].'">
 <label class="fl"><span>Order status</span><select name="status">'.opts(STATUS_LABEL,$o['status']).'</select></label>
 <label class="fl"><span>Payment</span><select name="pay_status">'.opts(['unpaid'=>'Unpaid','paid'=>'Paid'],$o['pay_status']).'</select></label>
 <button class="btn btn-p btn-block">Save changes</button>';
 if($next)echo '<button type="button" class="btn btn-g btn-block" data-advance="'.h($next).'">Move to “'.h(STATUS_LABEL[$next]).'” '.ai('right').'</button>';
 if($o['pay_status']!=='paid')echo '<button type="button" class="btn btn-g btn-block" data-markpaid>'.ai('check').'Mark as paid</button>';
 echo '</form></section>';
 $wa=waNumber($o['phone']);
 echo '<section class="card"><header class="card-h"><div><h2>Customer</h2></div></header><div class="kv"><b>'.h($o['name']).'</b>
 <a href="tel:'.h($o['phone']).'">'.ai('phone').h($o['phone']).'</a>'.($o['email']?'<a href="mailto:'.h($o['email']).'">'.ai('enq').h($o['email']).'</a>':'').'
 <a target="_blank" rel="noopener" href="https://wa.me/'.h($wa).'?text='.rawurlencode('Hello '.$o['name'].', this is '.brandName().' about your order '.$o['ref'].'.').'">'.ai('chat').'WhatsApp customer</a>
 <a href="?p=orders&q='.rawurlencode($o['phone']).'">'.ai('orders').'Their other orders</a></div></section>';
 echo '<section class="card"><header class="card-h"><div><h2>Fulfilment &amp; payment</h2></div></header><dl class="dl"><dt>Method</dt><dd>'.h(METHOD_LABEL[$o['method']]??$o['method']).'</dd>';
 if($o['method']==='delivery')echo '<dt>Delivery address</dt><dd class="pre">'.nl2br(h($o['address']?:'—')).'</dd>';
 elseif($o['address']!=='')echo '<dt>Address</dt><dd class="pre">'.nl2br(h($o['address'])).'</dd>';
 if(in_array($o['method'],['collection','cod']))echo '<dt>Collect from</dt><dd>'.h(site('ct_addr')?:pickup()).'</dd>';
 echo '<dt>Payment</dt><dd>'.payBadge($o['pay_status']).($o['method']==='cod'?' <small>Pay at the store on collection</small>':'').'</dd><dt>Amount</dt><dd><b>'.money($o['total']).'</b></dd></dl></section>';
 echo '</aside></div>';
}
