<?php require 'inc.php';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['out'])){$_SESSION=[];session_destroy();header('Location: index.php');exit;}
$reg=isset($_GET['reg']);$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $em=strtolower(trim($_POST['email']??''));$pw=$_POST['pass']??'';
 if($reg){$nm=trim($_POST['name']??'');$ph=trim($_POST['phone']??'');
  if($nm&&$ph&&filter_var($em,FILTER_VALIDATE_EMAIL)&&strlen($pw)>=8&&strlen($pw)<=72&&mb_strlen($nm)<=100&&preg_match('/^\+?[0-9 ()-]{7,24}$/D',$ph)){
   try{$db->prepare('INSERT INTO users(name,email,phone,pass) VALUES(?,?,?,?)')->execute([$nm,$em,$ph,password_hash($pw,PASSWORD_DEFAULT)]);$u=['id'=>$db->lastInsertId(),'name'=>$nm,'role'=>'user'];}
   catch(Exception $x){$err=tr3('Email тіркелген','Email уже используется','Email already used');}
  } else $err=tr3('Деректерді тексеріңіз','Проверьте поля','Check the fields');
 } else {$identity=hash('sha256',strtolower($em).'|'.($_SERVER['REMOTE_ADDR']??''));$now=time();$db->prepare('DELETE FROM login_attempts WHERE window_start<?')->execute([$now-900]);$at=$db->prepare('SELECT attempts FROM login_attempts WHERE identity_hash=?');$at->execute([$identity]);if((int)$at->fetchColumn()>=5){$err=tr3('15 минуттан кейін қайталаңыз.','Слишком много попыток. Повторите через 15 минут.','Too many attempts. Try again in 15 minutes.');}else{$s=$db->prepare('SELECT * FROM users WHERE email=?');$s->execute([$em]);$r=$s->fetch();
  if($r&&password_verify($pw,$r['pass'])){$u=['id'=>$r['id'],'name'=>$r['name'],'role'=>$r['role']];$db->prepare('DELETE FROM login_attempts WHERE identity_hash=?')->execute([$identity]);}else{$err=t('bad');$db->prepare('INSERT INTO login_attempts VALUES(?,1,?) ON DUPLICATE KEY UPDATE attempts=attempts+1')->execute([$identity,$now]);}}}
 if(!$err){session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));$_SESSION['u']=$u;$n=$_SESSION['next']??(preg_match('/^[a-z0-9_]+\.php(\?[\w=&%.\-]*)?$/i',$_POST['next']??'')?$_POST['next']:'index.php');unset($_SESSION['next']);header("Location: $n");exit;}
}
head($reg?t('register'):t('login'));?>
<div class="auth"><aside class="art"><div class="auth-artslides" aria-hidden="true"><?php foreach(ev("type='film' AND nxt IS NOT NULL AND poster IS NOT NULL AND poster<>''", "popularity DESC", [], 6) as $i=>$film): ?><div class="auth-artslide<?=$i?'':' on'?>" style="<?=poster($film)?>"></div><?php endforeach ?></div><span class="big"><span class="brand-word">N<span class="brand-star">✦</span>VA</span><small>EVENTS</small></span><p><?=t('tag')?></p></aside><form class="box" method="post"><div class="tabs"><a class="<?=$reg?'':'on'?>" href="auth.php"><?=t('login')?></a><a class="<?=$reg?'on':''?>" href="auth.php?reg=1"><?=t('register')?></a></div><h1 class="title"><?=$reg?t('register'):t('login')?></h1><?php if($err): ?><p class="err"><?=h($err)?></p><?php endif ?>
<?php if($reg): ?><label><?=t('name')?><input name="name" required></label><label><?=t('phone')?><input name="phone" required></label><?php endif ?>
<label>Email<input type="email" name="email" required></label><label><?=t('pass')?><input type="password" name="pass" required></label>
<button class="btn"><?=$reg?t('register'):t('login')?></button>
<p><a href="auth.php<?=$reg?'':'?reg=1'?>"><?=$reg?t('login'):t('register')?></a></p></form></div><?php foot();
