<?php if(!defined('ADM'))exit;
/* Customers are guests, so they are derived from orders and grouped by phone number. */
function cust_rows(){
 $w=["1=1"];$a=[];
 if($s=gstr('q')){$l='%'.str_replace(['%','_'],['\\%','\\_'],$s).'%';$w[]='(name LIKE ? OR phone LIKE ? OR email LIKE ?)';array_push($a,$l,$l,$l);}
 $sorts=['recent'=>'last_at DESC','spent'=>'spent DESC','orders'=>'n DESC,last_at DESC','name'=>'name ASC'];$sk=$_GET['sort']??'recent';if(!isset($sorts[$sk]))$sk='recent';
 return [implode(' AND ',$w),$a,$sk,$sorts[$sk]];
}
function cust_sql($W,$ord,$tail=''){
 return "SELECT phone,MAX(name) name,MAX(email) email,COUNT(*) n,COALESCE(SUM(CASE WHEN status<>'cancelled' THEN total ELSE 0 END),0) spent,MAX(created_at) last_at,MIN(created_at) first_at FROM orders WHERE $W GROUP BY phone ORDER BY $ord $tail";
}
function mod_raw(){
 if(!isset($_GET['export']))return;
 [$W,$a,,$ord]=cust_rows();$rows=[];
 foreach(q(cust_sql($W,$ord,'LIMIT 20000'),$a)->fetchAll() as $r)$rows[]=[$r['name'],$r['phone'],$r['email'],$r['n'],$r['spent'],$r['first_at'],$r['last_at']];
 csvOut('customers',['Name','Phone','Email','Orders','Total spent (KES)','First order','Last order'],$rows);
}
function mod_view(){
 [$W,$a,$sk,$ord]=cust_rows();$per=25;$pg=max(1,gint('pg',1));
 $total=(int)q("SELECT COUNT(*) FROM (SELECT phone FROM orders WHERE $W GROUP BY phone) x",$a)->fetchColumn();
 $rows=q(cust_sql($W,$ord,"LIMIT $per OFFSET ".(($pg-1)*$per)),$a)->fetchAll();
 echo pageHead('Customers','Built from order history. '.number_format($total).' customer'.($total==1?'':'s').'.','<a class="btn btn-g" href="'.h(qs(['export'=>1],['pg'])).'">'.ai('download').'<span>Export CSV</span></a>');
 echo '<form class="card toolbar" method="get"><input type="hidden" name="p" value="customers"><label class="srch">'.ai('search').'<input type="search" name="q" value="'.h(gstr('q')).'" placeholder="Search name, phone or email" aria-label="Search customers"></label><select name="sort" aria-label="Sort" data-auto>'.opts(['recent'=>'Most recent','spent'=>'Highest spend','orders'=>'Most orders','name'=>'Name A–Z'],$sk).'</select><button class="btn btn-p btn-sm">Apply</button><a class="btn btn-g btn-sm" href="?p=customers">Reset</a></form>';
 if(!$rows){echo empty_state('No customers yet','Customers appear here after their first order.');return;}
 echo '<section class="card tcard"><div class="tw"><table class="tbl"><thead><tr><th>Customer</th><th>Contact</th><th class="r">Orders</th><th class="r">Total spent</th><th>Last order</th><th></th></tr></thead><tbody>';
 foreach($rows as $r)echo '<tr><td data-label="Customer"><span class="pcell"><span class="av av-s">'.h(mb_strtoupper(mb_substr($r['name'],0,1))).'</span><b>'.h($r['name']).'</b>'.($r['n']>1?badge('Returning','blue',false):'').'</span></td><td data-label="Contact"><a href="tel:'.h($r['phone']).'">'.h($r['phone']).'</a>'.($r['email']?'<small>'.h($r['email']).'</small>':'').'</td><td data-label="Orders" class="r">'.(int)$r['n'].'</td><td data-label="Total spent" class="r"><b>'.money($r['spent']).'</b></td><td data-label="Last order">'.h(fdate($r['last_at'],'d M Y')).'<small>'.ago($r['last_at']).'</small></td><td class="act"><a class="btn btn-g btn-sm" href="?p=orders&q='.rawurlencode($r['phone']).'">'.ai('orders').'<span>Orders</span></a><a class="icon-b" target="_blank" rel="noopener" href="https://wa.me/'.h(waNumber($r['phone'])).'" aria-label="WhatsApp">'.ai('chat').'</a></td></tr>';
 echo '</tbody></table></div>'.pager($total,$per,$pg).'</section>';
}
