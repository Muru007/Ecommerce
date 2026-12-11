<?php if(!defined('ADM'))exit;
/* Dashboard: store performance & analytics. Aggregation is done in PHP so the SQL stays portable. */

function dash_range(){
 $today=date('Y-m-d');$r=$_GET['r']??'30d';
 switch($r){
  case 'today':$f=$t=$today;break;
  case '7d':$f=date('Y-m-d',strtotime('-6 days'));$t=$today;break;
  case '90d':$f=date('Y-m-d',strtotime('-89 days'));$t=$today;break;
  case 'month':$f=date('Y-m-01');$t=$today;break;
  case 'lastmonth':$f=date('Y-m-01',strtotime('first day of last month'));$t=date('Y-m-t',strtotime($f));break;
  case 'year':$f=date('Y-01-01');$t=$today;break;
  case 'custom':
   $f=gdate('from')?:date('Y-m-d',strtotime('-29 days'));$t=gdate('to')?:$today;
   if($f>$t)[$f,$t]=[$t,$f];
   if((strtotime($t)-strtotime($f))/86400>1830)$f=date('Y-m-d',strtotime($t.' -1830 days'));
   break;
  default:$r='30d';$f=date('Y-m-d',strtotime('-29 days'));$t=$today;
 }
 return [$r,$f,$t];
}
function dash_bucket($d,$g){
 switch($g){
  case 'year':return substr($d,0,4);
  case 'month':return substr($d,0,7);
  case 'week':$ts=strtotime($d);return date('Y-m-d',strtotime('-'.((int)date('N',$ts)-1).' days',$ts));
  default:return $d;
 }
}
function dash_label($k,$g){
 switch($g){case 'year':return $k;case 'month':return date('M Y',strtotime($k.'-01'));case 'week':return 'Wk of '.date('j M',strtotime($k));default:return date('j M',strtotime($k));}
}
function dash_buckets($f,$t,$g){
 $o=[];for($d=strtotime($f);$d<=strtotime($t);$d=strtotime('+1 day',$d)){$o[dash_bucket(date('Y-m-d',$d),$g)]=true;}
 return array_keys($o);
}
function dash_agg($a,$b){
 $r=q("SELECT COUNT(*) n,COALESCE(SUM(total),0) s FROM orders WHERE status<>'cancelled' AND created_at>=? AND created_at<?",[$a.' 00:00:00',$b.' 00:00:00'])->fetch();
 return ['orders'=>(int)$r['n'],'revenue'=>(float)$r['s']];
}
function dash_summary($orders){
 $s=['revenue'=>0,'orders'=>0,'all'=>0,'pending'=>0,'confirmed'=>0,'completed'=>0,'cancelled'=>0,'paid'=>0,'aov'=>0,'by_status'=>[],'by_method'=>[],'by_pay'=>['paid'=>0,'unpaid'=>0]];
 foreach($orders as $o){
  $s['all']++;$st=$o['status'];$s['by_status'][$st]=($s['by_status'][$st]??0)+1;
  if(isset($s[$st]))$s[$st]++;
  if($st==='cancelled')continue;
  $s['orders']++;$s['revenue']+=$o['total'];
  if($o['pay_status']==='paid')$s['paid']+=$o['total'];
  $s['by_pay'][$o['pay_status']==='paid'?'paid':'unpaid']+=$o['total'];
  $m=$o['method'];$s['by_method'][$m]=($s['by_method'][$m]??['n'=>0,'rev'=>0]);$s['by_method'][$m]['n']++;$s['by_method'][$m]['rev']+=$o['total'];
 }
 $s['aov']=$s['orders']?$s['revenue']/$s['orders']:0;
 return $s;
}
function dash_data($r,$f,$t,$g){
 $days=(int)round((strtotime($t)-strtotime($f))/86400)+1;
 if($g==='day'&&$days>92)$g='week';
 if($g==='week'&&$days>550)$g='month';
 if(!in_array($g,['day','week','month','year']))$g=$days>62?'month':'day';
 $pt=date('Y-m-d',strtotime($f.' -1 day'));$pf=date('Y-m-d',strtotime($pt.' -'.($days-1).' days'));
 $end=date('Y-m-d',strtotime($t.' +1 day'));$pend=$f;
 $load=fn($a,$b)=>array_map(fn($o)=>['total'=>(float)$o['total'],'status'=>$o['status'],'pay_status'=>$o['pay_status'],'method'=>$o['method'],'d'=>substr($o['created_at'],0,10),'ref'=>$o['ref'],'phone'=>$o['phone']],
  q("SELECT total,status,pay_status,method,created_at,ref,phone FROM orders WHERE created_at>=? AND created_at<?",[$a.' 00:00:00',$b.' 00:00:00'])->fetchAll());
 $cur=$load($f,$end);$prev=$load($pf,$pend);
 $S=dash_summary($cur);$PS=dash_summary($prev);

 $series=function($rows,$a,$b)use($g){
  $keys=dash_buckets($a,$b,$g);$m=array_fill_keys($keys,['rev'=>0,'n'=>0]);
  foreach($rows as $o){if($o['status']==='cancelled')continue;$k=dash_bucket($o['d'],$g);if(isset($m[$k])){$m[$k]['rev']+=$o['total'];$m[$k]['n']++;}}
  return [$keys,$m];
 };
 [$ck,$cm]=$series($cur,$f,$t);[$pk,$pm]=$series($prev,$pf,$pt);
 $pv=array_values($pm);$labels=[];$rev=[];$ord=[];$prev_rev=[];$prev_ord=[];
 foreach($ck as $i=>$k){$labels[]=dash_label($k,$g);$rev[]=round($cm[$k]['rev'],2);$ord[]=$cm[$k]['n'];$prev_rev[]=isset($pv[$i])?round($pv[$i]['rev'],2):null;$prev_ord[]=isset($pv[$i])?$pv[$i]['n']:null;}

 $rg=[$f.' 00:00:00',$end.' 00:00:00'];
 $top=q("SELECT MAX(oi.name) name,SUM(oi.qty) qty,SUM(oi.qty*oi.price) rev FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status<>'cancelled' AND o.created_at>=? AND o.created_at<? GROUP BY oi.product_id ORDER BY rev DESC LIMIT 6",$rg)->fetchAll();
 $cats=q("SELECT COALESCE(c.name,'Uncategorised') cn,SUM(oi.qty) qty,SUM(oi.qty*oi.price) rev FROM order_items oi JOIN orders o ON o.id=oi.order_id LEFT JOIN products p ON p.id=oi.product_id LEFT JOIN categories c ON c.id=p.category_id WHERE o.status<>'cancelled' AND o.created_at>=? AND o.created_at<? GROUP BY cn ORDER BY rev DESC LIMIT 6",$rg)->fetchAll();

 /* customers: new vs returning in range (by phone) */
 $custs=q("SELECT phone,MIN(created_at) first_at FROM orders GROUP BY phone")->fetchAll();$first=[];foreach($custs as $c)$first[digits($c['phone'])]=$c['first_at'];
 $seen=[];$new=0;$ret=0;foreach($cur as $o){$k=digits($o['phone']);if(isset($seen[$k]))continue;$seen[$k]=1;(isset($first[$k])&&$first[$k]>=$rg[0])?$new++:$ret++;}

 $inv=q("SELECT COUNT(*) total,COALESCE(SUM(CASE WHEN stock<=0 THEN 1 ELSE 0 END),0) outs,COALESCE(SUM(CASE WHEN stock>0 AND stock<=".LOW_STOCK." THEN 1 ELSE 0 END),0) low,COALESCE(SUM(CASE WHEN active=1 THEN 1 ELSE 0 END),0) act FROM products")->fetch();
 $lowl=q("SELECT p.id,p.name,p.stock,(SELECT file FROM product_images WHERE product_id=p.id ORDER BY id LIMIT 1) thumb FROM products p WHERE p.stock<=".LOW_STOCK." ORDER BY p.stock,p.name LIMIT 8")->fetchAll();
 foreach($lowl as &$l)$l['img']=thumb($l);unset($l);

 $recent=q("SELECT id,ref,name,total,status,pay_status,created_at FROM orders ORDER BY id DESC LIMIT 8")->fetchAll();
 $enq=q("SELECT id,name,message,handled,created_at FROM enquiries ORDER BY id DESC LIMIT 5")->fetchAll();
 foreach($enq as &$e)$e['message']=mb_substr($e['message'],0,90);unset($e);

 $T=date('Y-m-d');$tm=date('Y-m-d',strtotime('+1 day'));$y=date('Y-m-d',strtotime('-1 day'));
 $mon=date('Y-m-d',strtotime('-'.((int)date('N')-1).' days'));$lmon=date('Y-m-d',strtotime($mon.' -7 days'));
 $m1=date('Y-m-01');$lm1=date('Y-m-01',strtotime('first day of last month'));$y1=date('Y-01-01');$ly1=(date('Y')-1).'-01-01';
 $dayOf=fn($d,$n)=>date('Y-m-d',strtotime($d.' +'.$n.' days'));
 // equal-length "so far" comparison: last period is cut at the same point in its cycle
 $cmp=[
  ['Today vs yesterday',dash_agg($T,$tm),dash_agg($y,$T)],
  ['This week vs last week',dash_agg($mon,$tm),dash_agg($lmon,min($mon,$dayOf($lmon,(int)date('N'))))],
  ['This month vs last month',dash_agg($m1,$tm),dash_agg($lm1,min($m1,date('Y-m-d',strtotime($lm1.' +'.(int)date('j').' days'))))],
  ['This year vs last year',dash_agg($y1,$tm),dash_agg($ly1,min($y1,date('Y-m-d',strtotime($ly1.' +'.((int)date('z')+1).' days'))))],
 ];
 $cmpOut=[];foreach($cmp as $c)$cmpOut[]=['label'=>$c[0],'cur'=>$c[1],'prev'=>$c[2]];

 $statusOut=[];foreach(STATUSES as $s)$statusOut[]=['key'=>$s,'label'=>STATUS_LABEL[$s],'n'=>$S['by_status'][$s]??0];
 $methodOut=[];foreach($S['by_method'] as $k=>$v)$methodOut[]=['label'=>METHOD_LABEL[$k]??$k,'n'=>$v['n'],'rev'=>$v['rev']];

 return [
  'range'=>['r'=>$r,'from'=>$f,'to'=>$t,'days'=>$days,'g'=>$g,'prev_from'=>$pf,'prev_to'=>$pt,'label'=>date('j M Y',strtotime($f)).' – '.date('j M Y',strtotime($t))],
  'kpi'=>['revenue'=>$S['revenue'],'paid'=>$S['paid'],'orders'=>$S['all'],'valid_orders'=>$S['orders'],'pending'=>$S['pending'],'completed'=>$S['completed'],'cancelled'=>$S['cancelled'],'aov'=>$S['aov'],
   'p_revenue'=>$PS['revenue'],'p_orders'=>$PS['all'],'p_valid_orders'=>$PS['orders'],'p_pending'=>$PS['pending'],'p_completed'=>$PS['completed'],'p_cancelled'=>$PS['cancelled'],'p_aov'=>$PS['aov'],'p_paid'=>$PS['paid'],
   'new_customers'=>$new,'returning_customers'=>$ret],
  'series'=>['labels'=>$labels,'revenue'=>$rev,'orders'=>$ord,'prev_revenue'=>$prev_rev,'prev_orders'=>$prev_ord],
  'status'=>$statusOut,'methods'=>$methodOut,'pay'=>$S['by_pay'],
  'top_products'=>array_map(fn($x)=>['name'=>$x['name'],'qty'=>(int)$x['qty'],'rev'=>(float)$x['rev']],$top),
  'top_categories'=>array_map(fn($x)=>['name'=>$x['cn'],'qty'=>(int)$x['qty'],'rev'=>(float)$x['rev']],$cats),
  'inventory'=>['total'=>(int)$inv['total'],'out'=>(int)$inv['outs'],'low'=>(int)$inv['low'],'active'=>(int)$inv['act'],'low_list'=>$lowl],
  'recent_orders'=>array_map(fn($o)=>['id'=>(int)$o['id'],'ref'=>$o['ref'],'name'=>$o['name'],'total'=>(float)$o['total'],'status'=>$o['status'],'status_label'=>STATUS_LABEL[$o['status']]??$o['status'],'pay'=>$o['pay_status'],'ago'=>ago($o['created_at'])],$recent),
  'recent_enquiries'=>array_map(fn($e)=>['name'=>$e['name'],'message'=>$e['message'],'handled'=>(int)$e['handled'],'ago'=>ago($e['created_at'])],$enq),
  'compare'=>$cmpOut,
 ];
}

