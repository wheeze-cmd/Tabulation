<?php require 'config.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();
  $u=q('SELECT * FROM users WHERE username=?',[trim($_POST['username']??'')])->fetch();
  if($u&&(int)$u['is_active']===1&&password_verify($_POST['password']??'',$u['password_hash'])){session_regenerate_id(true);$_SESSION['u']=['id'=>$u['user_id'],'full_name'=>$u['full_name'],'role'=>$u['role']];header('Location: index.php');exit;}
  $err='Username or password is incorrect.';}
page_head('Log in',false);?>
<section class="login"><img src="assets/logo.png" alt="DTech logo"><h1>Event Tabulation</h1>
<?php if($err)echo '<p class="notice err">'.h($err).'</p>';?>
<form method="post"><?=csrf_field()?><label>Username<input name="username" required autofocus></label>
<label>Password<input type="password" name="password" required></label><button class="btn">Log in</button></form>
<p class="muted"><a href="display.php">Open live stage display</a></p></section>
<?php page_foot();
