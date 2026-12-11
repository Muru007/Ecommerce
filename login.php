<?php require 'lib.php';
$next=safeNext($_GET['next']??$_POST['next']??'');
if(customer()){header('Location: '.$next);exit;}
$mode=(($_POST['mode']??$_GET['mode']??'login')==='register')?'register':'login';
$err=[];$gen='';$v=['phone'=>'','email'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){chk();
 $v['phone']=trim($_POST['phone']??'');$v['email']=trim($_POST['email']??'');$pass=(string)($_POST['pass']??'');
 try{
  if($mode==='register'){
   [$c,$err]=custRegister($v['phone'],$pass,$v['email']);
   if($c){custLogin($c,!empty($_POST['remember']));flash('Welcome to '.site('brand_short').'! Your account is ready.');header('Location: '.$next);exit;}
  }else{
   if($v['phone']===''||$pass==='')$err['gen']='Enter your phone number and password.';
   else{[$c,$m]=custAuth($v['phone'],$pass);
    if($c){custLogin($c,!empty($_POST['remember']));header('Location: '.$next);exit;}
    $err['gen']=$m;}
  }
 }catch(Exception $x){$err['gen']='Something went wrong on our side. Please try again in a moment.';}
}
$nx=$next!=='/account.php'?'&next='.rawurlencode($next):'';
function fe($e,$k){return isset($e[$k])?'<small class="fe" role="alert">'.h($e[$k]).'</small>':'';}
top(($mode==='register'?'Create Account':'Login').' | Urban Source Suppliers','Log in or create an Urban Source Suppliers account with just your phone number and a password.','nocd');?>
<section class="wrap sec auth">
<div class="auth-card" data-auth data-mode="<?=$mode?>">
 <div class="auth-hd"><span class="eb">My account</span><h1 id="auth-t"><?=$mode==='register'?'Create your account':'Welcome back'?></h1><p id="auth-s"><?=$mode==='register'?'Just a phone number and a password. Email is optional.':'Log in to track orders and manage your wishlist.'?></p></div>
 <div class="auth-tabs" role="tablist" aria-label="Login or create account">
  <a role="tab" href="/login.php?mode=login<?=$nx?>" data-tab="login" aria-selected="<?=$mode==='login'?'true':'false'?>" class="<?=$mode==='login'?'on':''?>">Login</a>
  <a role="tab" href="/login.php?mode=register<?=$nx?>" data-tab="register" aria-selected="<?=$mode==='register'?'true':'false'?>" class="<?=$mode==='register'?'on':''?>">Create Account</a>
  <i aria-hidden="true"></i>
 </div>

 <form method="post" action="/login.php" class="auth-pane<?=$mode==='login'?' on':''?>" data-pane="login" novalidate>
  <?=tk()?><input type="hidden" name="mode" value="login"><input type="hidden" name="next" value="<?=h($next)?>">
  <?php if($mode==='login'&&!empty($err['gen']))echo '<p class="er auth-er" role="alert">'.h($err['gen']).'</p>';?>
  <label class="af">Phone number <em class="rq">Required</em><span class="inp"><?=ic('phone')?><input name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07XX XXX XXX" value="<?=$mode==='login'?h($v['phone']):''?>" required></span></label>
  <label class="af">Password <em class="rq">Required</em><span class="inp"><?=ic('lock')?><input name="pass" type="password" autocomplete="current-password" placeholder="Your password" required><button type="button" class="pw-t" data-pw aria-label="Show password"><?=ic('eye')?></button></span></label>
  <label class="ck"><input type="checkbox" name="remember" value="1" checked><span>Keep me signed in on this device</span></label>
  <button class="btn block" type="submit"><?=ic('lock')?>Login</button>
  <p class="auth-sw">New here? <a href="/login.php?mode=register<?=$nx?>" data-go="register">Create an account</a></p>
 </form>

 <form method="post" action="/login.php" class="auth-pane<?=$mode==='register'?' on':''?>" data-pane="register" novalidate>
  <?=tk()?><input type="hidden" name="mode" value="register"><input type="hidden" name="next" value="<?=h($next)?>">
  <?php if($mode==='register'&&!empty($err['gen']))echo '<p class="er auth-er" role="alert">'.h($err['gen']).'</p>';?>
  <label class="af">Phone number <em class="rq">Required</em><span class="inp<?=($mode==='register'&&isset($err['phone']))?' bad':''?>"><?=ic('phone')?><input name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07XX XXX XXX" value="<?=$mode==='register'?h($v['phone']):''?>" required></span><?=$mode==='register'?fe($err,'phone'):''?><small class="hint">This is your account ID. We use it to find your orders.</small></label>
  <label class="af">Password <em class="rq">Required</em><span class="inp<?=($mode==='register'&&isset($err['pass']))?' bad':''?>"><?=ic('lock')?><input name="pass" type="password" autocomplete="new-password" placeholder="At least 8 characters" minlength="8" required><button type="button" class="pw-t" data-pw aria-label="Show password"><?=ic('eye')?></button></span><?=$mode==='register'?fe($err,'pass'):''?></label>
  <label class="af">Email address <em class="op">Optional</em><span class="inp<?=($mode==='register'&&isset($err['email']))?' bad':''?>"><?=ic('mail')?><input name="email" type="email" inputmode="email" autocomplete="email" placeholder="you@example.com" value="<?=$mode==='register'?h($v['email']):''?>"></span><?=$mode==='register'?fe($err,'email'):''?></label>
  <label class="ck"><input type="checkbox" name="remember" value="1" checked><span>Keep me signed in on this device</span></label>
  <button class="btn block" type="submit"><?=ic('userplus')?>Create account</button>
  <p class="auth-sw">Already have an account? <a href="/login.php?mode=login<?=$nx?>" data-go="login">Login</a></p>
 </form>
 <p class="auth-g"><?=ic('shield')?><span>Prefer not to sign up? You can still <a href="/shop.php">shop</a> and check out as a guest.</span></p>
</div>
</section>
<?php bottom();
