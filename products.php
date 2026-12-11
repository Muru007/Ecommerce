<?php if(!defined('ADM'))exit;

const EFF_PRICE='(CASE WHEN p.sale_price>0 AND p.sale_price<p.price THEN p.sale_price ELSE p.price END)';
const PFLAGS=['trending'=>'Trending','new_arrival'=>'New arrival','hot_deal'=>'Hot deal'];
const PW_MAXVAR=120;

function prod_filters(){
 $w=[];$a=[];
 if($q=gstr('q')){$like='%'.str_replace(['%','_'],['\\%','\\_'],$q).'%';$w[]='(p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)';array_push($a,$like,$like,$like);}
 $c=gstr('cat');if($c==='none')$w[]='p.category_id IS NULL';elseif($c!==''&&ctype_digit($c)){$w[]='p.category_id=?';$a[]=(int)$c;}
 $s=gstr('status');if($s==='active')$w[]='p.active=1';elseif($s==='hidden')$w[]='p.active=0';
 $t=gstr('type');if($t==='simple'||$t==='variable'){$w[]='p.type=?';$a[]=$t;}
 $k=gstr('stock');if($k==='in')$w[]='p.stock>'.LOW_STOCK;elseif($k==='low')$w[]='(p.stock>0 AND p.stock<='.LOW_STOCK.')';elseif($k==='out')$w[]='p.stock<=0';
 $f=gstr('flag');if(isset(PFLAGS[$f]))$w[]="p.$f=1";elseif($f==='sale')$w[]='(p.sale_price>0 AND p.sale_price<p.price)';
 if(gstr('pmin')!==''){$w[]=EFF_PRICE.'>=?';$a[]=(float)$_GET['pmin'];}
 if(gstr('pmax')!==''){$w[]=EFF_PRICE.'<=?';$a[]=(float)$_GET['pmax'];}
 return [$w?' WHERE '.implode(' AND ',$w):'',$a];
}
function prod_sort(){
 $m=['new'=>'p.id DESC','old'=>'p.id ASC','name'=>'p.name ASC','name_d'=>'p.name DESC','price_a'=>EFF_PRICE.' ASC','price_d'=>EFF_PRICE.' DESC','stock_a'=>'p.stock ASC,p.name','stock_d'=>'p.stock DESC,p.name'];
 $k=$_GET['sort']??'new';return [isset($m[$k])?$k:'new',$m[$k]??$m['new']];
}
function prod_delete($id){unlinkImg($id);q("DELETE FROM products WHERE id=?",[$id]);}

/* Optional shipping columns (weight / dimensions / note). Added once, only if missing. Everything else already exists (v9 schema in lib.php). */
function pw_schema(){static $done;if($done)return;$done=true;
 foreach(['weight'=>'DECIMAL(8,2) NULL','dimensions'=>'VARCHAR(60) NULL','ship_note'=>'VARCHAR(255) NULL'] as $c=>$def){
  try{q("SELECT `$c` FROM products LIMIT 0");}catch(Throwable $e){try{db()->exec("ALTER TABLE products ADD `$c` $def");}catch(Throwable $x){}}}}

/* ---------------- state sent to the wizard ---------------- */
function pw_num($v){$v=(float)$v;return $v>0?rtrim(rtrim(number_format($v,2,'.',''),'0'),'.'):'';}
function pw_state($p){
 $id=(int)($p['id']??0);$type=in_array($p['type']??'',['simple','variable'],true)?$p['type']:'';
 $mg=(int)($p['manage_stock']??1);
 $f=['name'=>(string)($p['name']??''),'short_desc'=>(string)($p['short_desc']??''),'description'=>(string)($p['description']??''),'category_id'=>(int)($p['category_id']??0),
  'price'=>pw_num($p['price']??0),'sale_price'=>pw_num($p['sale_price']??0),'sku'=>(string)($p['sku']??''),'manage_stock'=>$mg?1:0,
  'stock'=>($mg&&$id)?(string)max(0,(int)$p['stock']):($id?'':'0'),'stock_status'=>(($p['stock_status']??'instock')==='outofstock'||($id&&!$mg&&(int)$p['stock']<=0))?'outofstock':'instock',
  'low_stock'=>(string)max(0,(int)($p['low_stock']??5)),'max_qty'=>(int)($p['max_qty']??0)>0?(string)(int)$p['max_qty']:'',
  'weight'=>pw_num($p['weight']??0),'dimensions'=>(string)($p['dimensions']??''),'ship_note'=>(string)($p['ship_note']??''),
  'meta_title'=>(string)($p['meta_title']??''),'meta_desc'=>(string)($p['meta_desc']??''),
  'active'=>$id?((int)$p['active']?1:0):1,'trending'=>(int)($p['trending']??0)?1:0,'new_arrival'=>(int)($p['new_arrival']??0)?1:0,'hot_deal'=>(int)($p['hot_deal']??0)?1:0];
 $imgs=[];$attrs=[];$vars=[];$note='';
 if($id){
  foreach(q("SELECT id,file FROM product_images WHERE product_id=? ORDER BY id",[$id]) as $r)$imgs[]=['k'=>'e:'.$r['id'],'id'=>(int)$r['id'],'file'=>$r['file']];
  foreach(q("SELECT id,name,for_variation FROM product_attributes WHERE product_id=? ORDER BY sort,id",[$id])->fetchAll() as $a){
   $vals=[];foreach(q("SELECT id,value,swatch FROM product_attr_values WHERE attribute_id=? ORDER BY sort,id",[$a['id']]) as $v)$vals[]=['uid'=>'v:'.$v['id'],'v'=>$v['value'],'sw'=>preg_match('/^#[0-9a-f]{6}$/i',(string)$v['swatch'])?$v['swatch']:''];
   $attrs[]=['uid'=>'a:'.$a['id'],'name'=>$a['name'],'fv'=>(int)$a['for_variation']?1:0,'vals'=>$vals];}
  $rows=q("SELECT * FROM product_variations WHERE product_id=? ORDER BY sort,id",[$id])->fetchAll();$map=[];
  if($rows){$ids=array_map(fn($r)=>(int)$r['id'],$rows);$in=implode(',',array_fill(0,count($ids),'?'));
   foreach(q("SELECT variation_id,value_id FROM product_variation_values WHERE variation_id IN($in)",$ids) as $r)$map[(int)$r['variation_id']][]='v:'.$r['value_id'];}
  foreach($rows as $r)$vars[]=['uid'=>'x:'.$r['id'],'vals'=>$map[(int)$r['id']]??[],'sku'=>(string)$r['sku'],'price'=>pw_num($r['price']),'sale'=>pw_num($r['sale_price']),'stock'=>$r['stock']===null?'':(string)(int)$r['stock'],'img'=>(string)($r['image']??''),'on'=>(int)$r['active']?1:0];
  /* products made with the previous editor kept their options as JSON (columns ptype/attrs): bring them into the wizard */
  if(!$attrs){try{$o=q("SELECT ptype,attrs FROM products WHERE id=?",[$id])->fetch();
   if($o&&$o['ptype']==='variable'&&($j=json_decode((string)$o['attrs'],true))&&is_array($j)){$type='variable';$n=0;
    foreach($j as $a){$vals=[];foreach((array)($a['values']??[]) as $v)$vals[]=['uid'=>'n:i'.(++$n),'v'=>(string)$v,'sw'=>''];if($vals)$attrs[]=['uid'=>'n:i'.(++$n),'name'=>(string)($a['name']??''),'fv'=>1,'vals'=>$vals];}
    if($attrs)$note='This product was set up with the older editor. Its options were carried over - generate the variations and review them before saving.';}}catch(Throwable $e){}}
 }
 return ['id'=>$id,'type'=>$type,'f'=>$f,'images'=>$imgs,'attrs'=>$attrs,'vars'=>$vars,'note'=>$note,'unlim'=>STOCK_UNLIM,'maxvar'=>PW_MAXVAR,
  'slug'=>(string)($p['slug']??'')];
}

