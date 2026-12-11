<?php if(!defined('ADM'))exit;
function mod_post(){
 global $A,$all;
 if(isset($_POST['del'])){if((int)$_POST['del']!==(int)$A['id']){q("DELETE FROM admins WHERE id=?",[(int)$_POST['del']]);aflash('Admin removed.');}else aflash('You cannot delete yourself.','er');}
 elseif(isset($_POST['email'])){
  if(strlen($_POST['pass'])<8||!in_array($_POST['role'],$all,true)||!filter_var($_POST['email'],FILTER_VALIDATE_EMAIL)||!trim($_POST['name']))aflash('Enter a name, valid email, a role and a password of 8+ characters.','er');
  else try{q("INSERT INTO admins(name,email,pass,role) VALUES(?,?,?,?)",[trim($_POST['name']),trim($_POST['email']),password_hash($_POST['pass'],PASSWORD_DEFAULT),$_POST['role']]);aflash('Admin added.');}catch(Exception $x){aflash('That email already exists.','er');}
 }
 redir('?p=admins');
}
function mod_view(){
 global $A;
 echo pageHead('Admin users','Control who can manage the store.');
 echo '<div class="od-grid"><section class="card"><header class="card-h"><div><h2>Team</h2></div></header><div class="tw"><table class="tbl"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr></thead><tbody>';
 foreach(q("SELECT * FROM admins ORDER BY id")->fetchAll() as $r)echo '<tr><td data-label="Name"><b>'.h($r['name']).'</b></td><td data-label="Email">'.h($r['email']).'</td><td data-label="Role">'.badge(ucfirst($r['role']),['super'=>'violet','manager'=>'blue','staff'=>'gray'][$r['role']]??'gray').'</td><td class="act">'.($r['id']!=$A['id']?'<form method="post">'.tk().'<button class="icon-b danger" name="del" value="'.$r['id'].'" data-confirm="Remove '.h($r['name']).'?" aria-label="Delete '.h($r['name']).'">'.ai('trash').'</button></form>':'<small class="mute">You</small>').'</td></tr>';
 echo '</tbody></table></div></section><aside><form method="post" class="card stack">'.tk().'<header class="card-h"><div><h2>Add admin</h2></div></header>
 <label class="fl"><span>Name</span><input name="name" required></label><label class="fl"><span>Email</span><input type="email" name="email" required></label><label class="fl"><span>Password (8+)</span><input type="password" name="pass" required minlength="8" autocomplete="new-password"></label>
 <label class="fl"><span>Role</span><select name="role"><option value="staff">Staff — orders, customers, enquiries</option><option value="manager">Manager — + products, categories, banners, reports</option><option value="super">Super admin — everything</option></select></label><button class="btn btn-p btn-block">Add admin</button></form></aside></div>';
}
