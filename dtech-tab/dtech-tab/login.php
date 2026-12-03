<?php require 'config.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();
  $u=q('SELECT * FROM users WHERE username=?',[trim($_POST['username']??'')])->fetch();
  if($u&&(int)$u['is_active']===1&&password_verify($_POST['password']??'',$u['password_hash'])){session_regenerate_id(true);$_SESSION['u']=['id'=>$u['user_id'],'full_name'=>$u['full_name'],'role'=>$u['role']];header('Location: index.php');exit;}
  $err='Username or password is incorrect.';}
page_head('Log in',false,'login-page');?>
<section class="login" aria-labelledby="login-title"><img class="login-logo" src="assets/logo.png?v=3" alt="DTech logo">
<p class="login-eyebrow">DTECH / EVENT TABULATION</p><h1 id="login-title">Welcome back</h1>
<p class="login-description">Sign in to manage events and tabulation.</p>
<?php if($err)echo '<p class="notice err" role="alert">'.h($err).'</p>';?>
<form method="post"><?=csrf_field()?><label>Username<input name="username" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus></label>
<label for="login-password">Password</label><div class="password-field"><input id="login-password" type="password" name="password" autocomplete="current-password" required><button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-controls="login-password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path data-eye-slash d="M3 3l18 18"/></svg></button></div><button class="btn">Sign in</button></form>
<p class="muted"><a href="display.php" target="_blank" rel="noopener">Open live stage display</a></p></section>
<?php page_foot();
