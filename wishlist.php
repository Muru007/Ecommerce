<?php require 'lib.php';
/* Toggle (AJAX + no-JS POST) */
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$id=(int)($_POST['id']??0);$on=false;$name='';
 $p=$id?q("SELECT id,name FROM products WHERE id=? AND active=1",[$id])->fetch():null;
 if($p){$name=$p['name'];if(isset($_SESSION['wl'][$id])){unset($_SESSION['wl'][$id]);wlSave($id,false);}else{$_SESSION['wl'][$id]=1;$on=true;wlSave($id,true);}}
 if(isAjax())jout(['ok'=>(bool)$p,'on'=>$on,'id'=>$id,'name'=>$name,'count'=>count($_SESSION['wl']??[]),'msg'=>$p?'':'Product not found.']);
 header('Location: '.back('/wishlist.php'));exit;}
if(isset($_GET['add'])&&q("SELECT 1 FROM products WHERE id=? AND active=1",[(int)$_GET['add']])->fetchColumn()){$_SESSION['wl'][(int)$_GET['add']]=1;wlSave((int)$_GET['add'],true);}if(isset($_GET['del'])){unset($_SESSION['wl'][(int)$_GET['del']]);wlSave((int)$_GET['del'],false);}
if(isset($_GET['add'])||isset($_GET['del'])){header('Location: /wishlist.php');exit;}
if(loggedIn()&&customer())wlLoad((int)$_SESSION['cid']);
$ids=array_keys($_SESSION['wl']??[]);top('Wishlist | Urban Source Suppliers','Products you have saved at Urban Source Suppliers.');echo '<section class="wrap sec" id="wlp"><div class="pgh"><span class="eb">Saved for later</span><h1>Your Wishlist</h1></div>';
$shown=0;if($ids){$out='';foreach($ids as $i){$p=q("SELECT * FROM products WHERE id=? AND active=1",[$i])->fetch();if($p){ob_start();card($p);$out.=ob_get_clean();$shown++;}}
 if($shown)echo '<div class="grid" id="wlg">'.$out.'</div>';}
echo '<div class="empty" id="wle"'.($shown?' hidden':'').'><div class="cd-ei">'.ic('heart').'</div><h2>Nothing saved yet</h2><p>Tap the heart on any product to keep it here for later.</p><a class="btn" href="/shop.php">Discover products</a></div>';
echo '</section>';bottom();