/* ---------------- save (one atomic request from the wizard) ---------------- */
function pw_err($step,$field,$msg){jout(['ok'=>false,'errors'=>[['step'=>$step,'field'=>$field,'msg'=>$msg]],'msg'=>$msg],422);}
function pw_money($v){return round(max(0,(float)$v),2);}
function pw_sku($v,$step,$field){$v=trim((string)$v);if($v==='')return null;if(!preg_match('/^[A-Za-z0-9._\/-]{1,80}$/',$v))pw_err($step,$field,'The SKU may use letters, numbers, dots, dashes, slashes and underscores.');return $v;}
function pw_save(){
 pw_schema();
 $d=json_decode((string)($_POST['data']??''),true);
 if(!is_array($d))jout(['ok'=>false,'msg'=>'The form data could not be read. Please try again.'],400);
 $id=(int)($d['id']??0);$old=null;
 if($id){$old=q("SELECT * FROM products WHERE id=?",[$id])->fetch();if(!$old)jout(['ok'=>false,'msg'=>'This product no longer exists.'],404);}
 $type=($d['type']??'')==='variable'?'variable':(($d['type']??'')==='simple'?'simple':'');
 if(!$type)pw_err('type','ptype','Choose Simple or Variable product first.');
 $f=(array)($d['f']??[]);
 $name=trim(mb_substr((string)($f['name']??''),0,200));if(mb_strlen($name)<2)pw_err('basics','name','Enter a product name (at least 2 characters).');
 $cat=(int)($f['category_id']??0);if($cat&&!q("SELECT 1 FROM categories WHERE id=?",[$cat])->fetchColumn())$cat=0;
 $desc=trim((string)($f['description']??''));$short=trim(mb_substr((string)($f['short_desc']??''),0,500));
 $mt=trim(mb_substr((string)($f['meta_title']??''),0,255));$md=trim(mb_substr((string)($f['meta_desc']??''),0,320));
 $act=!empty($f['active'])?1:0;$fl=[];foreach(array_keys(PFLAGS) as $k)$fl[$k]=!empty($f[$k])?1:0;
 $weight=(float)($f['weight']??0);if($weight<0)pw_err('price','weight','Weight cannot be negative.');
 $dim=trim(mb_substr((string)($f['dimensions']??''),0,60));$sn=trim(mb_substr((string)($f['ship_note']??''),0,255));
 foreach(['low_stock','max_qty'] as $k)if(trim((string)($f[$k]??''))!==''&&!preg_match('/^\d+$/',trim((string)$f[$k])))pw_err($type==='variable'?'vars':'price',$k,'Enter a whole number (0 or more).');
 $low=trim((string)($f['low_stock']??''))===''?5:(int)$f['low_stock'];$maxq=trim((string)($f['max_qty']??''))===''?0:(int)$f['max_qty'];
 $price=0;$sale=0;$stock=0;$mg=1;$ss='instock';$sku=null;
 if($type==='simple'){
  $price=pw_money($f['price']??0);$sale=pw_money($f['sale_price']??0);
  if($price<=0)pw_err('price','price','Enter a regular price above zero.');
  if($sale>0&&$sale>=$price)pw_err('price','sale_price','The sale price must be lower than the regular price. Leave it empty if the product is not on offer.');
  $mg=!empty($f['manage_stock'])?1:0;$sku=pw_sku($f['sku']??'','price','sku');
  if($mg){$s=trim((string)($f['stock']??''));if($s!==''&&!preg_match('/^\d+$/',$s))pw_err('price','stock','Stock must be a whole number (0 or more).');$stock=(int)$s;$ss=$stock>0?'instock':'outofstock';}
  else{$ss=(($f['stock_status']??'instock')==='outofstock')?'outofstock':'instock';$stock=$ss==='outofstock'?0:STOCK_UNLIM;}
 }
 /* ---- attributes + variations (variable only) ---- */
 $attrs=[];$vars=[];
 if($type==='variable'){
  $seen=[];$fvN=0;
  foreach((array)($d['attrs']??[]) as $a){$an=trim(mb_substr((string)($a['name']??''),0,80));if($an==='')pw_err('attrs','attr','Every attribute needs a name.');
   if(isset($seen[mb_strtolower($an)]))pw_err('attrs','attr','Attribute names must be different: "'.$an.'" is used twice.');$seen[mb_strtolower($an)]=1;
   $vals=[];$vs=[];foreach((array)($a['vals']??[]) as $v){$t=trim(mb_substr((string)($v['v']??''),0,100));if($t==='')continue;if(isset($vs[mb_strtolower($t)]))pw_err('attrs','attr','"'.$an.'" lists the value "'.$t.'" twice.');$vs[mb_strtolower($t)]=1;
    $vals[]=['uid'=>(string)($v['uid']??''),'v'=>$t,'sw'=>preg_match('/^#[0-9a-f]{6}$/i',(string)($v['sw']??''))?strtoupper($v['sw']):null];}
   if(!$vals)pw_err('attrs','attr','Add at least one value to "'.$an.'".');if(count($vals)>60)pw_err('attrs','attr','"'.$an.'" has too many values (60 at most).');
   $fv=!empty($a['fv'])?1:0;$fvN+=$fv;$attrs[]=['uid'=>(string)($a['uid']??''),'name'=>$an,'fv'=>$fv,'vals'=>$vals];}
  if(count($attrs)>8)pw_err('attrs','attr','Use 8 attributes at most.');
  if(!$fvN)pw_err('attrs','attr','Add at least one attribute that is used for variations, for example Size or Colour.');
  $vsku=[];$vars=[];$any=false;
  foreach((array)($d['vars']??[]) as $x){$on=!empty($x['on'])?1:0;$vp=pw_money($x['price']??0);$vs=pw_money($x['sale']??0);$lab=(string)($x['label']??'this variation');
   if($on){if($vp<=0)pw_err('vars','var:'.$x['uid'],'Enter a price for "'.$lab.'".');if($vs>0&&$vs>=$vp)pw_err('vars','var:'.$x['uid'],'The sale price must be lower than the regular price for "'.$lab.'".');$any=true;}
   $st=trim((string)($x['stock']??''));if($st!==''&&!preg_match('/^\d+$/',$st))pw_err('vars','var:'.$x['uid'],'Stock must be a whole number for "'.$lab.'" (or empty for untracked).');
   $k=pw_sku($x['sku']??'','vars','var:'.$x['uid']);if($k!==null){if(isset($vsku[mb_strtolower($k)]))pw_err('vars','var:'.$x['uid'],'The SKU "'.$k.'" is used by more than one variation.');$vsku[mb_strtolower($k)]=1;}
   $vars[]=['uid'=>(string)$x['uid'],'vals'=>array_values(array_map('strval',(array)($x['vals']??[]))),'sku'=>$k,'price'=>$vp,'sale'=>$vs>0&&$vs<$vp?$vs:0,'stock'=>$st===''?null:(int)$st,'img'=>$x['img']??null,'on'=>$on];}
  if(!$vars)pw_err('vars','gen','Generate the variations before saving.');
  if(count($vars)>PW_MAXVAR)pw_err('vars','gen','A product can have '.PW_MAXVAR.' variations at most. Remove an attribute value or two.');
  if(!$any)pw_err('vars','gen','Turn on at least one variation.');
 }
 /* ---- images (new uploads first, so a database failure can clean them up) ---- */
 $newFiles=[];$f2=$_FILES['images']??null;
 if($f2&&is_array($f2['tmp_name'])){foreach($f2['tmp_name'] as $k=>$t){$er=$f2['error'][$k]??UPLOAD_ERR_NO_FILE;if($er===UPLOAD_ERR_NO_FILE)continue;
  if($er!==UPLOAD_ERR_OK||!is_uploaded_file($t)||$f2['size'][$k]>12e6){foreach($newFiles as $n)@unlink(dirname(__DIR__,2).'/uploads/'.$n);pw_err('media','images','One of the images could not be uploaded (use JPG, PNG or WebP under 12 MB).');}
  $n=saveImg($t);if(!$n){foreach($newFiles as $z)@unlink(dirname(__DIR__,2).'/uploads/'.$z);pw_err('media','images','One of the images is not a valid JPG, PNG or WebP file.');}$newFiles[$k]=$n;}}
 $oldRows=$id?q("SELECT id,file FROM product_images WHERE product_id=? ORDER BY id",[$id])->fetchAll():[];$oldById=[];foreach($oldRows as $r)$oldById[(int)$r['id']]=$r['file'];
 $final=[];$keyFile=[]; /* gallery key (from the browser) => stored file name */
 foreach((array)($d['images']??[]) as $im){$k=(string)($im['k']??'');$file=null;
  if(isset($im['e'])&&isset($oldById[(int)$im['e']]))$file=$oldById[(int)$im['e']];elseif(isset($im['n'])&&isset($newFiles[(int)$im['n']]))$file=$newFiles[(int)$im['n']];
  if($file!==null&&!in_array($file,$final,true)){$final[]=$file;$keyFile[$k]=$file;}}
 foreach($newFiles as $n)if(!in_array($n,$final,true))@unlink(dirname(__DIR__,2).'/uploads/'.$n); /* uploaded but removed again before saving */
 $db=db();$drop=[];
 try{
  $db->beginTransaction();
  if($id){
   q("UPDATE products SET name=?,category_id=?,description=?,short_desc=?,price=?,sale_price=?,stock=?,active=?,trending=?,new_arrival=?,hot_deal=?,type=?,sku=?,manage_stock=?,stock_status=?,low_stock=?,max_qty=?,meta_title=?,meta_desc=?,weight=?,dimensions=?,ship_note=? WHERE id=?",
    [$name,$cat?:null,$desc,$short!==''?$short:null,$price,$sale,$stock,$act,$fl['trending'],$fl['new_arrival'],$fl['hot_deal'],$type,$sku,$mg,$ss,$low,$maxq,$mt!==''?$mt:null,$md!==''?$md:null,$weight>0?$weight:null,$dim!==''?$dim:null,$sn!==''?$sn:null,$id]);
  }else{
   $base=slug($name);$sl=$base;$i=1;while(q("SELECT 1 FROM products WHERE slug=?",[$sl])->fetchColumn()){$i++;$sl=$base.'-'.$i;if($i>50){$sl=$base.'-'.bin2hex(random_bytes(3));break;}}
   q("INSERT INTO products(name,slug,category_id,description,short_desc,price,sale_price,stock,active,trending,new_arrival,hot_deal,type,sku,manage_stock,stock_status,low_stock,max_qty,meta_title,meta_desc,weight,dimensions,ship_note) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
    [$name,$sl,$cat?:null,$desc,$short!==''?$short:null,$price,$sale,$stock,$act,$fl['trending'],$fl['new_arrival'],$fl['hot_deal'],$type,$sku,$mg,$ss,$low,$maxq,$mt!==''?$mt:null,$md!==''?$md:null,$weight>0?$weight:null,$dim!==''?$dim:null,$sn!==''?$sn:null]);
   $id=(int)$db->lastInsertId();
  }
  /* gallery: rows are ordered by id and the first one is the cover, so the stored files are re-assigned in the new order */
  $ids=array_map(fn($r)=>(int)$r['id'],$oldRows);$m=count($final);
  foreach($final as $i=>$file){if(isset($ids[$i]))q("UPDATE product_images SET file=? WHERE id=?",[$file,$ids[$i]]);else q("INSERT INTO product_images(product_id,file) VALUES(?,?)",[$id,$file]);}
  for($i=$m;$i<count($ids);$i++)q("DELETE FROM product_images WHERE id=?",[$ids[$i]]);
  foreach($oldById as $file)if(!in_array($file,$final,true))$drop[]=$file;
  /* attributes + variations */
  if($type==='simple'){
   q("DELETE FROM product_variation_values WHERE variation_id IN(SELECT id FROM product_variations WHERE product_id=?)",[$id]);
   q("DELETE FROM product_variations WHERE product_id=?",[$id]);
   q("DELETE FROM product_attr_values WHERE attribute_id IN(SELECT id FROM product_attributes WHERE product_id=?)",[$id]);
   q("DELETE FROM product_attributes WHERE product_id=?",[$id]);
  }else{
   $exA=[];foreach(q("SELECT id FROM product_attributes WHERE product_id=?",[$id]) as $r)$exA[(int)$r['id']]=1;
   $exV=[];foreach(q("SELECT v.id,v.attribute_id FROM product_attr_values v JOIN product_attributes a ON a.id=v.attribute_id WHERE a.product_id=?",[$id]) as $r)$exV[(int)$r['id']]=(int)$r['attribute_id'];
   $keepA=[];$keepV=[];$vmap=[];$fvAttr=[];
   foreach($attrs as $ai=>$a){
    if(preg_match('/^a:(\d+)$/',$a['uid'],$mm)&&isset($exA[(int)$mm[1]])){$aid=(int)$mm[1];q("UPDATE product_attributes SET name=?,for_variation=?,sort=? WHERE id=?",[$a['name'],$a['fv'],$ai,$aid]);}
    else{q("INSERT INTO product_attributes(product_id,name,for_variation,sort) VALUES(?,?,?,?)",[$id,$a['name'],$a['fv'],$ai]);$aid=(int)$db->lastInsertId();}
    $keepA[$aid]=1;
    foreach($a['vals'] as $vi=>$v){
     if(preg_match('/^v:(\d+)$/',$v['uid'],$mm)&&($exV[(int)$mm[1]]??0)===$aid){$vid=(int)$mm[1];q("UPDATE product_attr_values SET value=?,swatch=?,sort=? WHERE id=?",[$v['v'],$v['sw'],$vi,$vid]);}
     elseif(preg_match('/^v:(\d+)$/',$v['uid'],$mm)&&isset($exV[(int)$mm[1]])){$vid=(int)$mm[1];q("UPDATE product_attr_values SET attribute_id=?,value=?,swatch=?,sort=? WHERE id=?",[$aid,$v['v'],$v['sw'],$vi,$vid]);}
     else{q("INSERT INTO product_attr_values(attribute_id,value,swatch,sort) VALUES(?,?,?,?)",[$aid,$v['v'],$v['sw'],$vi]);$vid=(int)$db->lastInsertId();}
     $keepV[$vid]=1;$vmap[$v['uid']]=$vid;if($a['fv'])$fvAttr[$vid]=$aid;}
   }
   $needA=[];foreach($attrs as $a)if($a['fv'])$needA[]=1;$need=count($needA);
   /* variations: keep ids when the customer's carts/orders already point to them */
   $exVar=[];foreach(q("SELECT id FROM product_variations WHERE product_id=?",[$id]) as $r)$exVar[(int)$r['id']]=1;
   $keepVar=[];foreach($vars as $x)if(preg_match('/^x:(\d+)$/',$x['uid'],$mm)&&isset($exVar[(int)$mm[1]]))$keepVar[(int)$mm[1]]=1;
   foreach(array_keys($exVar) as $vid)if(!isset($keepVar[$vid])){q("DELETE FROM product_variation_values WHERE variation_id=?",[$vid]);q("DELETE FROM product_variations WHERE id=?",[$vid]);}
   if($keepVar)q("UPDATE product_variations SET combo=CONCAT('t',id) WHERE product_id=?",[$id]); /* free the unique combo keys while rows are re-linked */
   foreach($vars as $si=>$x){
    $vids=[];$byAttr=[];foreach($x['vals'] as $u){if(!isset($vmap[$u],$fvAttr[$vmap[$u]]))pw_err('vars','var:'.$x['uid'],'A variation uses an option that no longer exists. Press "Generate variations" again.');$vids[]=$vmap[$u];$byAttr[$fvAttr[$vmap[$u]]]=1;}
    if(count($vids)!==$need||count($byAttr)!==$need)pw_err('vars','var:'.$x['uid'],'A variation does not match your attributes. Press "Generate variations" again.');
    sort($vids);$combo=implode('-',$vids);$img=null;if($x['img']!==null&&$x['img']!==''&&isset($keyFile[(string)$x['img']]))$img=$keyFile[(string)$x['img']];
    if(preg_match('/^x:(\d+)$/',$x['uid'],$mm)&&isset($keepVar[(int)$mm[1]])){$xid=(int)$mm[1];
     q("UPDATE product_variations SET combo=?,sku=?,price=?,sale_price=?,stock=?,image=?,active=?,sort=? WHERE id=?",[$combo,$x['sku'],$x['price'],$x['sale'],$x['stock'],$img,$x['on'],$si,$xid]);
     q("DELETE FROM product_variation_values WHERE variation_id=?",[$xid]);}
    else{q("INSERT INTO product_variations(product_id,combo,sku,price,sale_price,stock,image,active,sort) VALUES(?,?,?,?,?,?,?,?,?)",[$id,$combo,$x['sku'],$x['price'],$x['sale'],$x['stock'],$img,$x['on'],$si]);$xid=(int)$db->lastInsertId();}
    foreach($vids as $v)q("INSERT INTO product_variation_values(variation_id,value_id) VALUES(?,?)",[$xid,$v]);
   }
   foreach(array_keys($exV) as $vid)if(!isset($keepV[$vid])){q("DELETE FROM product_variation_values WHERE value_id=?",[$vid]);q("DELETE FROM product_attr_values WHERE id=?",[$vid]);}
   foreach(array_keys($exA) as $aid)if(!isset($keepA[$aid]))q("DELETE FROM product_attributes WHERE id=?",[$aid]);
   recalcVariable($id);
  }
  $db->commit();
 }catch(Throwable $e){
  if($db->inTransaction())$db->rollBack();
  foreach($final as $file)if(!in_array($file,$oldById,true))@unlink(dirname(__DIR__,2).'/uploads/'.$file);
  jout(['ok'=>false,'msg'=>'Could not save the product: '.(strpos($e->getMessage(),'Duplicate')!==false?'two variations have the same combination of options.':'a database error occurred.')],500);
 }
 foreach($drop as $file)@unlink(dirname(__DIR__,2).'/uploads/'.$file);
 $slug=(string)q("SELECT slug FROM products WHERE id=?",[$id])->fetchColumn();
 jout(['ok'=>true,'id'=>$id,'t'=>csrf(),'name'=>$name,'active'=>$act,'edit'=>'?p=products&edit='.$id,'view'=>'/product/'.$slug,'msg'=>$act?'Product published.':'Product saved as a draft.']);
}

function mod_post(){
 /* inline actions (AJAX) */
 if(isset($_POST['act'])){
  if($_POST['act']==='pw_save')pw_save();
  $id=(int)($_POST['id']??0);
  if($_POST['act']==='stock'){
   if(q("SELECT type FROM products WHERE id=?",[$id])->fetchColumn()==='variable')jout(['ok'=>false,'msg'=>'Stock is set per variation. Open the product to change it.'],422);
   $n=max(0,(int)$_POST['stock']);q("UPDATE products SET stock=?,stock_status=?,manage_stock=1 WHERE id=?",[$n,$n>0?'instock':'outofstock',$id]);jout(['ok'=>true,'stock'=>$n,'badge'=>stockBadge($n),'msg'=>'Stock updated.']);}
  if($_POST['act']==='toggle'){q("UPDATE products SET active=1-active WHERE id=?",[$id]);$v=(int)q("SELECT active FROM products WHERE id=?",[$id])->fetchColumn();jout(['ok'=>true,'active'=>$v,'msg'=>$v?'Product is now visible.':'Product hidden from the store.']);}
  jout(['ok'=>false,'msg'=>'Unknown action.'],400);
 }
 if(isset($_POST['del'])){prod_delete((int)$_POST['del']);aflash('Product deleted.');redir('?p=products');}
 if(isset($_POST['bulk'])){
  $ids=array_values(array_filter(array_map('intval',$_POST['ids']??[])));$op=$_POST['bulk'];
  if(!$ids||$op===''){aflash('Select products and choose an action.','er');redir(back('?p=products'));}
  $in=implode(',',array_fill(0,count($ids),'?'));$n=count($ids);
  if($op==='show'){q("UPDATE products SET active=1 WHERE id IN($in)",$ids);aflash("$n product(s) are now visible.");}
  elseif($op==='hide'){q("UPDATE products SET active=0 WHERE id IN($in)",$ids);aflash("$n product(s) hidden.");}
  elseif($op==='delete'){foreach($ids as $i)prod_delete($i);aflash("$n product(s) deleted.");}
  elseif(preg_match('/^(trending|new_arrival|hot_deal)_(on|off)$/',$op,$m)){q("UPDATE products SET {$m[1]}=? WHERE id IN($in)",array_merge([$m[2]==='on'?1:0],$ids));aflash("$n product(s) updated.");}
  elseif(str_starts_with($op,'cat:')){$c=(int)substr($op,4);if($c&&!q("SELECT 1 FROM categories WHERE id=?",[$c])->fetchColumn())$c=0;q("UPDATE products SET category_id=? WHERE id IN($in)",array_merge([$c?:null],$ids));aflash("$n product(s) moved.");}
  else aflash('Unknown action.','er');
  redir(back('?p=products'));
 }
}

function mod_raw(){
 if(!isset($_GET['export']))return;
 [$w,$a]=prod_filters();[,$ord]=prod_sort();$rows=[];
 foreach(q("SELECT p.*,c.name cn FROM products p LEFT JOIN categories c ON c.id=p.category_id$w ORDER BY $ord",$a)->fetchAll() as $r)
  $rows[]=[$r['id'],$r['name'],$r['type']==='variable'?'Variable':'Simple',$r['sku'],$r['cn'],$r['price'],$r['sale_price'],$r['stock'],$r['active']?'Visible':'Hidden',$r['trending']?'Y':'',$r['new_arrival']?'Y':'',$r['hot_deal']?'Y':''];
 csvOut('products',['ID','Name','Type','SKU','Category','Regular price','Sale price','Stock','Status','Trending','New','Hot deal'],$rows);
}

function mod_view(){
 pw_schema();
 if(isset($_GET['edit'])||isset($_GET['new']))return prod_form();
 prod_list();
}

