<?php if(!defined('ADM'))exit;
function rep_range(){$f=gdate('from')?:date('Y-m-01');$t=gdate('to')?:date('Y-m-d');if($f>$t)[$f,$t]=[$t,$f];return [$f.' 00:00:00',date('Y-m-d',strtotime($t.' +1 day')).' 00:00:00',$f,$t];}
function rep_products($a,$b){return q("SELECT MAX(oi.name) name,SUM(oi.qty) qty,SUM(oi.qty*oi.price) rev,COUNT(DISTINCT o.id) orders FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status<>'cancelled' AND o.created_at>=? AND o.created_at<? GROUP BY oi.product_id ORDER BY rev DESC",[$a,$b])->fetchAll();}
function rep_cats($a,$b){return q("SELECT COALESCE(c.name,'Uncategorised') cn,SUM(oi.qty) qty,SUM(oi.qty*oi.price) rev FROM order_items oi JOIN orders o ON o.id=oi.order_id LEFT JOIN products p ON p.id=oi.product_id LEFT JOIN categories c ON c.id=p.category_id WHERE o.status<>'cancelled' AND o.created_at>=? AND o.created_at<? GROUP BY cn ORDER BY rev DESC",[$a,$b])->fetchAll();}
function mod_raw(){
 if(!isset($_GET['export']))return;[$a,$b,$f,$t]=rep_range();
 if($_GET['export']==='products'){csvOut('sales-by-product',['Product','Units sold','Orders','Revenue (KES)'],array_map(fn($r)=>[$r['name'],$r['qty'],$r['orders'],$r['rev']],rep_products($a,$b)));}
 if($_GET['export']==='categories'){csvOut('sales-by-category',['Category','Units sold','Revenue (KES)'],array_map(fn($r)=>[$r['cn'],$r['qty'],$r['rev']],rep_cats($a,$b)));}
 if($_GET['export']==='inventory'){csvOut('inventory',['ID','Product','Category','Price','Stock','Status'],array_map(fn($r)=>[$r['id'],$r['name'],$r['cn'],price($r),$r['stock'],$r['active']?'Visible':'Hidden'],q("SELECT p.*,c.name cn FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.stock,p.name")->fetchAll()));}
 if($_GET['export']==='daily'){$rows=q("SELECT created_at,total,status FROM orders WHERE created_at>=? AND created_at<?",[$a,$b])->fetchAll();$m=[];foreach($rows as $r){if($r['status']==='cancelled')continue;$d=substr($r['created_at'],0,10);$m[$d]=($m[$d]??[0,0]);$m[$d][0]++;$m[$d][1]+=$r['total'];}ksort($m);csvOut('daily-sales',['Date','Orders','Revenue (KES)'],array_map(fn($d,$v)=>[$d,$v[0],$v[1]],array_keys($m),$m));}
}
function mod_view(){
 [$a,$b,$f,$t]=rep_range();
 $sum=q("SELECT COUNT(*) n,COALESCE(SUM(CASE WHEN status<>'cancelled' THEN total ELSE 0 END),0) rev,COALESCE(SUM(CASE WHEN status<>'cancelled' THEN 1 ELSE 0 END),0) v,COALESCE(SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END),0) c,COALESCE(SUM(CASE WHEN pay_status='paid' AND status<>'cancelled' THEN total ELSE 0 END),0) paid FROM orders WHERE created_at>=? AND created_at<?",[$a,$b])->fetch();
 $P=rep_products($a,$b);$C=rep_cats($a,$b);$q='&from='.$f.'&to='.$t;
 echo pageHead('Reports','Sales and inventory reports with CSV export.');
 echo '<form class="card toolbar" method="get"><input type="hidden" name="p" value="reports"><label class="fl-i fl-i-inline"><span>From</span><input type="date" name="from" value="'.h($f).'"></label><label class="fl-i fl-i-inline"><span>To</span><input type="date" name="to" value="'.h($t).'"></label><button class="btn btn-p btn-sm">Run report</button>
 <span class="grow"></span><a class="btn btn-g btn-sm" href="?p=reports&export=daily'.$q.'">'.ai('download').'Daily sales</a><a class="btn btn-g btn-sm" href="?p=reports&export=inventory">'.ai('download').'Inventory</a></form>';
 $kp=[['Revenue',money($sum['rev'])],['Paid revenue',money($sum['paid'])],['Orders (excl. cancelled)',(int)$sum['v']],['Cancelled',(int)$sum['c']],['Avg. order value',money($sum['v']?$sum['rev']/$sum['v']:0)]];
 echo '<div class="stats">';foreach($kp as $k)echo '<div class="stat"><small>'.h($k[0]).'</small><b>'.h($k[1]).'</b></div>';echo '</div>';
 echo '<div class="grid g-2"><section class="card tcard"><header class="card-h"><div><h2>Sales by product</h2></div><a class="lnk" href="?p=reports&export=products'.$q.'">Export CSV</a></header>';
 echo rep_table(['Product','Units','Revenue'],array_map(fn($r)=>[h($r['name']),(int)$r['qty'],money($r['rev'])],array_slice($P,0,50))).'</section>';
 echo '<section class="card tcard"><header class="card-h"><div><h2>Sales by category</h2></div><a class="lnk" href="?p=reports&export=categories'.$q.'">Export CSV</a></header>';
 echo rep_table(['Category','Units','Revenue'],array_map(fn($r)=>[h($r['cn']),(int)$r['qty'],money($r['rev'])],$C)).'</section></div>';
}
function rep_table($head,$rows){
 if(!$rows)return empty_state('No sales in this period');
 $o='<div class="tw"><table class="tbl tbl-c"><thead><tr><th>'.h($head[0]).'</th><th class="r">'.h($head[1]).'</th><th class="r">'.h($head[2]).'</th></tr></thead><tbody>';
 foreach($rows as $r)$o.='<tr><td data-label="'.h($head[0]).'">'.$r[0].'</td><td class="r" data-label="'.h($head[1]).'">'.$r[1].'</td><td class="r" data-label="'.h($head[2]).'"><b>'.$r[2].'</b></td></tr>';
 return $o.'</tbody></table></div>';
}
