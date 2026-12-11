<?php
/* Customer accounts: phone + password (email optional).
   Included by lib.php. Tables are created automatically on first use. */

const REMEMBER_COOKIE='uss_rm';
const REMEMBER_DAYS=30;
const MAX_FAILS=5;
const LOCK_MINUTES=15;

function isHttps(){return (!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||(($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https');}

/* ---------- schema (safe to call on every request that needs it) ---------- */
function custSchema(){static $done=false;if($done)return;$done=true;
 try{q("SELECT id FROM customers LIMIT 1");}
 catch(Exception $e){
  db()->exec("CREATE TABLE IF NOT EXISTS customers(id INT AUTO_INCREMENT PRIMARY KEY,phone VARCHAR(20) NOT NULL UNIQUE,email VARCHAR(150) NULL UNIQUE,name VARCHAR(120) NULL,pass VARCHAR(255) NOT NULL,fails INT NOT NULL DEFAULT 0,locked_until DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,last_login DATETIME NULL)");
 }
 try{q("SELECT customer_id FROM orders LIMIT 1");}
 catch(Exception $e){try{db()->exec("ALTER TABLE orders ADD customer_id INT NULL, ADD INDEX(customer_id)");}catch(Exception $x){}}
 try{q("SELECT customer_id FROM customer_wishlist LIMIT 1");}
 catch(Exception $e){db()->exec("CREATE TABLE IF NOT EXISTS customer_wishlist(customer_id INT NOT NULL,product_id INT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(customer_id,product_id))");}
 try{q("SELECT id FROM customer_tokens LIMIT 1");}
 catch(Exception $e){db()->exec("CREATE TABLE IF NOT EXISTS customer_tokens(id INT AUTO_INCREMENT PRIMARY KEY,customer_id INT NOT NULL,selector CHAR(24) NOT NULL UNIQUE,token_hash CHAR(64) NOT NULL,expires_at DATETIME NOT NULL,INDEX(customer_id))");}
}

/* ---------- validation ---------- */
/* Normalises Kenyan numbers (07.., 01.., 7.., 254.., +254..) to 2547XXXXXXXX. Other countries need a leading +. Returns null if invalid. */
function normPhone($p){
 $p=trim((string)$p);$plus=strpos($p,'+')===0;$d=preg_replace('/\D+/','',$p);if($d==='')return null;
 if(!$plus&&strpos($d,'00')===0){$d=substr($d,2);$plus=true;}
 if(!$plus||strpos($d,'254')===0){
  if(strpos($d,'254')===0)$d=substr($d,3);elseif($d[0]==='0')$d=substr($d,1);
  return preg_match('/^[17]\d{8}$/',$d)?'254'.$d:null;}
 return preg_match('/^[1-9]\d{7,14}$/',$d)?$d:null;}
function showPhone($n){$n=(string)$n;if(preg_match('/^254([17]\d{2})(\d{3})(\d{3})$/',$n,$m))return '0'.$m[1].' '.$m[2].' '.$m[3];return '+'.$n;}
function pwErr($p){if(strlen($p)<8)return 'Password must be at least 8 characters.';if(strlen($p)>128)return 'Password is too long (128 characters max).';return '';}
/* only same-site relative paths are allowed as redirect targets */
function safeNext($u){$u=(string)$u;if($u===''||$u[0]!=='/'||strpos($u,'//')===0||strpos($u,'\\')!==false||preg_match('/[\r\n]/',$u))return '/account.php';return $u;}

/* ---------- session ---------- */
function pwv($c){return hash('sha256',$c['pass']);}
function custLogin($c,$remember=false){
 session_regenerate_id(true);
 $_SESSION['cid']=(int)$c['id'];$_SESSION['cpv']=pwv($c);unset($_SESSION['t']);
 q("UPDATE customers SET fails=0,locked_until=NULL,last_login=NOW() WHERE id=?",[$c['id']]);
 wlMerge((int)$c['id']);
 if($remember)rememberSet((int)$c['id']);
}
function custLogout(){
 if(!empty($_SESSION['cid'])||isset($_COOKIE[REMEMBER_COOKIE]))rememberClear(true);
 foreach(['cid','cpv','wl'] as $k)unset($_SESSION[$k]);
 session_regenerate_id(true);unset($_SESSION['t']);
}
/* The logged-in customer row, or null. Also restores a "keep me signed in" session. */
function customer(){static $c=false;if($c!==false)return $c;$c=null;
 if(empty($_SESSION['cid'])&&isset($_COOKIE[REMEMBER_COOKIE]))rememberRestore();
 if(!empty($_SESSION['cid'])){
  try{custSchema();$r=q("SELECT * FROM customers WHERE id=?",[$_SESSION['cid']])->fetch();}catch(Exception $e){$r=null;}
  if($r&&hash_equals(pwv($r),(string)($_SESSION['cpv']??'')))$c=$r;
  else{unset($_SESSION['cid'],$_SESSION['cpv']);}
 }
 return $c;}
function loggedIn(){return !empty($_SESSION['cid']);}
function requireCustomer(){$c=customer();if(!$c){flash('Please log in to continue.');header('Location: /login.php?next='.rawurlencode($_SERVER['REQUEST_URI']??'/account.php'));exit;}return $c;}

/* ---------- keep me signed in (hashed, rotating token) ---------- */
function rememberCookie($v,$exp){setcookie(REMEMBER_COOKIE,$v,['expires'=>$exp,'path'=>'/','secure'=>isHttps(),'httponly'=>true,'samesite'=>'Lax']);}
function rememberSet($cid){custSchema();$sel=bin2hex(random_bytes(12));$tok=bin2hex(random_bytes(32));$exp=time()+REMEMBER_DAYS*86400;
 q("INSERT INTO customer_tokens(customer_id,selector,token_hash,expires_at) VALUES(?,?,?,?)",[$cid,$sel,hash('sha256',$tok),date('Y-m-d H:i:s',$exp)]);
 q("DELETE FROM customer_tokens WHERE expires_at<NOW()");rememberCookie($sel.':'.$tok,$exp);}
function rememberClear($cookieToo=false){
 if(isset($_COOKIE[REMEMBER_COOKIE])){$p=explode(':',(string)$_COOKIE[REMEMBER_COOKIE]);if(!empty($p[0])){try{q("DELETE FROM customer_tokens WHERE selector=?",[$p[0]]);}catch(Exception $e){}}}
 if($cookieToo)rememberCookie('',time()-3600);}
function rememberRestore(){
 $p=explode(':',(string)$_COOKIE[REMEMBER_COOKIE]);if(count($p)!==2||!preg_match('/^[a-f0-9]{24}$/',$p[0])||!preg_match('/^[a-f0-9]{64}$/',$p[1])){rememberCookie('',time()-3600);return;}
 try{custSchema();$t=q("SELECT * FROM customer_tokens WHERE selector=? AND expires_at>NOW()",[$p[0]])->fetch();
  if($t&&hash_equals($t['token_hash'],hash('sha256',$p[1]))){
   $c=q("SELECT * FROM customers WHERE id=?",[$t['customer_id']])->fetch();
   if($c){q("DELETE FROM customer_tokens WHERE id=?",[$t['id']]);session_regenerate_id(true);$_SESSION['cid']=(int)$c['id'];$_SESSION['cpv']=pwv($c);wlMerge((int)$c['id']);rememberSet((int)$c['id']);return;}}
  rememberCookie('',time()-3600);
 }catch(Exception $e){}}

/* ---------- register / authenticate ---------- */
/* returns [customerRow|null, errors[]] */
function custRegister($phone,$pass,$email){
 $err=[];$ph=normPhone($phone);$email=trim($email);
 if(!$ph)$err['phone']='Enter a valid phone number, e.g. 0712 345 678.';
 if($m=pwErr($pass))$err['pass']=$m;
 if($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150))$err['email']='Enter a valid email address or leave it blank.';
 if($err)return[null,$err];
 custSchema();
 if(q("SELECT 1 FROM customers WHERE phone=?",[$ph])->fetchColumn())return[null,['phone'=>'An account with this phone number already exists. Please log in instead.']];
 if($email!==''&&q("SELECT 1 FROM customers WHERE email=?",[$email])->fetchColumn())return[null,['email'=>'This email is already used by another account.']];
 try{q("INSERT INTO customers(phone,email,pass) VALUES(?,?,?)",[$ph,$email!==''?$email:null,password_hash($pass,PASSWORD_DEFAULT)]);}
 catch(Exception $e){return[null,['phone'=>'This phone number or email is already registered.']];}
 return[q("SELECT * FROM customers WHERE id=?",[db()->lastInsertId()])->fetch(),[]];}
function custAuth($phone,$pass){
 $ph=normPhone($phone);if(!$ph)return[null,'Enter a valid phone number.'];custSchema();
 $c=q("SELECT * FROM customers WHERE phone=?",[$ph])->fetch();
 $bad='Incorrect phone number or password.';
 if(!$c){password_verify($pass,'$2y$10$abcdefghijklmnopqrstuuJ2b8p0kU5JkQ8n9Zq1Qz3vQ1m9r7y2K');return[null,$bad];}
 if($c['locked_until']&&strtotime($c['locked_until'])>time())return[null,'Too many failed attempts. Try again in '.max(1,(int)ceil((strtotime($c['locked_until'])-time())/60)).' minute(s).'];
 if(!password_verify($pass,$c['pass'])){
  $f=(int)$c['fails']+1;
  if($f>=MAX_FAILS)q("UPDATE customers SET fails=0,locked_until=? WHERE id=?",[date('Y-m-d H:i:s',time()+LOCK_MINUTES*60),$c['id']]);
  else q("UPDATE customers SET fails=? WHERE id=?",[$f,$c['id']]);
  return[null,$bad];}
 if(password_needs_rehash($c['pass'],PASSWORD_DEFAULT)){$n=password_hash($pass,PASSWORD_DEFAULT);q("UPDATE customers SET pass=? WHERE id=?",[$n,$c['id']]);$c['pass']=$n;}
 return[$c,''];}

/* ---------- wishlist: session is the working copy, DB is the saved copy ---------- */
function wlMerge($cid){custSchema();
 foreach(array_keys($_SESSION['wl']??[]) as $pid)q("INSERT IGNORE INTO customer_wishlist(customer_id,product_id) VALUES(?,?)",[$cid,(int)$pid]);
 wlLoad($cid);}
function wlLoad($cid){custSchema();$_SESSION['wl']=[];
 foreach(q("SELECT w.product_id FROM customer_wishlist w JOIN products p ON p.id=w.product_id WHERE w.customer_id=? ORDER BY w.created_at DESC",[$cid])->fetchAll(PDO::FETCH_COLUMN) as $pid)$_SESSION['wl'][(int)$pid]=1;}
function wlSave($pid,$on){if(empty($_SESSION['cid']))return;try{custSchema();$cid=(int)$_SESSION['cid'];
 if($on)q("INSERT IGNORE INTO customer_wishlist(customer_id,product_id) VALUES(?,?)",[$cid,(int)$pid]);
 else q("DELETE FROM customer_wishlist WHERE customer_id=? AND product_id=?",[$cid,(int)$pid]);}catch(Exception $e){}}

/* ---------- order status helpers for the customer account ---------- */
function orderFlow($m){return $m==='delivery'?['pending','confirmed','out_for_delivery','completed']:(in_array($m,['collection','cod'],true)?['pending','confirmed','ready_for_collection','completed']:['pending','confirmed','completed']);}
function statusLabel($s){return['pending'=>'Pending','confirmed'=>'Confirmed','out_for_delivery'=>'Out for delivery','ready_for_collection'=>'Ready for collection','completed'=>'Completed','cancelled'=>'Cancelled'][$s]??ucfirst(str_replace('_',' ',$s));}
function methodLabel($m){return['whatsapp'=>'WhatsApp order','delivery'=>'Delivery','collection'=>'Store collection','cod'=>'Cash on collection'][$m]??$m;}
function orderActive($s){return !in_array($s,['completed','cancelled'],true);}
