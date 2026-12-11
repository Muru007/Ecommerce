<?php if(!defined('ADM'))exit;
function mod_post(){
 if(isset($_POST['del'])){q("DELETE FROM banners WHERE id=?",[(int)$_POST['del']]);aflash('Banner deleted.');redir('?p=banners');}
 $img=null;if(!empty($_FILES['image']['tmp_name'])&&($f=saveImg($_FILES['image']['tmp_name'])))$img='uploads/'.$f;
 $d=[trim($_POST['title']??''),trim($_POST['subtitle']??''),trim($_POST['cta_text']??''),trim($_POST['cta_url']??''),(int)($_POST['sort']??0),isset($_POST['active'])?1:0];
 if(!empty($_POST['id'])){q("UPDATE banners SET title=?,subtitle=?,cta_text=?,cta_url=?,sort=?,active=?".($img?",image=?":"")." WHERE id=?",array_merge($d,$img?[$img]:[],[(int)$_POST['id']]));aflash('Banner saved.');}
 elseif($img){q("INSERT INTO banners(title,subtitle,cta_text,cta_url,sort,active,image) VALUES(?,?,?,?,?,?,?)",array_merge($d,[$img]));aflash('Banner added.');}
 else aflash('A new banner needs an image.','er');
 redir('?p=banners');
}
function mod_view(){
 echo pageHead('Banners','Home page slider. Lower order numbers appear first.');
 $bs=q("SELECT * FROM banners ORDER BY sort,id")->fetchAll();$bs[]=['id'=>0,'title'=>'','subtitle'=>'','cta_text'=>'Shop Now','cta_url'=>'/shop.php','sort'=>count($bs)+1,'active'=>1,'image'=>''];
 echo '<div class="bgrid">';
 foreach($bs as $b){
  echo '<form method="post" enctype="multipart/form-data" class="card ban">'.tk().'<input type="hidden" name="id" value="'.$b['id'].'"><header class="card-h"><div><h2>'.($b['id']?'Banner #'.$b['id']:'New banner').'</h2>'.(!$b['id']?'<p>An image is required.</p>':'').'</div>'.($b['id']?($b['active']?badge('Active','green'):badge('Hidden','gray')):'').'</header>'
  .($b['image']?'<div class="ban-p"><img src="/'.h(ltrim($b['image'],'/')).'" alt="" loading="lazy"></div>':'<div class="ban-p ban-e">'.ai('banners').'</div>')
  .'<div class="stack"><label class="fl"><span>Headline</span><input name="title" value="'.h($b['title']).'"></label><label class="fl"><span>Subtitle</span><input name="subtitle" value="'.h($b['subtitle']).'"></label>
  <div class="row2"><label class="fl"><span>Button text</span><input name="cta_text" value="'.h($b['cta_text']).'"></label><label class="fl"><span>Button link</span><input name="cta_url" value="'.h($b['cta_url']).'"></label></div>
  <div class="row2"><label class="fl"><span>Order</span><input type="number" name="sort" value="'.(int)$b['sort'].'"></label><label class="fl"><span>Image (16:9)</span><input type="file" name="image" accept="image/*"></label></div>
  <label class="opt"><span><b>Active</b><small>Show on the home page slider</small></span><span class="sw"><input type="checkbox" name="active" '.($b['active']?'checked':'').'><i></i></span></label></div>
  <div class="cat-a"><button class="btn btn-p btn-sm">Save</button>'.($b['id']?'<button class="btn btn-d btn-sm" name="del" value="'.$b['id'].'" formnovalidate data-confirm="Delete this banner?">'.ai('trash').'</button>':'').'</div></form>';
 }
 echo '</div>';
}