function prod_list(){
 [$w,$a]=prod_filters();[$sk,$ord]=prod_sort();$per=20;$pg=max(1,gint('pg',1));
 $total=(int)q("SELECT COUNT(*) FROM products p$w",$a)->fetchColumn();
 $rows=q("SELECT p.*,c.name cn,(SELECT file FROM product_images WHERE product_id=p.id ORDER BY id LIMIT 1) thumb,(SELECT COUNT(*) FROM product_variations WHERE product_id=p.id) nv FROM products p LEFT JOIN categories c ON c.id=p.category_id$w ORDER BY $ord LIMIT $per OFFSET ".(($pg-1)*$per),$a)->fetchAll();
 $st=q("SELECT COUNT(*) t,COALESCE(SUM(CASE WHEN active=1 THEN 1 ELSE 0 END),0) a,COALESCE(SUM(CASE WHEN stock>0 AND stock<=".LOW_STOCK." THEN 1 ELSE 0 END),0) l,COALESCE(SUM(CASE WHEN stock<=0 THEN 1 ELSE 0 END),0) o FROM products")->fetch();
 $cats=q("SELECT id,name FROM categories ORDER BY name")->fetchAll();
 echo pageHead('Products','Manage your catalogue, pricing and stock.','<a class="btn btn-g" href="'.h(qs(['export'=>1],['pg'])).'">'.ai('download').'<span>Export</span></a><a class="btn btn-p" href="?p=products&new=1">'.ai('plus').'<span>Add product</span></a>');
 echo '<div class="stats"><a class="stat" href="?p=products"><small>All products</small><b>'.(int)$st['t'].'</b></a><a class="stat" href="?p=products&status=active"><small>Visible</small><b>'.(int)$st['a'].'</b></a><a class="stat warn" href="?p=products&stock=low"><small>Low stock</small><b>'.(int)$st['l'].'</b></a><a class="stat bad" href="?p=products&stock=out"><small>Out of stock</small><b>'.(int)$st['o'].'</b></a></div>';
 $catopts=['none'=>'Uncategorised'];foreach($cats as $c)$catopts[$c['id']]=$c['name'];
 echo '<form class="card toolbar" method="get"><input type="hidden" name="p" value="products">
 <label class="srch">'.ai('search').'<input type="search" name="q" value="'.h(gstr('q')).'" placeholder="Search products" aria-label="Search products"></label>
 <select name="cat" aria-label="Category" data-auto><option value="">All categories</option>'.opts($catopts,gstr('cat')).'</select>
 <select name="status" aria-label="Visibility" data-auto><option value="">Any visibility</option>'.opts(['active'=>'Visible','hidden'=>'Hidden'],gstr('status')).'</select>
 <select name="stock" aria-label="Stock" data-auto><option value="">Any stock</option>'.opts(['in'=>'In stock','low'=>'Low stock (≤'.LOW_STOCK.')','out'=>'Out of stock'],gstr('stock')).'</select>
 <select name="type" aria-label="Product type" data-auto><option value="">Any type</option>'.opts(['simple'=>'Simple','variable'=>'Variable'],gstr('type')).'</select>
 <select name="flag" aria-label="Badge" data-auto><option value="">Any badge</option>'.opts(['trending'=>'Trending','new_arrival'=>'New arrival','hot_deal'=>'Hot deal','sale'=>'On sale'],gstr('flag')).'</select>
 <label class="fl-i fl-i-inline"><span>Min KES</span><input type="number" min="0" name="pmin" value="'.h(gstr('pmin')).'" inputmode="numeric"></label>
 <label class="fl-i fl-i-inline"><span>Max KES</span><input type="number" min="0" name="pmax" value="'.h(gstr('pmax')).'" inputmode="numeric"></label>
 <select name="sort" aria-label="Sort" data-auto>'.opts(['new'=>'Newest first','old'=>'Oldest first','name'=>'Name A–Z','name_d'=>'Name Z–A','price_a'=>'Price: low to high','price_d'=>'Price: high to low','stock_a'=>'Stock: low to high','stock_d'=>'Stock: high to low'],$sk).'</select>
 <button class="btn btn-p btn-sm">Apply</button><a class="btn btn-g btn-sm" href="?p=products">Reset</a></form>';
 if(!$rows){echo empty_state('No products found','Adjust the filters or add a new product.','<a class="btn btn-p" href="?p=products&new=1">'.ai('plus').'<span>Add product</span></a>');return;}
 echo '<form method="post" id="bulkf" class="card tcard">'.tk().'<div class="bulk" id="bulkbar" hidden><b><span id="bulkn">0</span> selected</b><select name="bulk" aria-label="Bulk action" data-confirm-if="delete"><option value="">Bulk action…</option><optgroup label="Visibility"><option value="show">Make visible</option><option value="hide">Hide from store</option></optgroup><optgroup label="Badges">';
 foreach(PFLAGS as $k=>$l)echo '<option value="'.$k.'_on">Mark as '.h($l).'</option><option value="'.$k.'_off">Remove '.h($l).'</option>';
 echo '</optgroup><optgroup label="Move to category"><option value="cat:0">Uncategorised</option>';foreach($cats as $c)echo '<option value="cat:'.$c['id'].'">'.h($c['name']).'</option>';
 echo '</optgroup><optgroup label="Danger"><option value="delete">Delete products</option></optgroup></select><button class="btn btn-p btn-sm" data-bulk-go>Apply</button></div>
 <div class="tw"><table class="tbl"><thead><tr><th class="ck"><input type="checkbox" data-all aria-label="Select all"></th><th>Product</th><th>Category</th><th class="r">Price</th><th>Stock</th><th>Visible</th><th></th></tr></thead><tbody>';
 foreach($rows as $r){
  $on=$r['sale_price']>0&&$r['sale_price']<$r['price'];$e='?p=products&edit='.$r['id'];
  echo '<tr data-id="'.$r['id'].'"><td class="ck" data-label=""><input type="checkbox" name="ids[]" value="'.$r['id'].'" data-row aria-label="Select '.h($r['name']).'"></td>
  <td data-label="Product"><span class="pcell"><img class="tn" src="'.h(thumb($r)).'" alt="" loading="lazy"><span><a class="strong" href="'.$e.'">'.h($r['name']).'</a><span class="chips">';
  foreach(PFLAGS as $k=>$l)if($r[$k])echo '<i class="mini">'.h($l).'</i>';
  if(($r['type']??'')==='variable')echo '<i class="mini mini-v">Variable'.((int)$r['nv']?' &middot; '.(int)$r['nv']:'').'</i>';
  if($on)echo '<i class="mini mini-r">On offer -'.round(100-$r['sale_price']/$r['price']*100).'%</i>';
  echo '</span></span></span></td><td data-label="Category">'.($r['cn']?h($r['cn']):'<span class="mute">—</span>').'</td>
  <td data-label="Price" class="r"><b>'.((($r['type']??'')==='variable')?'From ':'').money(price($r)).'</b>'.($on&&($r['type']??'')!=='variable'?'<small><s>'.money($r['price']).'</s></small>':'').((($r['type']??'')==='variable'&&(float)$r['price_max']>price($r)+0.001)?'<small>to '.money($r['price_max']).'</small>':'').'</td>
  <td data-label="Stock">'.((($r['type']??'')==='variable')?'<span class="stk"><span class="mute">'.((int)$r['stock']>=STOCK_UNLIM?'Untracked':(int)$r['stock'].' in total').'</span><span class="stk-b">'.stockBadge($r['stock']).'</span></span>':'<span class="stk"><input type="number" min="0" class="qty" value="'.(int)$r['stock'].'" data-stock="'.$r['id'].'" aria-label="Stock for '.h($r['name']).'"><span class="stk-b">'.stockBadge($r['stock']).'</span></span>').'</td>
  <td data-label="Visible"><label class="sw"><input type="checkbox" data-toggle="'.$r['id'].'" '.($r['active']?'checked':'').' aria-label="Visible on store"><i></i></label></td>
  <td class="act"><a class="icon-b" href="'.$e.'" title="Edit" aria-label="Edit '.h($r['name']).'">'.ai('edit').'</a><a class="icon-b" href="/product/'.h($r['slug']).'" target="_blank" rel="noopener" title="View on store" aria-label="View on store">'.ai('eye').'</a><button type="submit" class="icon-b danger" name="del" value="'.$r['id'].'" formnovalidate data-confirm="Delete “'.h($r['name']).'”? Its images are removed too." title="Delete" aria-label="Delete '.h($r['name']).'">'.ai('trash').'</button></td></tr>';
 }
 echo '</tbody></table></div>'.pager($total,$per,$pg).'</form>';
}