function mod_raw(){
 if(!isset($_GET['json']))return;
 [$r,$f,$t]=dash_range();
 jout(dash_data($r,$f,$t,$_GET['g']??''));
}

function mod_view(){
 [$r,$f,$t]=dash_range();
 $g=in_array($_GET['g']??'',['day','week','month','year'])?$_GET['g']:'';
 $data=dash_data($r,$f,$t,$g);
 $presets=['today'=>'Today','7d'=>'7 days','30d'=>'30 days','90d'=>'90 days','month'=>'This month','lastmonth'=>'Last month','year'=>'This year'];
 echo pageHead('Dashboard','Store performance at a glance.','');
 echo '<section class="card filt" id="dfilters"><div class="seg" role="group" aria-label="Date range">';
 foreach($presets as $k=>$l)echo '<button type="button" data-r="'.$k.'" class="'.($r===$k?'on':'').'">'.h($l).'</button>';
 echo '<button type="button" data-r="custom" class="'.($r==='custom'?'on':'').'">Custom</button></div>
 <form class="dcustom" id="dcustom" '.($r==='custom'?'':'hidden').'><label class="fl-i"><span>From</span><input type="date" name="from" value="'.h($f).'" max="'.date('Y-m-d').'"></label><label class="fl-i"><span>To</span><input type="date" name="to" value="'.h($t).'" max="'.date('Y-m-d').'"></label><button class="btn btn-p btn-sm">Apply</button></form>
 <span class="filt-l" id="drange">'.ai('cal').'<span>'.h($data['range']['label']).'</span></span></section>';
 echo '<div id="dash" class="dash" data-state="loading"><div class="kpis" id="kpis"></div>
 <div class="grid g-main"><section class="card"><header class="card-h"><div><h2>Sales performance</h2><p id="trend-sub">Revenue vs previous period</p></div><div class="seg seg-s" role="group" aria-label="Group by" id="grp"><button type="button" data-g="day">Daily</button><button type="button" data-g="week">Weekly</button><button type="button" data-g="month">Monthly</button><button type="button" data-g="year">Yearly</button></div></header><div class="legend" id="lg-trend"></div><div class="chart" id="ch-trend" role="img" aria-label="Sales trend chart"></div></section>
 <section class="card"><header class="card-h"><div><h2>Orders by status</h2><p>All orders in range</p></div></header><div class="donut-w" id="ch-status"></div></section></div>
 <div class="grid g-3"><section class="card"><header class="card-h"><div><h2>Orders over time</h2><p>Order count vs previous period</p></div></header><div class="legend" id="lg-ord"></div><div class="chart chart-s" id="ch-orders" role="img" aria-label="Orders chart"></div></section>
 <section class="card"><header class="card-h"><div><h2>Period comparison</h2><p>Revenue so far vs the same point last period</p></div></header><div id="cmp" class="cmp"></div></section></div>
 <div class="grid g-2"><section class="card"><header class="card-h"><div><h2>Best-selling products</h2><p>By revenue</p></div></header><div id="top-p" class="hbars"></div></section>
 <section class="card"><header class="card-h"><div><h2>Top categories</h2><p>By revenue</p></div></header><div id="top-c" class="hbars"></div></section></div>
 <div class="grid g-2"><section class="card"><header class="card-h"><div><h2>Inventory</h2><p id="inv-sub"></p></div><a class="lnk" href="?p=products&amp;stock=low">Manage</a></header><div id="inv"></div></section>
 <section class="card"><header class="card-h"><div><h2>Fulfilment &amp; payment</h2><p>Revenue by checkout option</p></div></header><div id="mix"></div></section></div>
 <div class="grid g-2"><section class="card"><header class="card-h"><div><h2>Recent orders</h2></div><a class="lnk" href="?p=orders">View all</a></header><div id="recent"></div></section>
 <section class="card"><header class="card-h"><div><h2>Customer activity</h2><p id="cust-sub"></p></div><a class="lnk" href="?p=enq">Enquiries</a></header><div id="cust"></div></section></div></div>';
 echo '<script type="application/json" id="dash-init">'.json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE).'</script>';
}
