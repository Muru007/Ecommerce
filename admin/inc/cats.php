<?php if(!defined('ADM'))exit;
function mod_post(){
 if(isset($_POST['repair'])){try{$r=catRepair();}catch(Throwable $e){aflash('Repair failed: '.$e->getMessage(),'er');redir('?p=cats');}aflash($r?'Categories table repaired: '.implode('; ',$r).'.':'Checked the categories table. Nothing needed fixing.');redir('?p=cats');}
 try{cat_save();}catch(Throwable $e){aflash('Could not save the category: '.$e->getMessage(),'er');redir('?p=cats');}
}
/* Fixes the usual causes of a broken Categories page: missing table/columns, blank names or slugs, products pointing at deleted categories, crashed MyISAM table. Returns a list of what it changed. */
function catRepair(){$fx=[];$db=db();
 try{$db->exec("CREATE TABLE IF NOT EXISTS categories(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120),slug VARCHAR(140) UNIQUE)");}catch(Throwable $e){}
 try{q("SELECT image FROM categories LIMIT 1");}catch(Throwable $e){try{$db->exec("ALTER TABLE categories ADD image VARCHAR(150) NULL");$fx[]='added missing image column';}catch(Throwable $x){}}
 try{q("SELECT category_id FROM products LIMIT 1");}catch(Throwable $e){try{$db->exec("ALTER TABLE products ADD category_id INT NULL");$fx[]='added missing products.category_id column';}catch(Throwable $x){}}
 try{$n=$db->exec("UPDATE categories SET name=CONCAT('Category ',id) WHERE name IS NULL OR TRIM(name)=''");if($n)$fx[]=$n.' blank name(s) filled';}catch(Throwable $e){}
 try{foreach(q("SELECT id,name FROM categories WHERE slug IS NULL OR TRIM(slug)=''")->fetchAll() as $r){$sl=slug($r['name']);if($sl===''||q("SELECT COUNT(*) FROM categories WHERE slug=?",[$sl])->fetchColumn())$sl='category-'.$r['id'];q("UPDATE categories SET slug=? WHERE id=?",[$sl,$r['id']]);$fx[]='fixed blank slug for "'.$r['name'].'"';}}catch(Throwable $e){}
 try{$n=$db->exec("UPDATE products SET category_id=NULL WHERE category_id IS NOT NULL AND category_id NOT IN (SELECT id FROM categories)");if($n)$fx[]=$n.' product(s) pointing at a deleted category set to uncategorised';}catch(Throwable $e){}
 try{foreach($db->query("REPAIR TABLE categories")->fetchAll() as $r){if(strtolower((string)($r['Msg_type']??''))==='error')$fx[]='table repair: '.$r['Msg_text'];}}catch(Throwable $e){}
 return $fx;}
function cat_rows(){$sql="SELECT c.*,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) n FROM categories c ORDER BY name";
 try{return q($sql)->fetchAll();}
 catch(Throwable $e){$GLOBALS['cat_fix']=catRepair();try{return q($sql)->fetchAll();}catch(Throwable $e2){$GLOBALS['cat_err']=$e2->getMessage();return[];}}}
function cat_save(){
 $id=(int)($_POST['id']??0);$up=dirname(__DIR__,2).'/uploads/';
 if(isset($_POST['del'])){$f=q("SELECT image FROM categories WHERE id=?",[(int)$_POST['del']])->fetchColumn();if($f)@unlink($up.$f);q("DELETE FROM categories WHERE id=?",[(int)$_POST['del']]);aflash('Category deleted. Its products are now uncategorised.');}
 elseif(isset($_POST['rmimg'])){$f=q("SELECT image FROM categories WHERE id=?",[$id])->fetchColumn();if($f)@unlink($up.$f);q("UPDATE categories SET image=NULL WHERE id=?",[$id]);aflash('Image removed.');}
 elseif(trim($_POST['name']??'')){
  $n=trim($_POST['name']);$img=null;
  if(!empty($_FILES['image']['tmp_name'])&&$_FILES['image']['error']===0&&$_FILES['image']['size']<8e6)$img=saveCat($_FILES['image']['tmp_name']);
  if($id){if($img){$f=q("SELECT image FROM categories WHERE id=?",[$id])->fetchColumn();if($f)@unlink($up.$f);q("UPDATE categories SET name=?,image=? WHERE id=?",[$n,$img,$id]);}else q("UPDATE categories SET name=? WHERE id=?",[$n,$id]);}
  else{q("INSERT IGNORE INTO categories(name,slug,image) VALUES(?,?,?)",[$n,slug($n),$img]);}
  aflash('Category saved.');
 }else aflash('Enter a category name.','er');
 redir('?p=cats');
}
function mod_view(){
 echo pageHead('Categories','Organise the catalogue. Images appear as circles on the storefront.','<form method="post">'.tk().'<button class="btn btn-g btn-sm" name="repair" value="1" title="Fix blank names/slugs, missing columns and orphaned products">Repair table</button></form>');
 echo '<form method="post" enctype="multipart/form-data" class="card addrow">'.tk().'<label class="fl"><span>New category name</span><input name="name" required maxlength="120" placeholder="e.g. Microwaves"></label><label class="fl"><span>Image (optional)</span><input type="file" name="image" accept="image/*"></label><button class="btn btn-p">'.ai('plus').'<span>Add category</span></button></form>';
 $rows=cat_rows();
 if(!empty($GLOBALS['cat_fix']))echo '<div class="alert alert-info">'.ai('info').'<span>The categories table had a problem and was repaired automatically: '.h(implode('; ',$GLOBALS['cat_fix'])).'.</span></div>';
 if(!empty($GLOBALS['cat_err']))echo '<p class="alert alert-er" role="alert">'.ai('alert').'Categories could not be read from the database: '.h($GLOBALS['cat_err']).'</p>';
 if(!$rows){echo empty_state('No categories yet','Add your first category above.');return;}
 echo '<div class="cgrid">';
 foreach($rows as $c)echo '<form method="post" enctype="multipart/form-data" class="card cat">'.tk().'<input type="hidden" name="id" value="'.$c['id'].'"><div class="cat-i">'.(!empty($c['image'])?'<img src="/uploads/'.h($c['image']).'" alt="">':'<span>'.h(mb_strtoupper(mb_substr($c['name'],0,1))).'</span>').'</div><a class="cat-n" href="?p=products&cat='.$c['id'].'">'.(int)$c['n'].' product'.($c['n']==1?'':'s').'</a>
 <label class="fl"><span>Name</span><input name="name" value="'.h($c['name']).'" required></label><label class="fl"><span>'.(!empty($c['image'])?'Replace image':'Upload image').'</span><input type="file" name="image" accept="image/*"></label>
 <div class="cat-a"><button class="btn btn-p btn-sm">Save</button>'.(!empty($c['image'])?'<button class="btn btn-g btn-sm" name="rmimg" value="1" formnovalidate>Remove image</button>':'').'<button class="btn btn-d btn-sm" name="del" value="'.$c['id'].'" formnovalidate data-confirm="Delete “'.h($c['name']).'”? Its '.(int)$c['n'].' product(s) will become uncategorised.">'.ai('trash').'</button></div></form>';
 echo '</div>';
}
