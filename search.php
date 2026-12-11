<?php
/* Live search endpoint (AJAX).  GET /search.php?q=term[&cat=category-slug]  ->  JSON
   Empty q returns trending picks (used when the search box is focused).  Read-only, no session lock. */
require 'lib.php';
session_write_close();
$q=trim(preg_replace('/\s+/u',' ',(string)($_GET['q']??'')));$q=mb_substr($q,0,60);
$cs=trim((string)($_GET['cat']??''));$lim=6;
$shape=function($p){$pr=price($p);$off=($pr>0&&$pr<(float)$p['price'])?(int)round(100-$pr/$p['price']*100):0;
 return['id'=>(int)$p['id'],'name'=>$p['name'],'url'=>'/product/'.$p['slug'],'img'=>thumb($p),'cat'=>$p['cat']??'','price'=>((($p['type']??'')==='variable'&&(float)($p['price_max']??0)>$pr+0.001)?'From ':'').money($pr),'old'=>$off?money($p['price']):'','off'=>$off,'stock'=>(int)$p['stock']];};
try{
 $sel="SELECT p.id,p.name,p.slug,p.price,p.sale_price,p.stock,p.type,p.price_max,c.name cat,(SELECT file FROM product_images WHERE product_id=p.id ORDER BY id LIMIT 1) thumb";
 $from=" FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.active=1";
 $topCats=function($n){return q("SELECT c.name,c.slug,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.active=1) n FROM categories c ORDER BY n DESC,c.name LIMIT $n")->fetchAll();};
 $catShape=fn($c)=>['name'=>$c['name'],'url'=>'/category/'.$c['slug'],'n'=>(int)$c['n']];
 if($q===''){
  $rows=q($sel.$from." ORDER BY p.trending DESC,(p.stock>0) DESC,p.id DESC LIMIT 5")->fetchAll();
  jout(['ok'=>true,'q'=>'','mode'=>'trending','total'=>count($rows),'items'=>array_map($shape,$rows),'cats'=>[],'all'=>'/shop.php']);
 }
 $esc=fn($s)=>addcslashes($s,'\\%_');
 $terms=array_slice(array_values(array_unique(preg_split('/\s+/u',mb_strtolower($q),-1,PREG_SPLIT_NO_EMPTY))),0,5);
 $w='';$a=[];
 foreach($terms as $t){$w.=' AND (p.name LIKE ? OR c.name LIKE ? OR p.description LIKE ?)';$l='%'.$esc($t).'%';array_push($a,$l,$l,$l);}
 if($cs!==''){$w.=' AND c.slug=?';$a[]=$cs;}
 $n=(int)q("SELECT COUNT(*)".$from.$w,$a)->fetchColumn();
 $full=$esc(mb_strtolower($q));
 /* relevance: name starts with > name contains > category matches; in-stock first */
 $rows=q($sel.",((p.name LIKE ?)*4+(p.name LIKE ?)*2+(c.name LIKE ?)) rel".$from.$w." ORDER BY rel DESC,(p.stock>0) DESC,p.id DESC LIMIT $lim",array_merge([$full.'%','%'.$full.'%','%'.$full.'%'],$a))->fetchAll();
 $cats=[];
 if($cs===''){
  if($rows||$n){$cats=q("SELECT c.name,c.slug,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.active=1) n FROM categories c WHERE c.name LIKE ? HAVING n>0 ORDER BY n DESC LIMIT 3",['%'.$full.'%'])->fetchAll();}
  else $cats=$topCats(6); /* nothing found: offer categories to browse instead */
 }
 jout(['ok'=>true,'q'=>$q,'mode'=>'results','total'=>$n,'items'=>array_map($shape,$rows),'cats'=>array_map($catShape,$cats),'all'=>'/shop.php?'.http_build_query(array_filter(['q'=>$q,'cat'=>$cs]))]);
}catch(Throwable $e){jout(['ok'=>false],500);}