function prod_form(){
 $id=(int)($_GET['edit']??0);
 $p=$id?q("SELECT * FROM products WHERE id=?",[$id])->fetch():null;
 if($id&&!$p){echo empty_state('Product not found','It may have been deleted.','<a class="btn btn-p" href="?p=products">Back to products</a>');return;}
 $S=pw_state($p?:[]);
 $cats=q("SELECT id,name FROM categories ORDER BY name")->fetchAll();
 $f=$S['f'];
 echo '<div class="crumbs"><a href="?p=products">'.ai('left').'Products</a></div>';
 echo pageHead($id?'Edit product':'Add product',$id?$f['name']:'A guided set-up - choose the product type first.',$id?'<a class="btn btn-g" href="/product/'.h($S['slug']).'" target="_blank" rel="noopener">'.ai('eye').'<span>View on store</span></a>':'');
 echo '<form id="pw" class="pw" autocomplete="off" novalidate>'.tk();
 echo '<nav class="pw-steps" id="pw-steps" aria-label="Progress"><div class="pw-meter" aria-hidden="true"><i id="pw-meter"></i></div><ol id="pw-ol"></ol><p class="pw-now" id="pw-now" aria-live="polite"></p></nav>';
 echo '<div class="pw-alert" id="pw-alert" role="alert" hidden></div>';
 if($S['note'])echo '<p class="alert alert-info pw-note">'.ai('info').h($S['note']).'</p>';

 /* ---- step: type ---- */
 echo '<section class="pw-p" data-step="type" hidden><header class="pw-h"><h2>What kind of product are you adding?</h2><p>This decides which steps and fields come next. You can change it later.</p></header>
 <div class="pw-types" role="radiogroup" aria-label="Product type">
  <label class="pw-type"><input type="radio" name="ptype" value="simple"><span class="pw-tc"><i class="pw-ti">'.ai('box').'</i><b>Simple product</b><em>One product with one fixed price and one stock count.</em><ul><li>Name, photos and description</li><li>A single price, optional sale price</li><li>SKU and stock in one place</li></ul><small>Examples: a television, a kettle, a book</small><span class="pw-tick">'.ai('check').'</span></span></label>
  <label class="pw-type"><input type="radio" name="ptype" value="variable"><span class="pw-tc"><i class="pw-ti">'.ai('cats').'</i><b>Variable product</b><em>Comes in options such as size, colour or material.</em><ul><li>Define attributes and their values</li><li>Generate every combination automatically</li><li>Own price, stock, SKU and photo for each</li></ul><small>Examples: a T-shirt (S-XL, 3 colours), a phone (storage)</small><span class="pw-tick">'.ai('check').'</span></span></label>
 </div></section>';

 /* ---- step: basics ---- */
 echo '<section class="pw-p" data-step="basics" hidden><header class="pw-h"><h2>Product details</h2><p>What customers read first on the product page.</p></header>
 <div class="pw-grid"><div class="pw-col">
  <div class="card"><div class="stack">
   <label class="fl"><span>Product name *</span><input name="name" value="'.h($f['name']).'" maxlength="200" placeholder="e.g. Samsung 55&quot; Crystal UHD TV" data-first></label>
   <label class="fl"><span>Short description</span><input name="short_desc" value="'.h($f['short_desc']).'" maxlength="500" placeholder="One line shown under the title (optional)"></label>
   <label class="fl"><span>Description</span><textarea name="description" rows="8" placeholder="Features, what is in the box, warranty...">'.h($f['description']).'</textarea></label>
  </div></div>
  <details class="card pw-seo"><summary><b>Search listing</b><small>Optional - how the product looks on Google</small></summary><div class="stack">
   <label class="fl"><span>Meta title <em class="pw-cnt" id="pw-c-mt"></em></span><input name="meta_title" value="'.h($f['meta_title']).'" maxlength="255" placeholder="Defaults to the product name"></label>
   <label class="fl"><span>Meta description <em class="pw-cnt" id="pw-c-md"></em></span><textarea name="meta_desc" rows="2" maxlength="320" placeholder="Defaults to the short description">'.h($f['meta_desc']).'</textarea></label>
   <div class="pw-serp" aria-hidden="true"><small id="pw-su"></small><b id="pw-st"></b><span id="pw-sd"></span></div>
  </div></details>
 </div><div class="pw-col pw-side">
  <div class="card"><div class="stack"><label class="fl"><span>Category</span><select name="category_id"><option value="0">Uncategorised</option>';
 foreach($cats as $c)echo '<option value="'.$c['id'].'"'.((int)$f['category_id']===(int)$c['id']?' selected':'').'>'.h($c['name']).'</option>';
 echo '</select></label>
   <div class="fl"><span>Badges</span><div class="pw-badges">';
 foreach(PFLAGS as $k=>$l)echo '<label class="pw-b"><input type="checkbox" name="'.$k.'" value="1"'.($f[$k]?' checked':'').'><span>'.h($l).'</span></label>';
 echo '</div><small class="mute">Shown on product cards and used for the Hot Deals / New / Trending pages.</small></div>
  </div></div>
 </div></div></section>';

 /* ---- step: media ---- */
 echo '<section class="pw-p" data-step="media" hidden><header class="pw-h"><h2>Product images</h2><p>The first image is the cover. Add several to build a gallery'.'<span class="pw-onlyvar"> - you can attach an image to each variation later</span>.</p></header>
 <div class="card"><label class="drop pw-drop" id="pw-drop"><input type="file" id="pw-file" accept="image/jpeg,image/png,image/webp" multiple>'.ai('upload').'<b>Drop images here or click to browse</b><small>JPG, PNG or WebP. Large photos are optimised automatically.</small></label>
 <div class="pw-gal" id="pw-gal" aria-live="polite"></div></div></section>';

 /* ---- step: price (simple) ---- */
 echo '<section class="pw-p" data-step="price" hidden><header class="pw-h"><h2>Pricing &amp; stock</h2><p>Set what the product costs and how many you have.</p></header>
 <div class="pw-grid pw-grid-even"><div class="pw-col">
  <div class="card"><header class="card-h"><div><h2>Pricing</h2></div></header><div class="stack"><div class="row2">
   <label class="fl"><span>Regular price (KES) *</span><input name="price" type="number" min="0" step="0.01" inputmode="decimal" value="'.h($f['price']).'" placeholder="0.00"></label>
   <label class="fl"><span>Sale price (KES)</span><input name="sale_price" type="number" min="0" step="0.01" inputmode="decimal" value="'.h($f['sale_price']).'" placeholder="Optional"></label></div>
   <p class="pw-disc" id="pw-disc" hidden></p></div></div>
  <div class="card"><header class="card-h"><div><h2>Inventory</h2></div></header><div class="stack">
   <label class="fl"><span>SKU</span><input name="sku" value="'.h($f['sku']).'" maxlength="80" placeholder="Optional, e.g. TV-55-CU7000"></label>
   <label class="opt"><span><b>Track stock quantity</b><small class="mute">Turn off if you do not count this product.</small></span><span class="sw"><input type="checkbox" name="manage_stock" value="1"'.($f['manage_stock']?' checked':'').'><i></i></span></label>
   <div class="row2" id="pw-trk"><label class="fl"><span>Stock quantity</span><input name="stock" type="number" min="0" step="1" inputmode="numeric" value="'.h($f['stock']).'" placeholder="0"></label></div>
   <label class="fl" id="pw-sts" hidden><span>Availability</span><select name="stock_status"><option value="instock"'.($f['stock_status']==='instock'?' selected':'').'>In stock</option><option value="outofstock"'.($f['stock_status']==='outofstock'?' selected':'').'>Out of stock</option></select></label>
  </div></div>
 </div><div class="pw-col"><div data-ship-host="price"></div></div></div></section>';

 /* ---- step: attributes (variable) ---- */
 echo '<section class="pw-p" data-step="attrs" hidden><header class="pw-h"><h2>Attributes</h2><p>Add the options this product comes in, for example Size and Colour.</p></header>
 <div id="pw-attrs" class="pw-attrs"></div>
 <div class="card pw-newa"><header class="card-h"><div><h2>Add an attribute</h2><p>Type the values separated by commas, or use a quick start.</p></div></header>
  <div class="pw-quick" id="pw-quick"></div>
  <div class="row2 pw-na"><label class="fl"><span>Attribute name</span><input id="na-name" maxlength="80" placeholder="e.g. Size"></label><label class="fl"><span>Values</span><input id="na-vals" placeholder="e.g. S, M, L, XL"></label></div>
  <div class="pw-na-f"><label class="pw-fv"><span class="sw"><input type="checkbox" id="na-fv" checked><i></i></span><small>Customers choose this option (creates variations)</small></label><button type="button" class="btn btn-p" id="na-add">'.ai('plus').'<span>Add attribute</span></button></div></div>
 <p class="pw-sumline" id="pw-asum"></p></section>';

 /* ---- step: variations (variable) ---- */
 echo '<section class="pw-p" data-step="vars" hidden><header class="pw-h"><h2>Variations</h2><p>Every combination can have its own price, stock, SKU and photo.</p></header>
 <div class="card pw-gen"><div class="pw-gen-t"><div><b id="pw-gen-msg"></b><small class="mute" id="pw-gen-sub"></small></div><button type="button" class="btn btn-p" id="pw-gen">Generate variations</button></div>
  <div class="pw-gen-d"><label class="fl"><span>Starting price (KES)</span><input id="g-price" type="number" min="0" step="0.01" inputmode="decimal" placeholder="Optional"></label><label class="fl"><span>Starting stock</span><input id="g-stock" type="number" min="0" step="1" inputmode="numeric" placeholder="Empty = untracked"></label></div></div>
 <div class="card pw-vcard" id="pw-vcard" hidden>
  <div class="pw-vtools"><label class="srch pw-vsearch">'.ai('products').'<input type="search" id="pw-vq" placeholder="Filter variations" aria-label="Filter variations"></label>
   <div class="pw-bulk"><select id="pw-bop" aria-label="Bulk action"><option value="price">Set regular price</option><option value="sale">Set sale price</option><option value="nosale">Clear sale price</option><option value="stock">Set stock</option><option value="untrack">Stop tracking stock</option><option value="on">Enable</option><option value="off">Disable</option><option value="del">Delete</option></select><input id="pw-bval" type="number" min="0" step="0.01" inputmode="decimal" placeholder="Value" aria-label="Bulk value"><button type="button" class="btn btn-g" id="pw-bgo">Apply to <span id="pw-bn">all</span></button></div></div>
  <div class="pw-vt" id="pw-vt"></div><p class="pw-sumline" id="pw-vsum"></p></div>
 <div data-ship-host="vars"></div></section>';

 /* ---- step: review ---- */
 echo '<section class="pw-p" data-step="review" hidden><header class="pw-h"><h2>Review &amp; publish</h2><p>Check everything below. Use the pencil links to jump back and change something.</p></header><div id="pw-review"></div></section>';

 /* ---- shipping & limits card (moved into the pricing or variations step by the script) ---- */
 echo '<div class="card pw-ship" id="pw-ship"><header class="card-h"><div><h2>Shipping &amp; limits</h2><p>Optional. Shown to customers on the product page.</p></div></header><div class="stack">
  <div class="row2"><label class="fl"><span>Weight (kg)</span><input name="weight" type="number" min="0" step="0.01" inputmode="decimal" value="'.h($f['weight']).'" placeholder="0.00"></label>
  <label class="fl"><span>Dimensions</span><input name="dimensions" value="'.h($f['dimensions']).'" maxlength="60" placeholder="L x W x H, e.g. 120 x 70 x 8 cm"></label></div>
  <label class="fl"><span>Delivery note</span><input name="ship_note" value="'.h($f['ship_note']).'" maxlength="255" placeholder="e.g. Free delivery within Nairobi"></label>
  <div class="row2"><label class="fl"><span>Max per order</span><input name="max_qty" type="number" min="0" step="1" inputmode="numeric" value="'.h($f['max_qty']).'" placeholder="No limit"></label>
  <label class="fl"><span>Low-stock alert at</span><input name="low_stock" type="number" min="0" step="1" inputmode="numeric" value="'.h($f['low_stock']).'" placeholder="5"></label></div>
 </div></div>';

 /* ---- success ---- */
 echo '<section class="pw-ok" id="pw-ok" hidden><div class="pw-ok-i">'.ai('check').'</div><h2 id="pw-ok-t">Product published</h2><p id="pw-ok-m"></p><div class="pw-ok-a"><a class="btn btn-p" id="pw-ok-v" href="#" target="_blank" rel="noopener">View on store</a><a class="btn btn-g" id="pw-ok-e" href="#">Keep editing</a><a class="btn btn-g" href="?p=products&amp;new=1">Add another</a><a class="btn btn-g" href="?p=products">All products</a></div></section>';

 /* ---- action bar ---- */
 echo '<div class="pw-bar" id="pw-bar"><button type="button" class="btn btn-g" id="pw-back">'.ai('left').'<span>Back</span></button><span class="pw-bar-i" id="pw-bar-i"></span>
  <button type="button" class="btn btn-p" id="pw-next"><span>Continue</span>'.ai('right').'</button>
  <span class="pw-fin" id="pw-fin" hidden><button type="button" class="btn btn-g" id="pw-draft">Save as draft</button><button type="button" class="btn btn-p" id="pw-pub"><span>Publish product</span></button></span></div>';
 echo '</form>';
 echo '<script type="application/json" id="pw-init">'.json_encode($S,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';
 echo <<<'HTML'
<style>
.pw{--pwr:16px;max-width:1120px;margin:0 auto;padding-bottom:96px}
.pw .mute{color:var(--mu)}
.pw-note{margin-bottom:16px}
/* stepper */
.pw-steps{position:relative;background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:18px 22px 16px;margin-bottom:20px;box-shadow:0 1px 2px #0000000a}
.pw-meter{position:absolute;left:0;right:0;top:0;height:3px;border-radius:var(--r) var(--r) 0 0;overflow:hidden;background:transparent}
.pw-meter i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--g),var(--gd));transition:width .5s var(--ease)}
.pw-steps ol{list-style:none;margin:0;padding:0;display:flex;align-items:flex-start;gap:0}
.pw-steps li{flex:1;min-width:0;position:relative;text-align:center}
.pw-steps li::before{content:"";position:absolute;top:17px;left:-50%;width:100%;height:2px;background:var(--line);transition:background .4s}
.pw-steps li:first-child::before{display:none}
.pw-steps li.done::before,.pw-steps li.on::before{background:var(--g)}
.pw-s{all:unset;box-sizing:border-box;position:relative;z-index:1;display:inline-flex;flex-direction:column;align-items:center;gap:7px;padding:0 4px;cursor:pointer;max-width:100%}
.pw-s[disabled]{cursor:not-allowed;opacity:.55}
.pw-s:focus-visible{outline:2px solid var(--g);outline-offset:3px;border-radius:10px}
.pw-s i{font-style:normal;width:36px;height:36px;border-radius:50%;display:grid;place-items:center;font-weight:700;font-size:13px;background:#fff;border:2px solid var(--line);color:var(--mu);transition:.3s var(--ease)}
.pw-s i .ai{width:16px;height:16px}
.pw-s span{font-size:12px;font-weight:600;color:var(--mu);line-height:1.25;overflow:hidden;text-overflow:ellipsis;max-width:100%;transition:color .3s}
li.on .pw-s i{background:var(--ink);border-color:var(--ink);color:var(--g);box-shadow:0 0 0 5px #d4af3726;transform:scale(1.06)}
li.on .pw-s span{color:var(--tx)}
li.done .pw-s i{background:var(--g);border-color:var(--g);color:#111}
li.done .pw-s span{color:var(--tx)}
.pw-now{display:none;margin:0;font-weight:600}
.pw-now small{color:var(--mu);font-weight:500;margin-right:6px}
.pw-alert{display:flex;gap:10px;align-items:flex-start;background:#fdecea;border:1px solid #f4c7c3;color:#8f241f;padding:12px 16px;border-radius:12px;margin:0 0 16px;font-weight:600;animation:pwin .25s var(--ease)}
.pw-alert[hidden]{display:none}
/* panels */
.pw-p{animation:pwin .38s var(--ease) both}
.pw-p[hidden]{display:none}
.pw-p.back{animation-name:pwinb}
@keyframes pwin{from{opacity:0;transform:translateX(18px)}to{opacity:1;transform:none}}
@keyframes pwinb{from{opacity:0;transform:translateX(-18px)}to{opacity:1;transform:none}}
.pw-h{margin:0 0 16px}.pw-h h2{margin:0;font-size:20px;font-weight:700;letter-spacing:-.01em}.pw-h p{margin:4px 0 0;color:var(--mu)}
.pw-grid{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:18px;align-items:start}
.pw-grid-even{grid-template-columns:repeat(2,minmax(0,1fr))}
.pw-col{min-width:0}
.pw-col>.card:last-child{margin-bottom:0}
.pw .row2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.pw textarea{resize:vertical;font:inherit}
.pw .bad{border-color:var(--red)!important;box-shadow:0 0 0 4px #c7332f1f!important}
.pw .fe{color:var(--red);font-weight:600;font-size:12px}
/* type cards */
.pw-types{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.pw-type{position:relative;cursor:pointer;display:block}
.pw-type input{position:absolute;opacity:0;pointer-events:none}
.pw-tc{display:flex;flex-direction:column;gap:8px;height:100%;background:#fff;border:2px solid var(--line);border-radius:18px;padding:26px 24px;transition:.28s var(--ease);position:relative}
.pw-type:hover .pw-tc{border-color:#cfc7a6;transform:translateY(-2px);box-shadow:0 10px 30px #0000000f}
.pw-type input:focus-visible+.pw-tc{outline:3px solid var(--g);outline-offset:3px}
.pw-type input:checked+.pw-tc{border-color:var(--ink);background:#fffdf5;box-shadow:0 0 0 4px #d4af3730,0 14px 36px #00000014}
.pw-ti{width:52px;height:52px;border-radius:14px;background:#f4efdb;color:var(--gd);display:grid;place-items:center;margin-bottom:4px;transition:.28s}
.pw-ti .ai{width:26px;height:26px}
.pw-type input:checked+.pw-tc .pw-ti{background:var(--ink);color:var(--g)}
.pw-tc b{font-size:18px;letter-spacing:-.01em}
.pw-tc em{font-style:normal;color:var(--mu);font-size:13.5px}
.pw-tc ul{margin:6px 0 4px;padding:0;list-style:none;display:grid;gap:6px;font-size:13px}
.pw-tc li{position:relative;padding-left:20px}
.pw-tc li::before{content:"";position:absolute;left:2px;top:6px;width:9px;height:5px;border-left:2px solid var(--gd);border-bottom:2px solid var(--gd);transform:rotate(-45deg)}
.pw-tc small{margin-top:auto;padding-top:10px;color:var(--mu);border-top:1px dashed var(--line)}
.pw-tick{position:absolute;right:18px;top:18px;width:28px;height:28px;border-radius:50%;background:var(--g);color:#111;display:grid;place-items:center;transform:scale(0);transition:.3s var(--ease)}
.pw-tick .ai{width:15px;height:15px}
.pw-type input:checked+.pw-tc .pw-tick{transform:scale(1)}
/* misc fields */
.pw-badges{display:flex;flex-wrap:wrap;gap:8px}
.pw-b{position:relative;cursor:pointer}.pw-b input{position:absolute;opacity:0;pointer-events:none}
.pw-b span{display:inline-block;padding:8px 14px;border:1.5px solid var(--line);border-radius:50px;font-size:12.5px;font-weight:600;transition:.2s;background:#fff}
.pw-b:hover span{border-color:var(--ink)}.pw-b input:checked+span{background:var(--ink);border-color:var(--ink);color:#fff}
.pw-b input:focus-visible+span{outline:2px solid var(--g);outline-offset:2px}
.pw-seo summary{display:flex;align-items:baseline;gap:10px;cursor:pointer;list-style:none;margin:-4px 0 0}.pw-seo summary::-webkit-details-marker{display:none}
.pw-seo[open] summary{margin-bottom:14px}.pw-seo summary small{color:var(--mu)}
.pw-cnt{font-style:normal;font-weight:500;color:var(--mu);font-size:11.5px;margin-left:6px}.pw-cnt.warn{color:var(--amber)}
.pw-serp{border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff;display:grid;gap:2px;font-family:Arial,sans-serif}
.pw-serp small{color:#1e6b34;font-size:12px}.pw-serp b{color:#1a0dab;font-size:17px;font-weight:400}.pw-serp span{color:#4d5156;font-size:13px}
.pw-disc{margin:0;font-weight:600;color:var(--green)}.pw-disc[hidden]{display:none}
.pw .opt{background:#fff}
/* images */
.pw-drop{padding:34px 16px}.pw-drop.busy{opacity:.6;pointer-events:none}
.pw-gal{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px;margin-top:16px}
.pw-gal:empty{display:none}
.pw-gal figure{margin:0;position:relative;aspect-ratio:1;border-radius:14px;overflow:hidden;border:1px solid var(--line);background:#f0ede2;animation:pwin .3s var(--ease)}
.pw-gal img{width:100%;height:100%;object-fit:cover;display:block}
.pw-gal em{position:absolute;left:8px;top:8px;background:#000;color:var(--g);font:700 10px Montserrat;padding:3px 9px;border-radius:8px;font-style:normal}
.pw-gal .tb{position:absolute;left:0;right:0;bottom:0;display:flex;justify-content:space-between;gap:4px;padding:6px;background:linear-gradient(transparent,#000a)}
.pw-gal .tb button{all:unset;cursor:pointer;color:#fff;font-size:11px;font-weight:700;padding:4px 8px;border-radius:7px;background:#ffffff26}
.pw-gal .tb button:hover{background:#ffffff4d}.pw-gal .tb button:focus-visible{outline:2px solid var(--g)}
.pw-gal .rm{position:absolute;right:6px;top:6px;width:26px;height:26px;border-radius:50%;border:0;background:#000b;color:#fff;font-size:16px;line-height:1;cursor:pointer}
.pw-gal .rm:hover{background:var(--red)}
/* attributes */
.pw-attrs{display:grid;gap:14px;margin-bottom:18px}
.pw-attrs:empty{display:none}
.pw-a{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:16px 18px;animation:pwin .3s var(--ease)}
.pw-a>header{display:flex;align-items:center;gap:12px;margin-bottom:12px;flex-wrap:wrap}
.pw-an{flex:1;min-width:140px;font-weight:700;font-size:15px;padding:9px 12px;border:1.5px solid var(--line);border-radius:10px;background:#fff}
.pw-an:focus,.pw-newv:focus,.pw .pw-cv:focus{outline:0;border-color:var(--g);box-shadow:0 0 0 4px #d4af3722}
.pw-fv,.pw-fv small{display:inline-flex;align-items:center;gap:9px;cursor:pointer}.pw-fv small{color:var(--mu);font-weight:600}
.pw-vals{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.pw-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 6px 5px 12px;border-radius:50px;background:#f7f4e8;border:1px solid #e9e2c4;font-weight:600;font-size:13px;animation:pwpop .25s var(--ease)}
@keyframes pwpop{from{transform:scale(.8);opacity:0}to{transform:none;opacity:1}}
.pw-chip input[type=color]{width:20px;height:20px;border:2px solid #fff;box-shadow:0 0 0 1px #d7d0b3;border-radius:50%;padding:0;background:none;cursor:pointer;margin:0 0 0 -6px}
.pw-chip input[type=color]::-webkit-color-swatch-wrapper{padding:0}.pw-chip input[type=color]::-webkit-color-swatch{border:0;border-radius:50%}
.pw-chip button{all:unset;cursor:pointer;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;color:var(--mu);font-size:16px;line-height:1}
.pw-chip button:hover{background:var(--red);color:#fff}.pw-chip button:focus-visible{outline:2px solid var(--g)}
.pw-addv{display:inline-flex;gap:6px}.pw-newv{width:170px;padding:7px 12px;border:1.5px dashed #cfc7a6;border-radius:50px;background:#fff}
.pw-quick{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.pw-quick button{all:unset;cursor:pointer;padding:7px 14px;border:1.5px solid var(--line);border-radius:50px;font-size:12.5px;font-weight:600;background:#fff;transition:.2s}
.pw-quick button:hover{border-color:var(--ink);background:#fffdf4}.pw-quick button:focus-visible{outline:2px solid var(--g);outline-offset:2px}
.pw-na-f{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-top:14px;flex-wrap:wrap}
.pw-sumline{margin:12px 2px 0;color:var(--mu);font-weight:600}
.pw-empty{margin:0;padding:6px 0;color:var(--mu)}
/* generator + variation table */
.pw-gen-t{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}.pw-gen-t small{display:block;margin-top:2px}
.pw-gen-d{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px;max-width:520px}
.pw-vtools{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.pw-vsearch{flex:1;min-width:200px;max-width:340px}
.pw-bulk{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.pw-bulk select,.pw-bulk input{padding:9px 12px;border:1.5px solid var(--line);border-radius:10px;background:#fff;min-width:0}
.pw-bulk input{width:110px}.pw-bulk input[hidden]{display:none}
.pw-vt{max-height:62vh;overflow:auto;border:1px solid var(--line);border-radius:12px;position:relative}
.pw-vt table{width:100%;border-collapse:collapse;min-width:820px}
.pw-vt th{position:sticky;top:0;z-index:2;font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--mu);font-weight:700;text-align:left;padding:11px 10px;background:#faf9f5;border-bottom:1px solid var(--line);white-space:nowrap}
.pw-vt td{padding:8px 10px;border-bottom:1px solid #f0eee6;vertical-align:middle}
.pw-vt tr:last-child td{border-bottom:0}
.pw-vt tr.off{opacity:.55}.pw-vt tr.off input[type=number],.pw-vt tr.off input:not([type=checkbox]){background:#f6f5f0}
.pw-vt tr.hid{display:none}
.pw-vt input:not([type=checkbox]){width:100%;min-width:84px;padding:8px 10px;border:1.5px solid var(--line);border-radius:9px;background:#fff;transition:.2s}
.pw-vt input:not([type=checkbox]):focus{outline:0;border-color:var(--g);box-shadow:0 0 0 4px #d4af3722}
.pw-vlab{font-weight:700;white-space:nowrap}.pw-vlab small{display:block;color:var(--mu);font-weight:500}
.pw-vimg{width:44px;height:44px;border-radius:10px;border:1.5px dashed #cfc7a6;background:#faf8ee;display:grid;place-items:center;cursor:pointer;overflow:hidden;padding:0;color:var(--gd)}
.pw-vimg img{width:100%;height:100%;object-fit:cover}.pw-vimg .ai{width:18px;height:18px}.pw-vimg:hover{border-color:var(--ink)}
.pw-vt .ck{width:34px;text-align:center}
.pw-pick{position:fixed;inset:0;z-index:300;background:#0b0b0b66;display:grid;place-items:center;padding:16px;animation:pwfade .2s}
@keyframes pwfade{from{opacity:0}to{opacity:1}}
.pw-pick>div{background:#fff;border-radius:18px;padding:18px;max-width:460px;width:100%;max-height:80vh;overflow:auto;box-shadow:0 30px 80px #0006}
.pw-pick h3{margin:0 0 4px;font-size:16px}.pw-pick p{margin:0 0 14px;color:var(--mu)}
.pw-pick .g{display:grid;grid-template-columns:repeat(auto-fill,minmax(84px,1fr));gap:10px}
.pw-pick button.i{all:unset;cursor:pointer;aspect-ratio:1;border-radius:12px;overflow:hidden;border:2px solid var(--line);display:grid;place-items:center;font-weight:700;font-size:12px;color:var(--mu);background:#f7f5ec;box-sizing:border-box}
.pw-pick button.i:hover,.pw-pick button.i.sel{border-color:var(--ink)}.pw-pick button.i:focus-visible{outline:3px solid var(--g)}
.pw-pick img{width:100%;height:100%;object-fit:cover;display:block}
.pw-pick .x{margin-top:14px;display:flex;justify-content:flex-end}
.pw-ship{animation:pwin .3s var(--ease)}
/* review */
.pw-rv{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:18px;align-items:start}
.pw-hero{display:flex;gap:18px;align-items:center}
.pw-hero img{width:104px;height:104px;border-radius:16px;object-fit:cover;background:#f0ede2;border:1px solid var(--line);flex:none}
.pw-hero h3{margin:0 0 6px;font-size:19px;letter-spacing:-.01em;word-break:break-word}
.pw-hero .tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px}
.pw-tag{font-size:11px;font-weight:700;padding:3px 10px;border-radius:50px;background:#f4efdb;color:#7a5c00}.pw-tag.k{background:var(--ink);color:var(--g)}
.pw-price{font-size:22px;font-weight:700}.pw-price s{font-size:14px;color:var(--mu);font-weight:500;margin-left:6px}
.pw-dl{display:grid;grid-template-columns:150px 1fr;gap:0;margin:0}
.pw-dl dt,.pw-dl dd{margin:0;padding:11px 0;border-bottom:1px solid #f0eee6}.pw-dl dt{color:var(--mu);font-weight:600}.pw-dl dd{min-width:0;word-break:break-word}
.pw-dl dt:last-of-type,.pw-dl dd:last-of-type{border-bottom:0}
.pw-edit{all:unset;cursor:pointer;color:var(--gd);font-weight:700;font-size:12.5px;display:inline-flex;gap:5px;align-items:center}.pw-edit .ai{width:14px;height:14px}.pw-edit:hover{text-decoration:underline}.pw-edit:focus-visible{outline:2px solid var(--g);outline-offset:2px}
.pw-thumbs{display:flex;flex-wrap:wrap;gap:8px}.pw-thumbs img{width:56px;height:56px;border-radius:10px;object-fit:cover;border:1px solid var(--line)}
.pw-rt{width:100%;border-collapse:collapse;font-size:13px}.pw-rt th{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--mu);text-align:left;padding:8px 8px;border-bottom:1px solid var(--line)}
.pw-rt td{padding:8px;border-bottom:1px solid #f0eee6}.pw-rt tr.off td{opacity:.5}.pw-rt .r{text-align:right}
.pw-chk{list-style:none;margin:0;padding:0;display:grid;gap:10px}
.pw-chk li{display:flex;gap:10px;align-items:flex-start;font-size:13.5px}.pw-chk i{font-style:normal;flex:none;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font-size:12px;font-weight:700}
.pw-chk .ok i{background:#e2f5e8;color:var(--green)}.pw-chk .warn i{background:#fdf1d9;color:var(--amber)}.pw-chk .bad i{background:#fdecea;color:var(--red)}
.pw-chk small{display:block;color:var(--mu)}
.pw-vis{margin-top:14px}
/* success */
.pw-ok{text-align:center;padding:56px 16px;animation:pwin .45s var(--ease)}.pw-ok[hidden]{display:none}
.pw-ok-i{width:76px;height:76px;border-radius:50%;background:var(--ink);color:var(--g);display:grid;place-items:center;margin:0 auto 18px;animation:pwpop .5s var(--ease)}.pw-ok-i .ai{width:36px;height:36px}
.pw-ok h2{margin:0 0 6px;font-size:24px}.pw-ok p{color:var(--mu);margin:0 0 22px}
.pw-ok-a{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
/* action bar */
.pw-bar{position:sticky;bottom:10px;z-index:30;display:flex;align-items:center;gap:10px;margin:22px 0 0;padding:10px 12px;background:#fffffff5;border:1px solid var(--line);border-radius:16px;box-shadow:0 10px 34px #00000018;backdrop-filter:blur(8px)}
.pw-bar-i{flex:1;color:var(--mu);font-weight:600;text-align:center;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pw-fin{display:flex;gap:10px}.pw-fin[hidden],.pw-bar [hidden]{display:none}
.pw-bar .btn[disabled]{opacity:.6;cursor:progress}
.pw-spin{width:15px;height:15px;border:2px solid #fff6;border-top-color:#fff;border-radius:50%;animation:pwsp .7s linear infinite}
@keyframes pwsp{to{transform:rotate(360deg)}}
.pw-onlyvar{display:none}.pw[data-type=variable] .pw-onlyvar{display:inline}
@media(max-width:1000px){.pw-grid,.pw-grid-even,.pw-rv{grid-template-columns:1fr}.pw-side{order:-1}.pw-grid .pw-side{order:0}}
@media(max-width:820px){
 .pw-steps{padding:14px 16px}.pw-steps ol{display:none}
 .pw-now{display:block}.pw-meter{position:static;height:6px;border-radius:6px;background:#efece0;margin-bottom:12px}
 .pw-types{grid-template-columns:1fr}.pw-tc{padding:20px}
 .pw .row2,.pw-gen-d{grid-template-columns:1fr}
}
@media(max-width:760px){
 .pw-vt{max-height:none;border:0;overflow:visible}.pw-vt table{min-width:0;display:block}.pw-vt thead{display:none}.pw-vt tbody{display:grid;gap:12px}
 .pw-vt tr{display:grid;grid-template-columns:1fr 1fr;gap:10px 12px;padding:14px;border:1px solid var(--line);border-radius:14px;background:#fff}
 .pw-vt tr.hid{display:none}.pw-vt td{display:block;border:0;padding:0}
 .pw-vt td[data-l]::before{content:attr(data-l);display:block;font-size:10.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--mu);margin-bottom:4px}
 .pw-vt td.ck,.pw-vt td.nm,.pw-vt td.on{grid-column:1/-1}
 .pw-vt td.nm{order:-1}.pw-vt td.ck{order:-2;display:flex;align-items:center;justify-content:space-between}
 .pw-vt td.ck::after{content:"Select";font-size:11px;color:var(--mu);font-weight:600;order:-1}
 .pw-vt td.on{display:flex;align-items:center;justify-content:space-between}.pw-vt td.on::before{margin:0}
 .pw-vlab{white-space:normal}
 .pw-hero{align-items:flex-start}.pw-hero img{width:80px;height:80px}.pw-dl{grid-template-columns:1fr}.pw-dl dt{border-bottom:0;padding-bottom:0}
 .pw-vtools{flex-direction:column}.pw-vsearch{max-width:none}.pw-bulk select{flex:1}
 .pw-bar{gap:8px}.pw-bar-i{display:none}.pw-bar .btn{padding:11px 14px}#pw-back{flex:0 0 auto}#pw-next{flex:1}.pw-fin{flex:1}.pw-fin .btn{flex:1}
 .pw-bar #pw-back span{display:none}
}
@media(prefers-reduced-motion:reduce){.pw *,.pw-pick{animation:none!important;transition:none!important}}
.pw-bar[hidden]{display:none}

.pw-vsearch{position:relative;display:flex;align-items:center}
.pw-vsearch .ai{position:absolute;left:12px;width:16px;height:16px;color:var(--mu);pointer-events:none}
.pw-vsearch input{width:100%;padding:10px 12px 10px 38px;border:1.5px solid var(--line);border-radius:10px;background:#fff;font:inherit}
.pw-vsearch input:focus{outline:0;border-color:var(--g);box-shadow:0 0 0 4px #d4af3722}
.pw .btn[disabled]{opacity:.5;cursor:not-allowed;box-shadow:none;transform:none}
</style>
<script>
(function(){'use strict';
var form=document.getElementById('pw'),initEl=document.getElementById('pw-init');if(!form||!initEl)return;
var S=JSON.parse(initEl.textContent),F=form.elements,UN=S.unlim,MAXV=S.maxvar;
function $(s,r){return(r||document).querySelector(s)}function $$(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s))}
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function kes(n){return 'KES '+Number(n).toLocaleString('en-US',{maximumFractionDigits:2})}
var csrf=($('meta[name=csrf]')||{}).content||'',seq=0,dirty=false,saving=false;
function uid(){return 'n:'+(++seq)}
function toast(m,t){var w=document.getElementById('toasts');if(!w)return;var e=document.createElement('div');e.className='toast'+(t==='er'?' er':'');e.textContent=m;w.appendChild(e);setTimeout(function(){e.classList.add('out');setTimeout(function(){e.remove()},350)},3800)}
function ask(msg,ok){var d=document.getElementById('cfm');if(!d||!d.showModal){ok(confirm(msg));return}document.getElementById('cfm-m').textContent=msg;d.returnValue='';d.showModal();d.addEventListener('close',function h(){d.removeEventListener('close',h);ok(d.returnValue==='yes')})}
var IC={img:'<svg class="ai" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>',
 trash:'<svg class="ai" viewBox="0 0 24 24"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/></svg>',
 edit:'<svg class="ai" viewBox="0 0 24 24"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>',
 check:'<svg class="ai" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>'};
/* ================= state ================= */
var st={type:S.type||'',images:S.images.map(function(i){i.url='/uploads/'+i.file;return i}),attrs:S.attrs,vars:S.vars.map(function(v){return v})};
/* variation image: server sends a file name, the wizard works with gallery keys */
st.vars.forEach(function(v){var im=null;st.images.forEach(function(i){if(i.file&&i.file===v.img)im=i});v.img=im?im.k:''});
var STEPS={simple:['type','basics','media','price','review'],variable:['type','basics','media','attrs','vars','review']};
var LABEL={type:'Product type',basics:'Details',media:'Images',price:'Pricing & stock',attrs:'Attributes',vars:'Variations',review:'Review'};
var cur='type',visited={};
function steps(){return STEPS[st.type||'simple']}
function val(n){var e=F[n];if(!e)return'';if(e.type==='checkbox')return e.checked?1:0;return String(e.value==null?'':e.value).replace(/^\s+|\s+$/g,'')}
function setDirty(){dirty=true}
form.addEventListener('input',setDirty);form.addEventListener('change',setDirty);
window.addEventListener('beforeunload',function(e){if(dirty&&!saving){e.preventDefault();e.returnValue=''}});
/* ================= attributes helpers ================= */
function fvAttrs(){return st.attrs.filter(function(a){return a.fv})}
function allVals(){var o={};st.attrs.forEach(function(a){a.vals.forEach(function(v){o[v.uid]={a:a,v:v}})});return o}
function expected(){var f=fvAttrs();if(!f.length||f.some(function(a){return!a.vals.length}))return 0;return f.reduce(function(n,a){return n*a.vals.length},1)}
function key(v){return v.vals.slice().sort().join('|')}
function label(v){var m=allVals();return fvAttrs().map(function(a){var hit=null;v.vals.forEach(function(u){if(m[u]&&m[u].a===a)hit=m[u].v.v});return hit}).filter(Boolean).join(' / ')}
function syncVars(){var f=fvAttrs(),m=allVals(),seen={};
 st.vars=st.vars.filter(function(v){if(v.vals.length!==f.length)return false;var by={};for(var i=0;i<v.vals.length;i++){var h=m[v.vals[i]];if(!h||!h.a.fv||by[h.a.uid])return false;by[h.a.uid]=1}var k=key(v);if(seen[k])return false;seen[k]=1;return true})}
function genMissing(){var f=fvAttrs(),have={};st.vars.forEach(function(v){have[key(v)]=1});var out=[],n=0;
 (function rec(i,acc){if(i===f.length){var v={uid:uid(),vals:acc.slice(),sku:'',price:$('#g-price').value.trim(),sale:'',stock:$('#g-stock').value.trim(),img:'',on:1};if(!have[key(v)]){out.push(v)}return}
  f[i].vals.forEach(function(x){acc.push(x.uid);rec(i+1,acc);acc.pop()})})(0,[]);return out}
/* ================= stepper / navigation ================= */
function renderSteps(){var ol=$('#pw-ol'),s=steps(),i=s.indexOf(cur),h='';
 s.forEach(function(k,n){var cls=n<i?'done':(n===i?'on':'');var locked=!st.type&&k!=='type';
  h+='<li class="'+cls+'"><button type="button" class="pw-s" data-go="'+k+'"'+(locked?' disabled':'')+(n===i?' aria-current="step"':'')+'><i>'+(n<i?IC.check:(n+1))+'</i><span>'+esc(LABEL[k])+'</span></button></li>'});
 ol.innerHTML=h;$('#pw-meter').style.width=(s.length>1?(i/(s.length-1))*100:0)+'%';
 $('#pw-now').innerHTML='<small>Step '+(i+1)+' of '+s.length+'</small>'+esc(LABEL[cur])}
function buttons(){var s=steps(),i=s.indexOf(cur),last=cur==='review',ok=$('#pw-ok').hidden;
 $('#pw-back').hidden=!ok||i<=0;$('#pw-next').hidden=!ok||last;$('#pw-fin').hidden=!ok||!last;$('#pw-bar').hidden=!ok;
 $('#pw-next').querySelector('span').textContent=cur==='type'?'Continue':'Next: '+LABEL[s[i+1]||'review'];$('#pw-next').disabled=(cur==='type'&&!st.type);
 var live=!!S.id;$('#pw-pub span').textContent=live?'Save changes':'Publish product';
 $('#pw-bar-i').textContent=''}
function show(k,back,quiet){var panels=$$('.pw-p',form),el;panels.forEach(function(p){p.hidden=p.getAttribute('data-step')!==k;p.classList.toggle('back',!!back)});cur=k;visited[k]=1;
 form.setAttribute('data-type',st.type||'');moveShip();
 if(k==='attrs')renderAttrs();if(k==='vars')renderVars();if(k==='media')renderGal();if(k==='basics')serp();if(k==='review')renderReview();if(k==='price')syncStock();
 clearErr();renderSteps();buttons();
 try{history.replaceState(null,'',location.href.split('#')[0]+'#'+k)}catch(e){}
 if(!quiet){var y=form.getBoundingClientRect().top+window.pageYOffset-70;window.scrollTo({top:Math.max(0,y),behavior:'smooth'})}
 if(k==='basics'&&!quiet&&window.innerWidth>820){var n=F.name;if(n&&!n.value)setTimeout(function(){n.focus({preventScroll:true})},380)}}
function moveShip(){var h=$('[data-ship-host='+(st.type==='variable'?'vars':'price')+']'),c=$('#pw-ship');if(h&&c.parentNode!==h)h.appendChild(c);
 var lowTrack=st.type==='variable'||val('manage_stock');}
function go(delta){var s=steps(),i=s.indexOf(cur)+delta;if(i<0||i>=s.length)return;
 if(delta>0){var e=V[cur]();if(e.length){showErr(e);return}}show(s[i],delta<0)}
function jump(k){var s=steps(),from=s.indexOf(cur),to=s.indexOf(k);if(to<0||k===cur)return;
 if(to<from){show(k,true);return}
 for(var i=from;i<to;i++){var e=V[s[i]]();if(e.length){if(s[i]!==cur)show(s[i],false,true);showErr(e);return}}show(k,false)}
$('#pw-ol').addEventListener('click',function(e){var b=e.target.closest('[data-go]');if(b&&!b.disabled)jump(b.getAttribute('data-go'))});
$('#pw-back').addEventListener('click',function(){go(-1)});$('#pw-next').addEventListener('click',function(){go(1)});
form.addEventListener('keydown',function(e){if(e.key==='Enter'&&e.target.tagName==='INPUT'&&e.target.type!=='file'&&!e.target.closest('.pw-addv,#na-name,#na-vals,.pw-vt,.pw-bulk')){e.preventDefault();if(cur!=='review'&&!$('#pw-next').disabled)go(1)}});
/* ================= type step ================= */
function setType(t,silent){var prev=st.type;
 var apply=function(){st.type=t;$$('input[name=ptype]',form).forEach(function(r){r.checked=r.value===t});form.setAttribute('data-type',t);moveShip();renderSteps();buttons()};
 if(prev&&prev!==t&&prev==='variable'&&st.vars.length){ask('Switching to a simple product removes its '+st.vars.length+' variation(s) when you save. Continue?',function(y){if(y){apply();setDirty()}else $$('input[name=ptype]',form).forEach(function(r){r.checked=r.value===prev})});return}
 apply();setDirty();if(!prev&&!silent)setTimeout(function(){if(cur==='type'&&st.type===t)go(1)},420)}
$$('input[name=ptype]',form).forEach(function(r){r.addEventListener('change',function(){if(r.checked)setType(r.value)})});
/* ================= images ================= */
function shrink(f){return new Promise(function(res){if(!/^image\/(jpeg|png|webp)$/.test(f.type)||!window.createImageBitmap){res(f);return}
 createImageBitmap(f,{imageOrientation:'from-image'}).then(function(b){var M=1400,k=Math.min(1,M/Math.max(b.width,b.height)),w=Math.round(b.width*k),h=Math.round(b.height*k),c=document.createElement('canvas');c.width=w;c.height=h;c.getContext('2d').drawImage(b,0,0,w,h);if(b.close)b.close();
  c.toBlob(function(bl){if(!bl||bl.type!=='image/webp'||bl.size>=f.size){res(f);return}res(new File([bl],f.name.replace(/\.[^.]+$/,'')+'.webp',{type:'image/webp'}))},'image/webp',.82)}).catch(function(){res(f)})})}
var dz=$('#pw-drop'),fin=$('#pw-file'),dl=$('b',dz),dIdle=dl.textContent;
function addFiles(list){var fl=Array.prototype.slice.call(list).filter(function(f){return /^image\//.test(f.type)});if(!fl.length){toast('Choose JPG, PNG or WebP images.','er');return}
 dl.textContent='Optimising '+fl.length+' image(s)\u2026';dz.classList.add('busy');
 Promise.all(fl.map(shrink)).then(function(out){out.forEach(function(f){st.images.push({k:uid(),id:null,file:null,blob:f,url:URL.createObjectURL(f)})});dl.textContent=dIdle;dz.classList.remove('busy');fin.value='';setDirty();renderGal()})}
fin.addEventListener('change',function(){if(fin.files.length)addFiles(fin.files)});
['dragenter','dragover'].forEach(function(n){dz.addEventListener(n,function(e){e.preventDefault();dz.classList.add('over')})});
['dragleave','drop'].forEach(function(n){dz.addEventListener(n,function(e){e.preventDefault();dz.classList.remove('over')})});
dz.addEventListener('drop',function(e){if(e.dataTransfer&&e.dataTransfer.files.length)addFiles(e.dataTransfer.files)});
function renderGal(){$('#pw-gal').innerHTML=st.images.map(function(i,n){return '<figure data-k="'+esc(i.k)+'"><img src="'+esc(i.url)+'" alt="Product image '+(n+1)+'">'+(n===0?'<em>Cover</em>':'')+'<button type="button" class="rm" data-rm aria-label="Remove image '+(n+1)+'">&times;</button><div class="tb"><button type="button" data-mv="-1"'+(n===0?' hidden':'')+' aria-label="Move earlier">&larr;</button><button type="button" data-cover'+(n===0?' hidden':'')+'>Make cover</button><button type="button" data-mv="1"'+(n===st.images.length-1?' hidden':'')+' aria-label="Move later">&rarr;</button></div></figure>'}).join('')}
$('#pw-gal').addEventListener('click',function(e){var b=e.target.closest('button'),fg=e.target.closest('figure');if(!b||!fg)return;var k=fg.getAttribute('data-k'),i=st.images.map(function(x){return x.k}).indexOf(k);if(i<0)return;
 if(b.hasAttribute('data-rm')){var used=st.vars.filter(function(v){return v.img===k}).length;var go2=function(){st.images.splice(i,1);st.vars.forEach(function(v){if(v.img===k)v.img=''});setDirty();renderGal()};if(used)ask('This image is used by '+used+' variation(s). Remove it anyway?',function(y){if(y)go2()});else go2()}
 else if(b.hasAttribute('data-cover')){var x=st.images.splice(i,1)[0];st.images.unshift(x);setDirty();renderGal()}
 else if(b.hasAttribute('data-mv')){var j=i+(+b.getAttribute('data-mv'));if(j<0||j>=st.images.length)return;var t=st.images[i];st.images[i]=st.images[j];st.images[j]=t;setDirty();renderGal()}});
/* ================= attributes ================= */
var PRE={Size:'S, M, L, XL',Colour:'Black, White, Blue',Material:'Cotton, Leather',Storage:'64GB, 128GB, 256GB',Capacity:'5L, 10L, 20L','Package':'Single, Pack of 2'};
$('#pw-quick').innerHTML=Object.keys(PRE).map(function(k){return '<button type="button" data-q="'+esc(k)+'">+ '+esc(k)+'</button>'}).join('');
$('#pw-quick').addEventListener('click',function(e){var b=e.target.closest('[data-q]');if(!b)return;var k=b.getAttribute('data-q');$('#na-name').value=k;$('#na-vals').value=PRE[k];$('#na-vals').focus()});
function splitVals(s){var o=[],seen={};String(s).split(/[,\n|]/).forEach(function(x){x=x.replace(/^\s+|\s+$/g,'');if(x&&!seen[x.toLowerCase()]){seen[x.toLowerCase()]=1;o.push(x)}});return o}
function hasVal(a,t){return a.vals.some(function(v){return v.v.toLowerCase()===t.toLowerCase()})}
function renderAttrs(){var box=$('#pw-attrs');
 box.innerHTML=st.attrs.map(function(a){var sw=/colou?r|shade|finish/i.test(a.name)||a.vals.some(function(x){return x.sw});
  return '<article class="pw-a" data-a="'+esc(a.uid)+'"><header><input class="pw-an" value="'+esc(a.name)+'" maxlength="80" aria-label="Attribute name"><label class="pw-fv" title="Customers pick this option on the product page"><span class="sw"><input type="checkbox" class="pw-fvc"'+(a.fv?' checked':'')+'><i></i></span><small>Used for variations</small></label><button type="button" class="icon-b danger" data-adel aria-label="Remove attribute '+esc(a.name)+'">'+IC.trash+'</button></header><div class="pw-vals">'
  +a.vals.map(function(x){return '<span class="pw-chip" data-v="'+esc(x.uid)+'">'+(sw?'<input type="color" value="'+esc(x.sw||'#cccccc')+'" data-sw title="Colour swatch (double-click to clear)" aria-label="Swatch for '+esc(x.v)+'">':'')+esc(x.v)+'<button type="button" data-vdel aria-label="Remove value '+esc(x.v)+'">&times;</button></span>'}).join('')
  +'<span class="pw-addv"><input class="pw-newv" placeholder="Add value + Enter" maxlength="100" aria-label="New value"><button type="button" class="btn btn-g btn-sm" data-vadd>Add</button></span></div></article>'}).join('');
 attrSum()}
function attrSum(){var n=expected(),f=fvAttrs(),el=$('#pw-asum');
 if(!st.attrs.length){el.textContent='';return}
 if(!f.length)el.textContent='Turn on "Used for variations" for at least one attribute.';
 else if(f.some(function(a){return!a.vals.length}))el.textContent='Add values to: '+f.filter(function(a){return!a.vals.length}).map(function(a){return a.name}).join(', ')+'.';
 else el.textContent=f.map(function(a){return a.vals.length+' '+a.name}).join(' x ')+' = '+n+' variation'+(n===1?'':'s')+(n>MAXV?' (too many - the limit is '+MAXV+')':'')}
function attrOf(el){var u=el.closest('.pw-a').getAttribute('data-a');for(var i=0;i<st.attrs.length;i++)if(st.attrs[i].uid===u)return st.attrs[i]}
function valOf(a,el){var u=el.closest('.pw-chip').getAttribute('data-v');for(var i=0;i<a.vals.length;i++)if(a.vals[i].uid===u)return a.vals[i]}
function usedBy(uidv){return st.vars.filter(function(v){return v.vals.indexOf(uidv)>-1}).length}
function addValues(a,text){var added=0,dup=0;splitVals(text).forEach(function(t){if(hasVal(a,t)){dup++;return}a.vals.push({uid:uid(),v:t,sw:''});added++});
 if(dup&&!added)toast('That value already exists.','er');if(added){setDirty();syncVars();renderAttrs();clearErr()}return added}
var AB=$('#pw-attrs');
AB.addEventListener('change',function(e){var t=e.target,a=attrOf(t);if(!a)return;
 if(t.matches('.pw-an')){var v=t.value.trim();if(!v){toast('Attribute name cannot be empty.','er');t.value=a.name;return}
  if(st.attrs.some(function(o){return o!==a&&o.name.toLowerCase()===v.toLowerCase()})){toast('Another attribute already uses that name.','er');t.value=a.name;return}a.name=v;setDirty();renderAttrs()}
 else if(t.matches('.pw-fvc')){var on=t.checked,doit=function(){a.fv=on?1:0;setDirty();syncVars();renderAttrs()};if(st.vars.length)ask('Changing which attributes create variations resets your '+st.vars.length+' existing variation(s). Continue?',function(y){if(y)doit();else t.checked=!on});else doit()}
 else if(t.matches('[data-sw]')){var x=valOf(a,t);x.sw=t.value.toUpperCase();setDirty()}});
AB.addEventListener('dblclick',function(e){if(e.target.matches('[data-sw]')){var a=attrOf(e.target),x=valOf(a,e.target);x.sw='';e.target.value='#cccccc';setDirty()}});
AB.addEventListener('click',function(e){var t=e.target.closest('button');if(!t)return;var a=attrOf(t);if(!a)return;
 if(t.hasAttribute('data-adel')){ask(st.vars.length?'Remove "'+a.name+'" and all its values? Your '+st.vars.length+' variation(s) will be reset.':'Remove "'+a.name+'" and all of its values?',function(y){if(!y)return;st.attrs.splice(st.attrs.indexOf(a),1);if(a.fv)st.vars=[];setDirty();syncVars();renderAttrs()})}
 else if(t.hasAttribute('data-vdel')){var x=valOf(a,t),n=usedBy(x.uid),doit=function(){a.vals.splice(a.vals.indexOf(x),1);setDirty();syncVars();renderAttrs()};if(n)ask('Removing "'+x.v+'" deletes the '+n+' variation(s) that use it. Continue?',function(y){if(y)doit()});else doit()}
 else if(t.hasAttribute('data-vadd')){var i=$('.pw-newv',t.parentNode);if(!i.value.trim()){i.focus();return}var id=a.uid;addValues(a,i.value);var again=$('.pw-a[data-a="'+id+'"] .pw-newv');if(again)again.focus()}});
AB.addEventListener('keydown',function(e){var t=e.target;if(e.key==='Enter'){e.preventDefault();if(t.matches('.pw-newv')){var a=attrOf(t);if(t.value.trim()){var id=a.uid;addValues(a,t.value);var n=$('.pw-a[data-a="'+id+'"] .pw-newv');if(n)n.focus()}}else if(t.matches('.pw-an'))t.blur()}
 else if(e.key===','&&t.matches('.pw-newv')){e.preventDefault();var a2=attrOf(t);if(t.value.trim()){var id2=a2.uid;addValues(a2,t.value);var n2=$('.pw-a[data-a="'+id2+'"] .pw-newv');if(n2)n2.focus()}}});
function addAttr(){var n=$('#na-name').value.trim(),vs=$('#na-vals').value,fv=$('#na-fv').checked;
 if(!n){toast('Enter an attribute name, for example Size or Colour.','er');$('#na-name').focus();return}
 if(st.attrs.some(function(a){return a.name.toLowerCase()===n.toLowerCase()})){toast('You already added "'+n+'".','er');return}
 if(st.attrs.length>=8){toast('Use 8 attributes at most.','er');return}
 var go2=function(){var a={uid:uid(),name:n,fv:fv?1:0,vals:[]};splitVals(vs).forEach(function(t){a.vals.push({uid:uid(),v:t,sw:''})});st.attrs.push(a);if(fv)syncVars();setDirty();clearErr();$('#na-name').value='';$('#na-vals').value='';renderAttrs();$('#na-name').focus()};
 if(fv&&st.vars.length&&splitVals(vs).length)ask('Adding a variation attribute resets your '+st.vars.length+' existing variation(s). Continue?',function(y){if(y){st.vars=[];go2()}});else go2()}
$('#na-add').addEventListener('click',addAttr);
$('#na-name').addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();$('#na-vals').focus()}});$('#na-vals').addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();addAttr()}});
/* ================= variations ================= */
function renderGen(){var exp=expected(),have=st.vars.length,miss=exp?genMissing().length:0,b=$('#pw-gen'),m=$('#pw-gen-msg'),s=$('#pw-gen-sub');
 if(!fvAttrs().length){m.textContent='No variation attributes yet';s.textContent='Go back and add an attribute that is used for variations.';b.disabled=true;b.textContent='Generate variations';return}
 if(!exp){m.textContent='Some attributes have no values';s.textContent='Add values on the Attributes step.';b.disabled=true;b.textContent='Generate variations';return}
 m.textContent=exp+' possible combination'+(exp===1?'':'s')+' - '+have+' created';s.textContent=exp>MAXV?'That is more than '+MAXV+'. Remove a value or an attribute.':(miss?miss+' still to generate':'All combinations exist');
 b.disabled=!(miss>0&&exp<=MAXV);b.textContent=have&&miss?'Generate '+miss+' missing':(miss?'Generate variations':'All generated')}
function rowHtml(v){var im=null;st.images.forEach(function(i){if(i.k===v.img)im=i});var lb=label(v);
 return '<tr data-x="'+esc(v.uid)+'"'+(v.on?'':' class="off"')+'><td class="ck" data-l=""><input type="checkbox" data-sel aria-label="Select '+esc(lb)+'"></td>'
 +'<td data-l="Image"><button type="button" class="pw-vimg" data-pick aria-label="Choose image for '+esc(lb)+'">'+(im?'<img src="'+esc(im.url)+'" alt="">':IC.img)+'</button></td>'
 +'<td class="nm" data-l="Variation"><span class="pw-vlab">'+esc(lb)+'</span></td>'
 +'<td data-l="SKU"><input data-f="sku" value="'+esc(v.sku)+'" maxlength="80" placeholder="Optional" aria-label="SKU"></td>'
 +'<td data-l="Regular price (KES)"><input data-f="price" type="number" min="0" step="0.01" inputmode="decimal" value="'+esc(v.price)+'" placeholder="0.00" aria-label="Regular price"></td>'
 +'<td data-l="Sale price (KES)"><input data-f="sale" type="number" min="0" step="0.01" inputmode="decimal" value="'+esc(v.sale)+'" placeholder="-" aria-label="Sale price"></td>'
 +'<td data-l="Stock"><input data-f="stock" type="number" min="0" step="1" inputmode="numeric" value="'+esc(v.stock)+'" placeholder="Untracked" aria-label="Stock"></td>'
 +'<td class="on" data-l="Enabled"><label class="sw"><input type="checkbox" data-f="on"'+(v.on?' checked':'')+' aria-label="Enabled"><i></i></label></td>'
 +'<td class="act"><button type="button" class="icon-b danger" data-vrm aria-label="Delete variation">'+IC.trash+'</button></td></tr>'}
function renderVars(){syncVars();renderGen();var box=$('#pw-vt'),card=$('#pw-vcard');
 if(!st.vars.length){card.hidden=true;box.innerHTML='';return}
 card.hidden=false;
 box.innerHTML='<table><thead><tr><th class="ck"><input type="checkbox" data-all aria-label="Select all variations"></th><th>Image</th><th>Variation</th><th>SKU</th><th>Regular price</th><th>Sale price</th><th>Stock</th><th>On</th><th></th></tr></thead><tbody>'+st.vars.map(rowHtml).join('')+'</tbody></table>';
 vsum();filterVars();bn()}
function vsum(){var v=st.vars,a=v.filter(function(x){return x.on}),el=$('#pw-vsum');if(!v.length){el.textContent='';return}
 var unl=a.some(function(x){return x.stock===''}),tot=a.reduce(function(s,x){return s+(+x.stock||0)},0),pr=a.map(function(x){var p=+x.price,s=+x.sale;return s>0&&s<p?s:p}).filter(function(x){return x>0});
 el.textContent=v.length+' variation'+(v.length===1?'':'s')+' - '+a.length+' enabled - '+(unl?'stock untracked on some':tot+' in stock')+(pr.length?' - '+(Math.min.apply(null,pr)===Math.max.apply(null,pr)?kes(pr[0]):kes(Math.min.apply(null,pr))+' to '+kes(Math.max.apply(null,pr))):'')}
function findV(u){for(var i=0;i<st.vars.length;i++)if(st.vars[i].uid===u)return st.vars[i]}
var VT=$('#pw-vt');
VT.addEventListener('change',function(e){var t=e.target;
 if(t.matches('[data-all]')){$$('tr:not(.hid) [data-sel]',VT).forEach(function(c){c.checked=t.checked});bn();return}
 if(t.matches('[data-sel]')){bn();return}
 if(!t.matches('[data-f]'))return;var tr=t.closest('tr'),v=findV(tr.getAttribute('data-x')),f=t.getAttribute('data-f');
 v[f]=f==='on'?(t.checked?1:0):t.value.trim();t.classList.remove('bad');setDirty();if(f==='on')tr.classList.toggle('off',!t.checked);vsum()});
VT.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;var tr=b.closest('tr'),v=tr&&findV(tr.getAttribute('data-x'));
 if(b.hasAttribute('data-vrm'))ask('Delete the variation "'+label(v)+'"? You can generate it again later.',function(y){if(y){st.vars.splice(st.vars.indexOf(v),1);setDirty();renderVars()}});
 else if(b.hasAttribute('data-pick'))pick(v)});
function bn(){var n=$$('[data-sel]:checked',VT).length;$('#pw-bn').textContent=n?n+' selected':'all shown'}
function filterVars(){var q=$('#pw-vq').value.trim().toLowerCase();$$('tbody tr',VT).forEach(function(tr){var v=findV(tr.getAttribute('data-x'));var hit=!q||(label(v)+' '+v.sku).toLowerCase().indexOf(q)>-1;tr.classList.toggle('hid',!hit);if(!hit){var c=$('[data-sel]',tr);if(c)c.checked=false}});bn()}
$('#pw-vq').addEventListener('input',filterVars);
function bopSync(){var o=$('#pw-bop').value,v=$('#pw-bval');v.hidden=!(o==='price'||o==='sale'||o==='stock');v.step=o==='stock'?'1':'0.01'}
$('#pw-bop').addEventListener('change',bopSync);bopSync();
$('#pw-bgo').addEventListener('click',function(){var op=$('#pw-bop').value,val2=$('#pw-bval').value.trim(),sel=$$('[data-sel]:checked',VT).map(function(c){return c.closest('tr').getAttribute('data-x')});
 var rows=sel.length?sel:$$('tbody tr:not(.hid)',VT).map(function(tr){return tr.getAttribute('data-x')}),list=rows.map(findV).filter(Boolean);if(!list.length)return;
 if((op==='price'||op==='sale'||op==='stock')&&(val2===''||isNaN(+val2)||+val2<0)){toast('Enter a valid value first.','er');$('#pw-bval').focus();return}
 if(op==='stock'&&!/^\d+$/.test(val2)){toast('Stock must be a whole number.','er');return}
 var run=function(){list.forEach(function(v){if(op==='price')v.price=val2;else if(op==='sale')v.sale=val2;else if(op==='nosale')v.sale='';else if(op==='stock')v.stock=val2;else if(op==='untrack')v.stock='';else if(op==='on')v.on=1;else if(op==='off')v.on=0});
  if(op==='del'){var ids={};list.forEach(function(v){ids[v.uid]=1});st.vars=st.vars.filter(function(v){return!ids[v.uid]})}setDirty();renderVars();toast(op==='del'?list.length+' variation(s) deleted.':'Updated '+list.length+' variation(s).')};
 if(op==='del')ask('Delete '+list.length+' variation(s)?',function(y){if(y)run()});else run()});
$('#pw-gen').addEventListener('click',function(){syncVars();var add=genMissing();if(!add.length)return;if(st.vars.length+add.length>MAXV){toast('That would exceed '+MAXV+' variations.','er');return}
 st.vars=st.vars.concat(add);setDirty();renderVars();clearErr();toast(add.length+' variation'+(add.length===1?'':'s')+' generated. Set prices and stock below.')});
function pick(v){var o=document.createElement('div');o.className='pw-pick';o.setAttribute('role','dialog');o.setAttribute('aria-modal','true');
 if(!st.images.length){o.innerHTML='<div><h3>No images yet</h3><p>Upload product images on the Images step, then come back to attach one to this variation.</p><div class="x"><button type="button" class="btn btn-g" data-c>Close</button></div></div>'}
 else o.innerHTML='<div><h3>Image for '+esc(label(v))+'</h3><p>Pick one of the product images.</p><div class="g"><button type="button" class="i'+(v.img?'':' sel')+'" data-i="">None</button>'+st.images.map(function(i){return '<button type="button" class="i'+(v.img===i.k?' sel':'')+'" data-i="'+esc(i.k)+'"><img src="'+esc(i.url)+'" alt=""></button>'}).join('')+'</div><div class="x"><button type="button" class="btn btn-g" data-c>Cancel</button></div></div>';
 var close=function(){o.remove();document.removeEventListener('keydown',kd)},kd=function(e){if(e.key==='Escape')close()};
 o.addEventListener('click',function(e){if(e.target===o||e.target.closest('[data-c]')){close();return}var b=e.target.closest('[data-i]');if(!b)return;v.img=b.getAttribute('data-i');setDirty();close();renderVars()});
 document.addEventListener('keydown',kd);document.body.appendChild(o);var f=$('button',o);if(f)f.focus()}
/* ================= stock + shipping + SEO bits ================= */
function syncStock(){var m=!!F.manage_stock.checked;$('#pw-trk').hidden=!m;$('#pw-sts').hidden=m}
F.manage_stock.addEventListener('change',syncStock);
function disc(){var p=+F.price.value,s=+F.sale_price.value,el=$('#pw-disc');if(p>0&&s>0&&s<p){el.hidden=false;el.textContent='Customers save '+kes(p-s)+' ('+Math.round((1-s/p)*100)+'% off)'}else el.hidden=true}
F.price.addEventListener('input',disc);F.sale_price.addEventListener('input',disc);disc();
function slugify(s){return s.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'')}
function serp(){var t=val('meta_title')||val('name')||'Product name',d=val('meta_desc')||val('short_desc')||val('description').replace(/\s+/g,' ');
 $('#pw-st').textContent=t.length>65?t.slice(0,62)+'\u2026':t;$('#pw-sd').textContent=d.length>165?d.slice(0,162)+'\u2026':(d||'Add a meta description to control how this product appears in search results.');
 $('#pw-su').textContent=location.origin+'/product/'+(S.slug||slugify(val('name'))||'your-product');
 var a=$('#pw-c-mt'),b=$('#pw-c-md');a.textContent=F.meta_title.value.length+'/60';b.textContent=F.meta_desc.value.length+'/160';a.classList.toggle('warn',F.meta_title.value.length>60);b.classList.toggle('warn',F.meta_desc.value.length>160)}
['name','meta_title','meta_desc','short_desc','description'].forEach(function(n){F[n].addEventListener('input',serp)});
/* ================= validation ================= */
function clearErr(){$$('.fe',form).forEach(function(x){x.remove()});$$('.bad',form).forEach(function(x){x.classList.remove('bad');x.removeAttribute('aria-invalid')});var a=$('#pw-alert');a.hidden=true;a.textContent=''}
function showErr(list){clearErr();if(!list.length)return;
 list.forEach(function(x){var el=x[0];if(!el||!el.classList)return;el.classList.add('bad');el.setAttribute('aria-invalid','true');var w=el.closest('.fl')||el.parentNode;if(w&&!$('.fe',w)){var s=document.createElement('small');s.className='fe';s.textContent=x[1];w.appendChild(s)}});
 var a=$('#pw-alert');a.textContent=list[0][1]+(list.length>1?'  (+'+(list.length-1)+' more)':'');a.hidden=false;
 var f=list[0][0];if(f){try{f.scrollIntoView({block:'center',behavior:'smooth'});if(f.focus)f.focus({preventScroll:true})}catch(e){}}else window.scrollTo({top:form.getBoundingClientRect().top+window.pageYOffset-70,behavior:'smooth'})}
var SKU=/^[A-Za-z0-9._\/-]{1,80}$/;
var V={type:function(){return st.type?[]:[[null,'Choose Simple or Variable product to continue.']]},
 basics:function(){var e=[];if(val('name').length<2)e.push([F.name,'Enter a product name (at least 2 characters).']);return e},
 media:function(){return[]},
 price:function(){var e=[],p=+F.price.value,s=+F.sale_price.value;
  if(!(p>0))e.push([F.price,'Enter a regular price above zero.']);
  if(F.sale_price.value!==''&&(s<0||(s>0&&p>0&&s>=p)))e.push([F.sale_price,'The sale price must be lower than the regular price.']);
  if(val('sku')&&!SKU.test(val('sku')))e.push([F.sku,'The SKU may use letters, numbers, dots, dashes, slashes and underscores.']);
  if(F.manage_stock.checked&&!/^\d*$/.test(val('stock')))e.push([F.stock,'Stock must be a whole number (0 or more).']);
  ['low_stock','max_qty'].forEach(function(n){if(!/^\d*$/.test(val(n)))e.push([F[n],'Enter a whole number (0 or more).'])});
  if(val('weight')!==''&&+val('weight')<0)e.push([F.weight,'Weight cannot be negative.']);return e},
 attrs:function(){var e=[],f=fvAttrs(),seen={};
  if(!st.attrs.length)return[[$('#na-name'),'Add at least one attribute, for example Size or Colour.']];
  st.attrs.forEach(function(a){var k=a.name.toLowerCase();if(!a.name.trim())e.push([$('#na-name'),'Every attribute needs a name.']);if(seen[k])e.push([$('#na-name'),'Attribute names must be different.']);seen[k]=1;
   if(!a.vals.length){var el=$('.pw-a[data-a="'+a.uid+'"] .pw-newv');e.push([el,'Add at least one value to "'+a.name+'".'])}});
  if(!e.length&&!f.length)e.push([$('#na-name'),'Turn on "Used for variations" for at least one attribute.']);
  if(!e.length&&expected()>MAXV)e.push([$('#na-name'),'That makes '+expected()+' variations - the limit is '+MAXV+'. Remove a value or an attribute.']);return e},
 vars:function(){var e=[],f=fvAttrs();syncVars();
  if(!st.vars.length)return[[$('#pw-gen'),'Generate the variations before continuing.']];
  if(!st.vars.some(function(v){return v.on}))e.push([$('#pw-gen'),'Turn on at least one variation.']);
  var seen={};
  $$('tbody tr',VT).forEach(function(tr){var v=findV(tr.getAttribute('data-x')),lb=label(v),pi=$('[data-f=price]',tr),si=$('[data-f=sale]',tr),ki=$('[data-f=sku]',tr),ti=$('[data-f=stock]',tr);
   if(v.on){if(!(+v.price>0))e.push([pi,'Enter a price for "'+lb+'".']);else if(+v.sale>0&&+v.sale>=+v.price)e.push([si,'The sale price must be lower than the regular price for "'+lb+'".'])}
   if(v.stock!==''&&!/^\d+$/.test(v.stock))e.push([ti,'Stock must be a whole number for "'+lb+'" (or empty for untracked).']);
   if(v.sku){if(!SKU.test(v.sku))e.push([ki,'SKU for "'+lb+'" has characters that are not allowed.']);else if(seen[v.sku.toLowerCase()])e.push([ki,'The SKU "'+v.sku+'" is used by more than one variation.']);seen[v.sku.toLowerCase()]=1}});
  ['low_stock','max_qty'].forEach(function(n){if(!/^\d*$/.test(val(n)))e.push([F[n],'Enter a whole number (0 or more).'])});
  if(val('weight')!==''&&+val('weight')<0)e.push([F.weight,'Weight cannot be negative.']);return e},
 review:function(){return[]}};
function firstBad(){var s=steps();for(var i=0;i<s.length;i++){if(s[i]==='review')continue;var e=V[s[i]]();if(e.length)return[s[i],e]}return null}
/* ================= review ================= */
function priceInfo(){if(st.type==='simple'){var p=+F.price.value,s=+F.sale_price.value;return{text:p>0?kes(s>0&&s<p?s:p):'-',old:(s>0&&s<p)?kes(p):''}}
 var a=st.vars.filter(function(v){return v.on}),pr=a.map(function(x){var p=+x.price,s=+x.sale;return s>0&&s<p?s:p}).filter(function(x){return x>0});
 if(!pr.length)return{text:'-',old:''};var lo=Math.min.apply(null,pr),hi=Math.max.apply(null,pr);return{text:lo===hi?kes(lo):kes(lo)+' - '+kes(hi),old:''}}
function stockInfo(){if(st.type==='simple'){if(!F.manage_stock.checked)return F.stock_status.value==='outofstock'?'Out of stock':'In stock (not counted)';return(val('stock')||'0')+' in stock'}
 var a=st.vars.filter(function(v){return v.on}),unl=a.some(function(x){return x.stock===''}),tot=a.reduce(function(s,x){return s+(+x.stock||0)},0);return unl?'Not counted on some variations':tot+' in stock across variations'}
function edit(k){return '<button type="button" class="pw-edit" data-edit="'+k+'">'+IC.edit+'Edit</button>'}
function renderReview(){var pi=priceInfo(),cat=F.category_id.options[F.category_id.selectedIndex],cover=st.images[0],nm=val('name')||'Untitled product',bad=firstBad(),h='';
 var tags=['<span class="pw-tag k">'+(st.type==='variable'?'Variable product':'Simple product')+'</span>'];['trending','new_arrival','hot_deal'].forEach(function(k){if(F[k].checked)tags.push('<span class="pw-tag">'+esc({trending:'Trending',new_arrival:'New arrival',hot_deal:'Hot deal'}[k])+'</span>')});
 var ship=[];if(val('weight'))ship.push(val('weight')+' kg');if(val('dimensions'))ship.push(esc(val('dimensions')));if(val('ship_note'))ship.push(esc(val('ship_note')));if(val('max_qty'))ship.push('Max '+esc(val('max_qty'))+' per order');
 h+='<div class="pw-rv"><div>';
 h+='<div class="card"><div class="pw-hero">'+(cover?'<img src="'+esc(cover.url)+'" alt="">':'<img src="/assets/img/placeholder.svg" alt="">')+'<div><div class="tags">'+tags.join('')+'</div><h3>'+esc(nm)+'</h3><div class="pw-price">'+esc(pi.text)+(pi.old?'<s>'+esc(pi.old)+'</s>':'')+'</div></div></div></div>';
 h+='<div class="card"><header class="card-h"><div><h2>Details</h2></div>'+edit('basics')+'</header><dl class="pw-dl"><dt>Category</dt><dd>'+esc(cat&&cat.value!=='0'?cat.text:'Uncategorised')+'</dd><dt>Short description</dt><dd>'+(esc(val('short_desc'))||'<span class="mute">None</span>')+'</dd><dt>Description</dt><dd>'+(val('description')?esc(val('description').slice(0,240))+(val('description').length>240?'&hellip;':''):'<span class="mute">None</span>')+'</dd></dl></div>';
 h+='<div class="card"><header class="card-h"><div><h2>Images</h2></div>'+edit('media')+'</header>'+(st.images.length?'<div class="pw-thumbs">'+st.images.map(function(i){return '<img src="'+esc(i.url)+'" alt="">'}).join('')+'</div>':'<p class="pw-empty">No images yet.</p>')+'</div>';
 if(st.type==='simple'){h+='<div class="card"><header class="card-h"><div><h2>Pricing &amp; stock</h2></div>'+edit('price')+'</header><dl class="pw-dl"><dt>Regular price</dt><dd>'+(+F.price.value>0?kes(+F.price.value):'-')+'</dd><dt>Sale price</dt><dd>'+(+F.sale_price.value>0?kes(+F.sale_price.value):'<span class="mute">None</span>')+'</dd><dt>SKU</dt><dd>'+(esc(val('sku'))||'<span class="mute">None</span>')+'</dd><dt>Stock</dt><dd>'+esc(stockInfo())+'</dd><dt>Shipping &amp; limits</dt><dd>'+(ship.join(' &middot; ')||'<span class="mute">None</span>')+'</dd></dl></div>'}
 else{h+='<div class="card"><header class="card-h"><div><h2>Attributes</h2></div>'+edit('attrs')+'</header><dl class="pw-dl">'+st.attrs.map(function(a){return '<dt>'+esc(a.name)+(a.fv?'':' <small class="mute">(info only)</small>')+'</dt><dd>'+a.vals.map(function(x){return esc(x.v)}).join(', ')+'</dd>'}).join('')+'</dl></div>';
  var rows=st.vars.slice(0,12);
  h+='<div class="card"><header class="card-h"><div><h2>Variations</h2><p>'+st.vars.length+' total - '+st.vars.filter(function(v){return v.on}).length+' enabled - '+esc(stockInfo())+'</p></div>'+edit('vars')+'</header><div class="tw"><table class="pw-rt"><thead><tr><th>Variation</th><th>SKU</th><th class="r">Price</th><th class="r">Stock</th></tr></thead><tbody>'+rows.map(function(v){var p=+v.price,s=+v.sale;return '<tr'+(v.on?'':' class="off"')+'><td>'+esc(label(v))+'</td><td>'+(esc(v.sku)||'-')+'</td><td class="r">'+(p>0?(s>0&&s<p?kes(s)+' <s class="mute">'+kes(p)+'</s>':kes(p)):'-')+'</td><td class="r">'+(v.stock===''?'-':esc(v.stock))+'</td></tr>'}).join('')+'</tbody></table></div>'+(st.vars.length>12?'<p class="pw-empty">+ '+(st.vars.length-12)+' more variation(s)</p>':'')+'<p class="pw-empty">Shipping &amp; limits: '+(ship.join(' &middot; ')||'none set')+'</p></div>'}
 h+='</div><aside><div class="card"><header class="card-h"><div><h2>Before you publish</h2></div></header>'+checklist(bad)+'<label class="opt pw-vis"><span><b>Visible on the store</b><small class="mute">Turn off to save as a hidden draft.</small></span><span class="sw"><input type="checkbox" name="active" value="1"'+(S.f.active?' checked':'')+'><i></i></span></label></div></aside></div>';
 $('#pw-review').innerHTML=h;var vis=$('[name=active]',$('#pw-review'));vis.addEventListener('change',function(){S.f.active=vis.checked?1:0;setDirty()})}
function checklist(bad){var r=[],nm=val('name').length>=2,imgs=st.images.length,ok;
 r.push([nm?'ok':'bad','Product name',nm?'':'Required']);
 r.push([imgs?'ok':'warn','Images',imgs?imgs+' uploaded':'Add at least one so customers can see the product']);
 if(st.type==='simple'){ok=+F.price.value>0;r.push([ok?'ok':'bad','Price',ok?'':'Enter a regular price']);r.push([val('sku')?'ok':'warn','SKU',val('sku')?'':'Recommended for stock keeping'])}
 else{var a=st.vars.filter(function(v){return v.on}),all=a.length&&a.every(function(v){return+v.price>0});r.push([all?'ok':'bad','Variations',all?a.length+' enabled and priced':'Enable and price at least one variation']);
  var noimg=a.filter(function(v){return!v.img}).length;if(st.images.length>1)r.push([noimg?'warn':'ok','Variation images',noimg?noimg+' without a specific image (the cover is used)':'All set'])}
 r.push([val('meta_desc')||val('short_desc')?'ok':'warn','Search description',val('meta_desc')||val('short_desc')?'':'A short description helps search results']);
 if(bad)r.unshift(['bad','Fix before saving','Open the "'+LABEL[bad[0]]+'" step: '+bad[1][0][1]]);
 return '<ul class="pw-chk">'+r.map(function(x){return '<li class="'+x[0]+'"><i>'+(x[0]==='ok'?'\u2713':x[0]==='warn'?'!':'\u2715')+'</i><span><b>'+esc(x[1])+'</b>'+(x[2]?'<small>'+esc(x[2])+'</small>':'')+'</span></li>'}).join('')+'</ul>'}
$('#pw-review').addEventListener('click',function(e){var b=e.target.closest('[data-edit]');if(b)show(b.getAttribute('data-edit'),true)});
/* ================= save ================= */
function payload(forceActive){var f={};['name','short_desc','description','category_id','price','sale_price','sku','stock','stock_status','low_stock','max_qty','weight','dimensions','ship_note','meta_title','meta_desc'].forEach(function(n){f[n]=F[n]?F[n].value:''});
 f.manage_stock=F.manage_stock.checked?1:0;['trending','new_arrival','hot_deal'].forEach(function(n){f[n]=F[n].checked?1:0});f.active=forceActive===0?0:(S.f.active?1:0);
 var files=[],imgs=st.images.map(function(i){if(i.id)return{k:i.k,e:i.id};files.push(i.blob);return{k:i.k,n:files.length-1}});
 return{d:{id:S.id,type:st.type,f:f,images:imgs,attrs:st.type==='variable'?st.attrs:[],vars:st.type==='variable'?st.vars.map(function(v){return{uid:v.uid,vals:v.vals,sku:v.sku,price:v.price,sale:v.sale,stock:v.stock,img:v.img,on:v.on,label:label(v)}}):[]},files:files}}
function save(draft){if(saving)return;var bad=firstBad();if(bad){show(bad[0],true,true);showErr(bad[1]);return}
 var p=payload(draft?0:undefined),fd=new FormData();fd.append('t',csrf);fd.append('act','pw_save');fd.append('data',JSON.stringify(p.d));p.files.forEach(function(f){fd.append('images[]',f,f.name||'image.webp')});
 saving=true;var pub=$('#pw-pub'),dr=$('#pw-draft'),old=pub.innerHTML;pub.disabled=dr.disabled=true;(draft?dr:pub).insertAdjacentHTML('afterbegin','<i class="pw-spin" aria-hidden="true"></i>');
 var done=function(){saving=false;pub.disabled=dr.disabled=false;$$('.pw-spin',form).forEach(function(x){x.remove()})};
 fetch(location.href.split('#')[0],{method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'fetch'}}).then(function(r){return r.text().then(function(t){var j;try{j=JSON.parse(t)}catch(e){j={ok:false,msg:'The server sent an unexpected reply (the upload may be too large). Try fewer or smaller images.'}}return j})},function(){return{ok:false,msg:'Network error - check your connection and try again.'}})
 .then(function(j){done();if(j.t)csrf=j.t;
  if(j.retry){toast('Your session token refreshed - please press save again.','er');return}
  if(!j.ok){var er=j.errors&&j.errors[0];if(er&&STEPS[st.type].indexOf(er.step)>-1){show(er.step,true,true);var el=null;if(er.field&&er.field.indexOf('var:')===0){var tr=$('tr[data-x="'+er.field.slice(4)+'"]');if(tr)el=$('[data-f=price]',tr)}else if(F[er.field])el=F[er.field];else if(er.field==='gen')el=$('#pw-gen');showErr([[el,er.msg]])}else{var a=$('#pw-alert');a.textContent=j.msg||'Could not save the product.';a.hidden=false;window.scrollTo({top:0,behavior:'smooth'})}return}
  dirty=false;S.id=j.id;S.slug=(j.view||'').replace('/product/','');
  $$('.pw-p',form).forEach(function(x){x.hidden=true});$('#pw-steps').hidden=true;$('#pw-alert').hidden=true;
  $('#pw-ok-t').textContent=j.active?'Product published':'Draft saved';$('#pw-ok-m').textContent='"'+j.name+'" '+(j.active?'is now live on your store.':'was saved and is hidden from the store.');
  $('#pw-ok-v').href=j.view;$('#pw-ok-v').hidden=!j.active;$('#pw-ok-e').href=j.edit;$('#pw-ok').hidden=false;buttons();window.scrollTo({top:0,behavior:'smooth'});
  try{history.replaceState(null,'',j.edit)}catch(e){}})}
$('#pw-pub').addEventListener('click',function(){save(false)});$('#pw-draft').addEventListener('click',function(){save(true)});
/* ================= start ================= */
if(S.f.stock===''&&!S.f.manage_stock){}
(function init(){var h=(location.hash||'').replace('#',''),start='type';
 if(st.type){setType(st.type,true);start=S.id?'basics':'type'}
 if(h&&STEPS[st.type||'simple'].indexOf(h)>-1&&(st.type||h==='type')&&(S.id||h==='type'))start=h;
 serp();syncStock();show(start,false,true)})();
})();
</script>
HTML;
}
